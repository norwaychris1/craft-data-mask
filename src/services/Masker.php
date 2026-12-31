<?php

namespace urgesta\datamask\services;

use Craft;
use craft\db\Query;
use craft\fields\Email;
use craft\fields\PlainText;
use craft\fields\Url;
use craft\helpers\Db;
use urgesta\datamask\support\Faker;
use yii\base\Component;

/**
 * Overwrites personal details with made-up values. Each method returns how many rows it changed (or would change, in a dry run).
 * Nothing original is copied, logged or returned: only counts leave this class.
 */
class Masker extends Component
{
    public const FIELD_KINDS = [PlainText::class => 'text', Email::class => 'email', Url::class => 'url'];

    /** @var int[] ids of elements that were changed, so their search index rows can be dropped */
    public array $touched = [];

    /** @param string[] $keep usernames or emails to leave alone */
    public function maskUsers(Faker $f, array $keep, bool $dry): int
    {
        $keep = array_map('strtolower', array_map('trim', $keep));
        // Usernames and emails of the users kept as they are. Craft has no unique index on either, so a made-up
        // value that matches one of them (a kept user called "user4") would leave two people with the same sign-in.
        $taken = [];
        foreach ((new Query())->select(['id', 'username', 'email'])->from('{{%users}}')->batch(500) as $batch) {
            foreach ($batch as $u) {
                if (self::isKept($u, $keep)) {
                    $taken[strtolower((string)$u['username'])] = true;
                    $taken[strtolower((string)$u['email'])] = true;
                }
            }
        }
        $n = 0;
        foreach ((new Query())->select(['id', 'username', 'email'])->from('{{%users}}')->batch(500) as $batch) {
            foreach ($batch as $u) {
                if (self::isKept($u, $keep)) {
                    continue;
                }
                $n++;
                if ($dry) {
                    continue;
                }
                $id = (int)$u['id'];
                $seed = 'user' . $id;
                Db::update('{{%users}}', [
                    'username' => self::free(Faker::userName($id), $taken),
                    'email' => self::free(Faker::userEmail($id), $taken),
                    'firstName' => $f->firstName($seed),
                    'lastName' => $f->lastName($seed),
                    'fullName' => $f->fullName($seed),
                    'lastLoginAttemptIp' => null,
                    'unverifiedEmail' => null,
                    'verificationCode' => null,
                ], ['id' => $id], [], false);
                $this->touched[] = $id;
            }
        }
        return $n;
    }

    /** @param string[] $keep lower-case usernames or emails */
    public static function isKept(array $user, array $keep): bool
    {
        return in_array(strtolower((string)$user['username']), $keep, true) || in_array(strtolower((string)$user['email']), $keep, true);
    }

    /**
     * A made-up username or email that no kept user has: 'user4' becomes 'user4-2' (or 'user4-2@example.test') if a kept user is already 'user4'.
     * @param array<string,bool> $taken lower-case values of kept users
     */
    public static function free(string $value, array $taken): string
    {
        if (!isset($taken[strtolower($value)])) {
            return $value;
        }
        [$local, $domain] = str_contains($value, '@') ? explode('@', $value, 2) : [$value, null];
        for ($i = 2; ; $i++) {
            $try = $local . '-' . $i . ($domain !== null ? '@' . $domain : '');
            if (!isset($taken[strtolower($try)])) {
                return $try;
            }
        }
    }

    public function maskAddresses(Faker $f, bool $dry): int
    {
        $text = [
            'firstName' => 'firstName', 'lastName' => 'lastName', 'organization' => 'organization', 'organizationTaxId' => 'text',
            'addressLine1' => 'addressLine', 'addressLine2' => 'addressLine', 'addressLine3' => 'addressLine',
            'dependentLocality' => 'locality', 'locality' => 'locality', 'administrativeArea' => 'locality',
            'postalCode' => 'postalCode', 'sortingCode' => 'postalCode',
        ];
        $schema = Craft::$app->getDb()->getTableSchema('{{%addresses}}');
        if (!$schema) {
            return 0;
        }
        $cols = array_values(array_filter(array_keys($text), fn($c) => isset($schema->columns[$c])));
        $hasFull = isset($schema->columns['fullName']);
        $n = 0;
        $select = array_merge(['id'], $cols, $hasFull ? ['fullName'] : []);
        foreach ((new Query())->select($select)->from('{{%addresses}}')->batch(500) as $batch) {
            foreach ($batch as $row) {
                $set = [];
                foreach ($cols as $c) {
                    $v = trim((string)$row[$c]);
                    if ($v !== '') {
                        $set[$c] = $f->{$text[$c]}($v);
                    }
                }
                $full = '';
                if ($hasFull && trim((string)$row['fullName']) !== '') {
                    $full = $f->fullName((string)$row['fullName']);
                    $set['fullName'] = $full;
                }
                if (!$set) {
                    continue;
                }
                $n++;
                if ($dry) {
                    continue;
                }
                $id = (int)$row['id'];
                Db::update('{{%addresses}}', $set, ['id' => $id], [], false);
                if ($full !== '') {
                    Db::update('{{%elements_sites}}', ['title' => $full], ['elementId' => $id], [], false);
                }
                $this->touched[] = $id;
            }
        }
        return $n;
    }

    /**
     * What the listed handles mean on this site: handle => [layoutId => ['uid' => layout element uid, 'kind' => text|email|url]].
     * Returns the handles that are unknown or of a kind that cannot be masked, so the command can stop before changing anything.
     *
     * @param string[] $handles
     * @return array{map: array, unknown: string[], unsupported: string[]}
     */
    public function resolveFields(array $handles): array
    {
        $map = [];
        $found = [];
        $unsupported = [];
        foreach (Craft::$app->getFields()->getAllLayouts() as $layout) {
            foreach ($layout->getCustomFields() as $field) {
                if (!in_array($field->handle, $handles, true)) {
                    continue;
                }
                $found[$field->handle] = true;
                $kind = self::FIELD_KINDS[get_class($field)] ?? null;
                if (!$kind) {
                    $unsupported[$field->handle] = true;
                    continue;
                }
                $map[$field->handle][(int)$layout->id] = ['uid' => $field->layoutElement->uid, 'kind' => $kind];
            }
        }
        return [
            'map' => $map,
            'unknown' => array_values(array_diff($handles, array_keys($found))),
            'unsupported' => array_keys($unsupported),
        ];
    }

    /** Masks the values of the resolved fields, in every entry, user, address and revision that holds one. Returns values changed. */
    public function maskFields(Faker $f, array $map, bool $dry): int
    {
        $byLayout = [];
        foreach ($map as $layouts) {
            foreach ($layouts as $layoutId => $info) {
                $byLayout[$layoutId][] = $info;
            }
        }
        $n = 0;
        foreach ($byLayout as $layoutId => $infos) {
            $q = (new Query())->select(['es.id', 'es.elementId', 'es.content'])->from(['es' => '{{%elements_sites}}'])
                ->innerJoin(['e' => '{{%elements}}'], '[[e.id]] = [[es.elementId]]')->where(['e.fieldLayoutId' => $layoutId]);
            foreach ($q->batch(500) as $batch) {
                foreach ($batch as $row) {
                    $content = is_string($row['content']) ? json_decode($row['content'], true) : $row['content'];
                    if (!is_array($content)) {
                        continue;
                    }
                    $changed = false;
                    foreach ($infos as $info) {
                        $v = $content[$info['uid']] ?? null;
                        if (!is_string($v) || trim($v) === '') {
                            continue;
                        }
                        $content[$info['uid']] = $f->{$info['kind']}($v);
                        $changed = true;
                        $n++;
                    }
                    if ($changed && !$dry) {
                        Db::update('{{%elements_sites}}', ['content' => $content], ['id' => (int)$row['id']], [], false);
                        $this->touched[] = (int)$row['elementId'];
                    }
                }
            }
        }
        return $n;
    }

    /** Drops the search index rows of the changed elements, which still hold the old words. Returns how many elements. */
    public function clearSearchIndex(): int
    {
        $ids = array_values(array_unique($this->touched));
        foreach (array_chunk($ids, 500) as $chunk) {
            Db::delete('{{%searchindex}}', ['elementId' => $chunk]);
        }
        return count($ids);
    }
}
