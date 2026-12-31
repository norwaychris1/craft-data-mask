<?php

namespace urgesta\datamask\tests\unit;

use PHPUnit\Framework\TestCase;
use urgesta\datamask\models\Settings;
use urgesta\datamask\support\EnvGuard;

class SettingsTest extends TestCase
{
    public function testDefaults(): void
    {
        $s = new Settings();
        $this->assertSame(EnvGuard::DEFAULT_ALLOWED, $s->allowedEnvironments);
        $this->assertSame([], $s->fields);
        $this->assertSame([], $s->keep);
        $this->assertTrue($s->validate());
    }

    public function testDefaultAllowListHasNoProductionName(): void
    {
        $this->assertSame([], array_intersect(EnvGuard::PRODUCTION, EnvGuard::DEFAULT_ALLOWED));
    }

    public function testListsMustHoldText(): void
    {
        $s = new Settings(['fields' => [['x']]]);
        $this->assertFalse($s->validate());
    }
}
