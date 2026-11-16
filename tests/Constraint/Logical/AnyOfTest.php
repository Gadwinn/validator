<?php

declare(strict_types=1);

namespace G\Validator\Tests\Constraint\Logical;

use G\Validator\Constraint\IsEmail;
use G\Validator\Constraint\Logical\AnyOf;
use G\Validator\Constraint\Type;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(AnyOf::class)]
final class AnyOfTest extends TestCase
{
    public function testFirstConstraintPassesReturnsNoViolations(): void
    {
        $constraint = new AnyOf([new IsEmail(), new Type('int')]);

        self::assertFalse($constraint->validate('user@example.com')->hasViolations());
    }

    public function testSecondConstraintPassesReturnsNoViolations(): void
    {
        $constraint = new AnyOf([new IsEmail(), new Type('int')]);

        self::assertFalse($constraint->validate(42)->hasViolations());
    }

    public function testAllConstraintsFailReturnsOneViolation(): void
    {
        $constraint = new AnyOf([new IsEmail(), new Type('int')]);
        $violations = $constraint->validate('not-an-email-and-not-int');

        self::assertCount(1, $violations);
        self::assertSame(AnyOf::CODE, $violations->toArray()[0]->code);
    }

    public function testCustomMessage(): void
    {
        $constraint = new AnyOf([new IsEmail()], message: 'Custom OR message.');
        $violations = $constraint->validate('bad');

        self::assertSame('Custom OR message.', $violations->toArray()[0]->message);
    }

    public function testPathIsSetOnViolation(): void
    {
        $constraint = new AnyOf([new IsEmail()]);
        $violations = $constraint->validate('bad', 'field');

        self::assertSame('field', $violations->toArray()[0]->path);
    }
}
