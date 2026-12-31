<?php

namespace urgesta\datamask\console\controllers;

use Craft;
use craft\console\Controller;
use craft\helpers\Console;
use urgesta\datamask\Plugin;
use urgesta\datamask\support\EnvGuard;
use urgesta\datamask\support\Faker;
use yii\console\ExitCode;

/**
 * Replaces people's details in a local or staging copy of the database with made-up values.
 *
 *   php craft urgesta-data-mask/mask --dry-run
 *   php craft urgesta-data-mask/mask --fields=phone,notes --keep=you@yourcompany.com
 */
class MaskController extends Controller
{
    public $defaultAction = 'index';

    /** @var string Comma-separated handles of text, email and URL fields to mask as well. */
    public string $fields = '';

    /** @var string Comma-separated usernames or emails to leave as they are. */
    public string $keep = '';

    /** @var bool Count what would change and change nothing. */
    public bool $dryRun = false;

    /** @var string For a run with no keyboard: the name of the database, typed as the confirmation. */
    public string $confirmDatabase = '';

    public function options($actionID): array
    {
        return array_merge(parent::options($actionID), ['fields', 'keep', 'dryRun', 'confirmDatabase']);
    }

    private static function list(string $csv): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $csv)), fn($v) => $v !== ''));
    }

    public function actionIndex(): int
    {
        $plugin = Plugin::getInstance();
        $settings = $plugin->getSettings();

        $why = EnvGuard::refusal(Craft::$app->env, $settings->allowedEnvironments);
        if ($why !== '') {
            $this->stderr($why . "\nNothing was changed.\n", Console::FG_RED);
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $handles = array_values(array_unique(array_merge($settings->fields, self::list($this->fields))));
        $keep = array_values(array_unique(array_merge($settings->keep, self::list($this->keep))));
        $masker = $plugin->masker;

        $resolved = $masker->resolveFields($handles);
        if ($resolved['unknown'] || $resolved['unsupported']) {
            if ($resolved['unknown']) {
                $this->stderr('No field has the handle: ' . implode(', ', $resolved['unknown']) . "\n", Console::FG_RED);
            }
            if ($resolved['unsupported']) {
                $this->stderr('These fields are not plain text, email or URL fields, so they are not masked: ' . implode(', ', $resolved['unsupported']) . "\n", Console::FG_RED);
            }
            $this->stderr("Nothing was changed.\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }

        if (!$this->dryRun) {
            $db = $this->databaseName();
            $this->stdout("This will overwrite names, emails, addresses" . ($handles ? ' and the fields ' . implode(', ', $handles) : '') . " in the database \"$db\" for good.\n");
            $this->stdout('Environment: ' . Craft::$app->env . ". Users kept as they are: " . count($keep) . ".\n");
            $typed = $this->confirmDatabase;
            if ($typed === '' && $this->interactive) {
                $typed = (string)$this->prompt('Type the database name to go ahead:');
            }
            if (!EnvGuard::confirmed($typed, $db)) {
                $this->stderr("The database name was not typed correctly, or not given. Nothing was changed. (For a run with no keyboard, add --confirm-database=NAME.)\n", Console::FG_RED);
                return ExitCode::UNSPECIFIED_ERROR;
            }
        }

        $f = new Faker(Faker::randomKey());
        $verb = $this->dryRun ? 'would change' : 'changed';
        // One transaction: if anything fails part way, nothing is left half masked.
        $transaction = Craft::$app->getDb()->beginTransaction();
        try {
            $users = $masker->maskUsers($f, $keep, $this->dryRun);
            $addresses = $masker->maskAddresses($f, $this->dryRun);
            $values = $handles ? $masker->maskFields($f, $resolved['map'], $this->dryRun) : 0;
            $els = $this->dryRun ? 0 : $masker->clearSearchIndex();
            $transaction->commit();
        } catch (\Throwable $e) {
            $transaction->rollBack();
            $this->stderr('Masking stopped with an error, so every change of this run was undone (' . get_class($e) . '; the details are not printed because they can hold the original values).' . "\n", Console::FG_RED);
            return ExitCode::UNSPECIFIED_ERROR;
        }
        $this->stdout("Users $verb: $users\n");
        $this->stdout("Addresses $verb: $addresses\n");
        if ($handles) {
            $this->stdout("Field values $verb: $values\n");
        }
        if (!$this->dryRun) {
            $this->stdout("Search index rows dropped for $els elements. Rebuild them with: php craft resave/users --update-search-index (and the same for entries).\n");
            $this->stdout("Passwords were not changed. Sessions, logs and database backups that were copied before this run still hold the original details.\n");
        } else {
            $this->stdout("Dry run: nothing was changed.\n");
        }
        return ExitCode::OK;
    }

    private function databaseName(): string
    {
        return (string)Craft::$app->getDb()->createCommand('SELECT ' . (Craft::$app->getDb()->getIsPgsql() ? 'current_database()' : 'DATABASE()'))->queryScalar();
    }
}
