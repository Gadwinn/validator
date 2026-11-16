<?php

declare(strict_types=1);

namespace G\Validator\Tests\Constraint\Logical;

use G\Validator\Constraint\IsEmail;
use G\Validator\Constraint\Logical\OneOf;
use G\Validator\Constraint\MinLength;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(OneOf::class)]
final class OneOfTest extends TestCase
{
    public function testExactlyOnePassesReturnsNoViolations(): void
    {
        // IsEmail passes, MinLength(20) fails → exactly one passes
        $constraint = new OneOf([new IsEmail(), new MinLength(20)]);

        self::assertFalse($constraint->validate('user@example.com')->hasViolations());
    }

    public function testNonePassReturnsOneViolation(): void
    {
        $constraint = new OneOf([new IsEmail(), new MinLength(20)]);
        $violations = $constraint->validate('x'); // too short AND not an email

        self::assertCount(1, $violations);
        self::assertSame(OneOf::CODE, $violations->toArray()[0]->code);
    }

    public function testBothPassReturnsOneViolation(): void
    {
        // Both pass → XOR is violated
        $constraint = new OneOf([new IsEmail(), new MinLength(1)]);
        $violations = $constraint->validate('user@example.com'); // valid email AND length >= 1

        self::assertCount(1, $violations);
        self::assertSame(OneOf::CODE, $violations->toArray()[0]->code);
    }

    public function testCustomMessage(): void
    {
        $constraint = new OneOf([new IsEmail()], message: 'XOR failed.');
        $violations = $constraint->validate('bad');

        self::assertSame('XOR failed.', $violations->toArray()[0]->message);
    }
}
