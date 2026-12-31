<?php

namespace urgesta\datamask\tests\unit;

use PHPUnit\Framework\TestCase;
use urgesta\datamask\services\Masker;

/** A made-up username or email must never match a user who is kept as they are (Craft has no unique index on either). */
class KeptUserTest extends TestCase
{
    public function testFreeValueIsUnchangedWhenNobodyHasIt(): void
    {
        $this->assertSame('user4', Masker::free('user4', ['admin' => true]));
        $this->assertSame('user4@example.test', Masker::free('user4@example.test', []));
    }

    public function testFreeValueStepsAroundAKeptUser(): void
    {
        $taken = ['user4' => true, 'user4-2' => true, 'user4@example.test' => true];
        $this->assertSame('user4-3', Masker::free('user4', $taken));
        $this->assertSame('user4-2@example.test', Masker::free('user4@example.test', $taken));
    }

    public function testKeptMatchesUsernameOrEmailInAnyCase(): void
    {
        $keep = ['dev', 'me@company.example'];
        $this->assertTrue(Masker::isKept(['username' => 'DEV', 'email' => 'x@y.example'], $keep));
        $this->assertTrue(Masker::isKept(['username' => 'other', 'email' => 'Me@Company.example'], $keep));
        $this->assertFalse(Masker::isKept(['username' => 'other', 'email' => 'x@y.example'], $keep));
    }
}
