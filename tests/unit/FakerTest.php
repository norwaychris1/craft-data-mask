<?php

namespace urgesta\datamask\tests\unit;

use PHPUnit\Framework\TestCase;
use urgesta\datamask\support\Faker;

class FakerTest extends TestCase
{
    public function testSameOriginalGivesSameValueInOneRun(): void
    {
        $f = new Faker('key-one');
        $this->assertSame($f->email('ann@real.example'), $f->email('ann@real.example'));
        $this->assertSame($f->fullName('Ann Writer'), $f->fullName('Ann Writer'));
    }

    public function testADifferentRunKeyGivesDifferentValues(): void
    {
        $a = new Faker(Faker::randomKey());
        $b = new Faker(Faker::randomKey());
        $this->assertNotSame($a->email('ann@real.example'), $b->email('ann@real.example'));
        $this->assertNotSame(Faker::randomKey(), Faker::randomKey());
    }

    public function testEmailsAreOnTheNeverDeliveredDomainAndDifferPerPerson(): void
    {
        $f = new Faker('k');
        $seen = [];
        foreach (range(1, 300) as $i) {
            $e = $f->email("person{$i}@real.example");
            $this->assertMatchesRegularExpression('/^masked-[0-9a-f]{10}@example\.test$/', $e);
            $seen[$e] = true;
        }
        $this->assertCount(300, $seen);
    }

    public function testUserValuesComeFromTheIdSoUniqueColumnsCannotClash(): void
    {
        $this->assertSame('user7@example.test', Faker::userEmail(7));
        $this->assertSame('user7', Faker::userName(7));
        $this->assertNotSame(Faker::userEmail(7), Faker::userEmail(70));
    }

    public function testNoMadeUpValueContainsTheOriginal(): void
    {
        $f = new Faker('k');
        $original = 'Zebedee Quillfeather';
        foreach (['firstName', 'lastName', 'fullName', 'organization', 'addressLine', 'locality', 'postalCode', 'email', 'url', 'text'] as $kind) {
            $v = $f->$kind($original);
            $this->assertStringNotContainsStringIgnoringCase('zebedee', $v, $kind);
            $this->assertStringNotContainsStringIgnoringCase('quillfeather', $v, $kind);
        }
    }

    public function testShapes(): void
    {
        $f = new Faker('k');
        $this->assertMatchesRegularExpression('/^\d+ [A-Za-z ]+$/', $f->addressLine('1 Real Road'));
        $this->assertMatchesRegularExpression('/^\d{5}$/', $f->postalCode('0150'));
        $this->assertStringStartsWith('https://example.test/', $f->url('https://real.example/x'));
        $this->assertStringStartsWith('Masked text ', $f->text('secret'));
        $this->assertStringContainsString(' ', $f->fullName('X'));
    }

    public function testTheRunKeyIsNotPartOfAnyOutput(): void
    {
        $f = new Faker('SECRETRUNKEY');
        foreach (['email', 'url', 'text', 'fullName', 'addressLine'] as $kind) {
            $this->assertStringNotContainsString('SECRETRUNKEY', $f->$kind('x'));
        }
    }
}
