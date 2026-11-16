<?php

declare(strict_types=1);

namespace G\Validator\Tests\Constraint\Logical;

use G\Validator\Constraint\IsEmail;
use G\Validator\Constraint\Logical\All;
use G\Validator\Constraint\MinLength;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(All::class)]
final class AllTest extends TestCase
{
    public function testAllConstraintsPassReturnsNoViolations(): void
    {
        $constraint = new All([new MinLength(3), new IsEmail()]);

        self::assertFalse($constraint->validate('user@example.com')->hasViolations());
    }

    public function testOneConstraintFailsReturnsItsViolation(): void
    {
        $constraint = new All([new MinLength(3), new IsEmail()]);
        $violations = $constraint->validate('x@y'); // too short AND valid-ish email

        // MinLength(3) fails on 'x@y'? No, 'x@y' has 3 chars → MinLength(3) passes.
        // IsEmail fails on 'x@y' (not a valid email).
        self::assertCount(1, $violations);
    }

    public function testBothConstraintsFailReturnsTwoViolations(): void
    {
        $constraint = new All([new MinLength(10), new IsEmail()]);
        $violations = $constraint->validate('hi'); // too short AND not an email

        self::assertCount(2, $violations);
    }

    public function testEmptyConstraintsAlwaysPasses(): void
    {
        $constraint = new All([]);

        self::assertFalse($constraint->validate('anything')->hasViolations());
    }

    public function testPathIsPropagatedToChildViolations(): void
    {
        $constraint = new All([new IsEmail()]);
        $violations = $constraint->validate('bad', 'email_field');

        self::assertSame('email_field', $violations->toArray()[0]->path);
    }
}
