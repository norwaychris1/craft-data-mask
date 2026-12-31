<?php

namespace urgesta\datamask;

use Craft;
use craft\base\Model;
use craft\base\Plugin as BasePlugin;
use craft\console\Application as ConsoleApplication;
use urgesta\datamask\models\Settings;
use urgesta\datamask\services\Masker;

/**
 * Data Mask: one console command that overwrites people's details in a local or staging copy of the database with made-up values.
 * It has no control panel screen, no web route and no permission. It runs only where the person already has the whole database.
 *
 * @property-read Masker $masker
 * @method Settings getSettings()
 */
class Plugin extends BasePlugin
{
    public string $schemaVersion = '1.0.0';

    public bool $hasCpSettings = false;

    public static function config(): array
    {
        return ['components' => ['masker' => ['class' => Masker::class]]];
    }

    public function init(): void
    {
        parent::init();
        if (Craft::$app instanceof ConsoleApplication) {
            $this->controllerNamespace = 'urgesta\\datamask\\console\\controllers';
        }
    }

    protected function createSettingsModel(): ?Model
    {
        return new Settings();
    }
}
