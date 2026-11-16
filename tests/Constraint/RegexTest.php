<?php

declare(strict_types=1);

namespace G\Validator\Tests\Constraint;

use G\Validator\Constraint\Regex;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Regex::class)]
final class RegexTest extends TestCase
{
    #[DataProvider('validValues')]
    public function testValidValuePasses(string $pattern, string $value): void
    {
        self::assertFalse((new Regex($pattern))->validate($value)->hasViolations());
    }

    #[DataProvider('invalidValues')]
    public function testInvalidValueFails(string $pattern, mixed $value): void
    {
        $violations = (new Regex($pattern))->validate($value);

        self::assertTrue($violations->hasViolations());
        self::assertSame(Regex::CODE, $violations->toArray()[0]->code);
    }

    public function testCustomMessage(): void
    {
        $violations = (new Regex('/^\d+$/', message: 'Digits only.'))->validate('abc');

        self::assertSame('Digits only.', $violations->toArray()[0]->message);
    }

    public function testInvalidPatternThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Regex('not-a-regex');
    }

    public function testNullFails(): void
    {
        self::assertTrue((new Regex('/^\d+$/'))->validate(null)->hasViolations());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function validValues(): array
    {
        return [
            'digits only'           => ['/^\d+$/', '12345'],
            'lowercase letters'     => ['/^[a-z]+$/', 'hello'],
            'case-insensitive flag' => ['/^[a-z]+$/i', 'HELLO'],
            'uuid-like pattern'     => ['/^[a-f0-9\-]{36}$/', 'a1b2c3d4-e5f6-7890-abcd-ef1234567890'],
        ];
    }

    /**
     * @return array<string, array{string, mixed}>
     */
    public static function invalidValues(): array
    {
        return [
            'has letters not digits' => ['/^\d+$/', 'abc'],
            'uppercase rejected'     => ['/^[a-z]+$/', 'HELLO'],
            'null value'             => ['/^\d+$/', null],
            'integer value'          => ['/^\d+$/', 123],
        ];
    }
}
