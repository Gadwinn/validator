<?php

declare(strict_types=1);

namespace G\Validator\Tests;

use G\Validator\Violation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Violation::class)]
final class ViolationTest extends TestCase
{
    public function testDefaultValues(): void
    {
        $violation = new Violation(
            message: 'Error',
            constraint: 'SomeConstraint',
        );

        self::assertSame('Error', $violation->message);
        self::assertSame('SomeConstraint', $violation->constraint);
        self::assertSame('', $violation->path);
        self::assertSame('', $violation->code);
        self::assertNull($violation->invalidValue);
    }

    public function testAllPropertiesSet(): void
    {
        $violation = new Violation(
            message: 'The value is invalid.',
            constraint: 'SomeConstraint',
            path: 'email',
            code: 'IS_EMAIL',
            invalidValue: 'not-an-email',
        );

        self::assertSame('The value is invalid.', $violation->message);
        self::assertSame('SomeConstraint', $violation->constraint);
        self::assertSame('email', $violation->path);
        self::assertSame('IS_EMAIL', $violation->code);
        self::assertSame('not-an-email', $violation->invalidValue);
    }
}
