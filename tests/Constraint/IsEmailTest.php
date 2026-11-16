<?php

declare(strict_types=1);

namespace G\Validator\Tests\Constraint;

use G\Validator\Constraint\IsEmail;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(IsEmail::class)]
final class IsEmailTest extends TestCase
{
    #[DataProvider('validEmails')]
    public function testValidEmail(string $email): void
    {
        self::assertFalse((new IsEmail())->validate($email)->hasViolations());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function validEmails(): array
    {
        return [
            'simple'           => ['user@example.com'],
            'with plus tag'    => ['user+tag@example.co.uk'],
            'with subdomain'   => ['user.name@sub.domain.com'],
            'uppercase domain' => ['USER@EXAMPLE.COM'],
        ];
    }

    #[DataProvider('invalidValues')]
    public function testInvalidValueFails(mixed $value): void
    {
        $violations = (new IsEmail())->validate($value);

        self::assertTrue($violations->hasViolations());
        self::assertSame(IsEmail::CODE, $violations->toArray()[0]->code);
        self::assertSame(IsEmail::class, $violations->toArray()[0]->constraint);
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function invalidValues(): array
    {
        return [
            'no at sign'   => ['notanemail'],
            'at start'     => ['@example.com'],
            'no domain'    => ['user@'],
            'empty string' => [''],
            'integer'      => [123],
            'null'         => [null],
            'plain domain' => ['example.com'],
        ];
    }

    public function testCustomMessage(): void
    {
        $violations = (new IsEmail(message: 'Invalid email.'))->validate('bad');

        self::assertSame('Invalid email.', $violations->toArray()[0]->message);
    }

    public function testNullFails(): void
    {
        self::assertTrue((new IsEmail())->validate(null)->hasViolations());
    }
}
