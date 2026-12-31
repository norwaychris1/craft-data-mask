<?php

namespace urgesta\datamask\support;

/**
 * Made-up values. The same original gives the same made-up value within one run (so a person who appears twice stays one person), and
 * the run key is random and thrown away, so nobody can work back to the original. The original text is never kept or printed.
 */
class Faker
{
    private const FIRST = ['Alex', 'Sam', 'Robin', 'Kim', 'Jo', 'Charlie', 'Morgan', 'Jamie', 'Taylor', 'Casey', 'Avery', 'Quinn', 'Riley', 'Drew', 'Sky', 'Rowan'];
    private const LAST = ['Example', 'Sample', 'Testwell', 'Placeholder', 'Maskley', 'Dummer', 'Fakeman', 'Nobody', 'Anon', 'Blank', 'Stand-in', 'Mockton'];
    private const STREET = ['Example Street', 'Sample Road', 'Test Lane', 'Placeholder Way', 'Mask Avenue', 'Nowhere Close'];
    private const TOWN = ['Exampleton', 'Sampleville', 'Testford', 'Maskbury', 'Nowhere'];
    private const ORG = ['Example Ltd', 'Sample Co', 'Test Works', 'Placeholder Group'];

    public function __construct(private string $runKey)
    {
    }

    public static function randomKey(): string
    {
        return bin2hex(random_bytes(16));
    }

    private function n(string $kind, string $original, int $mod): int
    {
        return hexdec(substr(hash_hmac('sha256', $kind . "\0" . $original, $this->runKey), 0, 8)) % $mod;
    }

    private function tag(string $kind, string $original): string
    {
        return substr(hash_hmac('sha256', $kind . "\0" . $original, $this->runKey), 0, 10);
    }

    public function firstName(string $o): string { return self::FIRST[$this->n('first', $o, count(self::FIRST))]; }

    public function lastName(string $o): string { return self::LAST[$this->n('last', $o, count(self::LAST))]; }

    public function fullName(string $o): string { return $this->firstName($o) . ' ' . $this->lastName($o); }

    public function organization(string $o): string { return self::ORG[$this->n('org', $o, count(self::ORG))]; }

    public function addressLine(string $o): string { return (1 + $this->n('no', $o, 98)) . ' ' . self::STREET[$this->n('street', $o, count(self::STREET))]; }

    public function locality(string $o): string { return self::TOWN[$this->n('town', $o, count(self::TOWN))]; }

    public function postalCode(string $o): string { return (string)(10000 + $this->n('zip', $o, 89999)); }

    /** An address on example.test, a name that can never be delivered to. */
    public function email(string $o): string { return 'masked-' . $this->tag('email', $o) . '@example.test'; }

    public function url(string $o): string { return 'https://example.test/' . $this->tag('url', $o); }

    public function text(string $o): string { return 'Masked text ' . $this->tag('text', $o); }

    /** Users get a value built from the element id, so unique columns (email, username) can never clash. */
    public static function userEmail(int $id): string { return "user{$id}@example.test"; }

    public static function userName(int $id): string { return "user{$id}"; }
}
