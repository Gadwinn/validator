<?php

declare(strict_types=1);

namespace G\Validator\Tests\Constraint\Logical;

use G\Validator\Constraint\IsBlank;
use G\Validator\Constraint\IsEmail;
use G\Validator\Constraint\Logical\Not;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Not::class)]
final class NotTest extends TestCase
{
    public function testInnerConstraintFailsMeansNotPasses(): void
    {
        // IsBlank fails on 'hello' → Not(IsBlank) passes
        $constraint = new Not(new IsBlank());

        self::assertFalse($constraint->validate('hello')->hasViolations());
    }

    public function testInnerConstraintPassesMeansNotFails(): void
    {
        // IsBlank passes on null → Not(IsBlank) must fail
        $constraint = new Not(new IsBlank());
        $violations = $constraint->validate(null);

        self::assertTrue($violations->hasViolations());
        self::assertSame(Not::CODE, $violations->toArray()[0]->code);
    }

    public function testCustomMessage(): void
    {
        $constraint = new Not(new IsEmail(), message: 'Must not be an email.');
        $violations = $constraint->validate('user@example.com');

        self::assertSame('Must not be an email.', $violations->toArray()[0]->message);
    }

    public function testPathIsSetOnViolation(): void
    {
        $constraint = new Not(new IsBlank());
        $violations = $constraint->validate('', 'field_name');

        self::assertSame('field_name', $violations->toArray()[0]->path);
    }
}
