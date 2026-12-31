<?php

namespace urgesta\datamask\tests\unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use urgesta\datamask\support\EnvGuard;

class EnvGuardTest extends TestCase
{
    #[DataProvider('production')]
    public function testProductionIsAlwaysRefused(string $env): void
    {
        $this->assertNotSame('', EnvGuard::refusal($env, EnvGuard::DEFAULT_ALLOWED));
        $this->assertStringContainsString('never runs on a production site', EnvGuard::refusal($env, EnvGuard::DEFAULT_ALLOWED));
    }

    public static function production(): array
    {
        return [['production'], ['prod'], ['live'], ['Production'], [' PROD '], ['LIVE']];
    }

    public function testProductionIsRefusedEvenWhenListedAsAllowed(): void
    {
        $this->assertNotSame('', EnvGuard::refusal('production', ['production', 'staging']));
        $this->assertNotSame('', EnvGuard::refusal('live', ['live']));
    }

    #[DataProvider('copies')]
    public function testCopiesAreAllowedByDefault(string $env): void
    {
        $this->assertSame('', EnvGuard::refusal($env, EnvGuard::DEFAULT_ALLOWED));
    }

    public static function copies(): array
    {
        return [['dev'], ['development'], ['local'], ['staging'], ['test'], ['Staging']];
    }

    public function testAnUnsetEnvironmentIsRefused(): void
    {
        $this->assertStringContainsString('not set', EnvGuard::refusal(null, EnvGuard::DEFAULT_ALLOWED));
        $this->assertStringContainsString('not set', EnvGuard::refusal('  ', EnvGuard::DEFAULT_ALLOWED));
    }

    public function testAnUnknownEnvironmentIsRefusedUntilListed(): void
    {
        $this->assertStringContainsString('allowedEnvironments', EnvGuard::refusal('qa', EnvGuard::DEFAULT_ALLOWED));
        $this->assertSame('', EnvGuard::refusal('qa', ['qa']));
        $this->assertSame('', EnvGuard::refusal('QA', [' qa ']));
    }

    public function testAnEmptyAllowListRefusesEverything(): void
    {
        $this->assertNotSame('', EnvGuard::refusal('dev', []));
    }

    public function testConfirmationNeedsTheExactDatabaseName(): void
    {
        $this->assertTrue(EnvGuard::confirmed('mysite_staging', 'mysite_staging'));
        $this->assertTrue(EnvGuard::confirmed("  mysite_staging\n", 'mysite_staging'));
        $this->assertFalse(EnvGuard::confirmed('', 'mysite_staging'));
        $this->assertFalse(EnvGuard::confirmed('yes', 'mysite_staging'));
        $this->assertFalse(EnvGuard::confirmed('MYSITE_STAGING', 'mysite_staging'));
        $this->assertFalse(EnvGuard::confirmed('', ''), 'an empty name must never count as confirmed');
    }
}
