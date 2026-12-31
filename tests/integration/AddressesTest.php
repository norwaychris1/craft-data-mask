<?php

namespace urgesta\datamask\tests\integration;

use Craft;
use craft\db\Query;
use craft\elements\Address;
use craft\elements\User;
use craft\enums\CmsEdition;
use craft\fieldlayoutelements\CustomField;
use craft\fields\Addresses as AddressesField;
use craft\models\FieldLayout;
use craft\models\FieldLayoutTab;
use PHPUnit\Framework\TestCase;
use urgesta\datamask\services\Masker;
use urgesta\datamask\support\Faker;

/**
 * Needs a Craft 5 install with Data Mask installed: set DATAMASK_CRAFT_BASE to the project folder.
 * Skipped otherwise. Gives the user field layout an Addresses field, makes a user with a full address,
 * masks, and checks every part of the address. Removes what it made, in a finally step, even when it fails.
 */
class AddressesTest extends TestCase
{
    private const PARTS = [
        'fullName', 'firstName', 'lastName', 'organization', 'organizationTaxId',
        'addressLine1', 'addressLine2', 'addressLine3', 'dependentLocality', 'locality',
        'administrativeArea', 'postalCode', 'sortingCode',
    ];

    private static bool $ready = false;
    private static ?AddressesField $field = null;
    private static ?FieldLayout $oldLayout = null;
    private static ?User $user = null;

    public static function setUpBeforeClass(): void
    {
        if (!getenv('DATAMASK_CRAFT_BASE') || !(Craft::$app ?? null)) {
            return;
        }
        try {
            self::build();
        } catch (\Throwable $e) {
            self::clean();
            throw $e;
        }
        self::$ready = true;
    }

    private static function build(): void
    {
        Craft::$app->edition = CmsEdition::Pro; // Solo allows one user only
        $fields = Craft::$app->getFields();
        $field = new AddressesField(['name' => 'Datamask test addresses', 'handle' => 'datamaskTestAddresses']);
        $fields->saveField($field) || throw new \RuntimeException('field');
        self::$field = $field;

        // The user field layout gets the Addresses field (it starts with none).
        $layout = $fields->getLayoutByType(User::class);
        self::$oldLayout = $layout;
        $tab = new FieldLayoutTab(['name' => 'Addresses', 'layout' => $layout]);
        $tab->setElements([new CustomField($field)]);
        $layout->setTabs(array_merge($layout->getTabs(), [$tab]));
        $fields->saveLayout($layout) || throw new \RuntimeException('layout');

        $user = new User(['username' => 'datamasktest', 'email' => 'datamasktest@example.test', 'firstName' => 'Real', 'lastName' => 'Person']);
        Craft::$app->getElements()->saveElement($user) || throw new \RuntimeException('user: ' . json_encode($user->getErrors()));
        self::$user = $user;

        $a = new Address([
            'ownerId' => $user->id, 'fieldId' => $field->id, 'countryCode' => 'GB',
            'fullName' => 'Zelda Realperson', 'firstName' => 'Zelda', 'lastName' => 'Realperson',
            'organization' => 'Realperson Holdings', 'organizationTaxId' => 'GB123456789',
            'addressLine1' => '12 Private Close', 'addressLine2' => 'Flat 3', 'addressLine3' => 'Rear block',
            'dependentLocality' => 'Old Quarter', 'locality' => 'Realtown', 'administrativeArea' => 'Realshire',
            'postalCode' => 'RT1 2AB', 'sortingCode' => 'SC77',
        ]);
        Craft::$app->getElements()->saveElement($a, false) || throw new \RuntimeException('address: ' . json_encode($a->getErrors()));
    }

    private static function clean(): void
    {
        $fields = Craft::$app->getFields();
        try {
            if (self::$user) {
                Craft::$app->getElements()->deleteElement(self::$user, true);
            }
        } finally {
            try {
                if (self::$oldLayout && self::$field) {
                    $layout = $fields->getLayoutByType(User::class);
                    $tabs = [];
                    foreach ($layout->getTabs() as $tab) {
                        if ($tab->name !== 'Addresses') {
                            $tabs[] = $tab;
                        }
                    }
                    $layout->setTabs($tabs);
                    $fields->saveLayout($layout);
                }
            } finally {
                if (self::$field) {
                    $fields->deleteField(self::$field);
                }
                self::$user = self::$field = self::$oldLayout = null;
            }
        }
    }

    public static function tearDownAfterClass(): void
    {
        if (Craft::$app ?? null) {
            self::clean();
        }
    }

    protected function setUp(): void
    {
        if (!self::$ready) {
            $this->markTestSkipped('Set DATAMASK_CRAFT_BASE to run the tests that need a Craft install.');
        }
    }

    private function row(): array
    {
        return (new Query())->select(self::PARTS)->from('{{%addresses}}')->where(['primaryOwnerId' => self::$user->id])->one();
    }

    public function testDryRunChangesNoPartOfTheAddress(): void
    {
        $before = $this->row();
        $this->assertSame('12 Private Close', $before['addressLine1']);
        $masker = new Masker();
        $this->assertSame(1, $masker->maskAddresses(new Faker(Faker::randomKey()), true));
        $this->assertSame($before, $this->row());
    }

    public function testEveryPartOfTheAddressIsMaskedAndTheCountryStays(): void
    {
        $before = $this->row();
        $masker = new Masker();
        $this->assertSame(1, $masker->maskAddresses(new Faker(Faker::randomKey()), false));
        $after = $this->row();
        foreach (self::PARTS as $part) {
            $this->assertNotSame('', (string)$after[$part], "$part was emptied");
            $this->assertNotSame($before[$part], $after[$part], "$part was not masked");
        }
        $this->assertSame('GB', (new Query())->select('countryCode')->from('{{%addresses}}')->where(['primaryOwnerId' => self::$user->id])->scalar());
        $this->assertStringNotContainsString('Realperson', json_encode($after));
        $this->assertStringNotContainsString('Private', json_encode($after));
        // The address's title in the element tables is the new full name, not the old one.
        $id = (new Query())->select('id')->from('{{%addresses}}')->where(['primaryOwnerId' => self::$user->id])->scalar();
        $this->assertSame($after['fullName'], (new Query())->select('title')->from('{{%elements_sites}}')->where(['elementId' => $id])->scalar());
        $this->assertContains((int)$id, $masker->touched);
    }
}
