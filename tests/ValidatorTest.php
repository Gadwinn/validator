<?php

declare(strict_types=1);

namespace G\Validator\Tests;

use G\Validator\Constraint\IsEmail;
use G\Validator\Constraint\Logical\Not;
use G\Validator\Constraint\IsBlank;
use G\Validator\Constraint\MinLength;
use G\Validator\Constraint\PasswordStrength;
use G\Validator\Constraint\Type;
use G\Validator\Validator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Validator::class)]
final class ValidatorTest extends TestCase
{
    // -------------------------------------------------------------------------
    // Constraint-based validation
    // -------------------------------------------------------------------------

    public function testDefaultConstraintsAreUsedWhenNoOverride(): void
    {
        $validator = new Validator([new IsEmail()]);

        self::assertFalse($validator->validate('user@example.com')->hasViolations());
        self::assertTrue($validator->validate('not-an-email')->hasViolations());
    }

    public function testOverrideConstraintsReplaceDefaults(): void
    {
        $validator = new Validator([new IsEmail()]);
        // Override with MinLength(3): email constraint is no longer active
        $violations = $validator->validate('hi', [new MinLength(3)]);

        self::assertTrue($violations->hasViolations()); // 'hi' has length 2 < 3
    }

    public function testEmptyConstraintsWithScalarValueReturnsNoViolations(): void
    {
        $validator = new Validator();

        self::assertFalse($validator->validate('any string')->hasViolations());
    }

    public function testMultipleViolationsAreCollected(): void
    {
        $validator = new Validator([new IsEmail(), new MinLength(20)]);
        $violations = $validator->validate('x');

        self::assertCount(2, $violations);
    }

    // -------------------------------------------------------------------------
    // Attribute-based validation on class properties
    // -------------------------------------------------------------------------

    public function testAttributeBasedValidationOnProperties(): void
    {
        $object = new class {
            #[IsEmail]
            public string $email = 'bad-email';

            #[MinLength(3)]
            public string $name = 'Al';
        };

        $violations = (new Validator())->validate($object);

        self::assertCount(2, $violations);
    }

    public function testAttributeBasedValidationPassesWhenAllConstraintsMet(): void
    {
        $object = new class {
            #[IsEmail]
            public string $email = 'user@example.com';

            #[MinLength(3)]
            public string $name = 'Alice';
        };

        self::assertFalse((new Validator())->validate($object)->hasViolations());
    }

    public function testPathIsSetToPropertyName(): void
    {
        $object = new class {
            #[IsEmail]
            public string $email = 'bad';
        };

        $violations = (new Validator())->validate($object);

        self::assertSame('email', $violations->toArray()[0]->path);
    }

    // -------------------------------------------------------------------------
    // Attribute-based validation on promoted constructor parameters
    // -------------------------------------------------------------------------

    public function testAttributeOnPromotedConstructorParameter(): void
    {
        $object = new class ('not-an-email') {
            public function __construct(
                #[IsEmail]
                public readonly string $email,
            ) {
            }
        };

        $violations = (new Validator())->validate($object);

        self::assertTrue($violations->hasViolations());
        self::assertSame('email', $violations->toArray()[0]->path);
    }

    public function testValidPromotedConstructorParameterPassesValidation(): void
    {
        $object = new class ('user@example.com') {
            public function __construct(
                #[IsEmail]
                public readonly string $email,
            ) {
            }
        };

        self::assertFalse((new Validator())->validate($object)->hasViolations());
    }

    // -------------------------------------------------------------------------
    // Attribute-based validation on public parameterless methods
    // -------------------------------------------------------------------------

    public function testAttributeOnMethodValidatesReturnValue(): void
    {
        $object = new class {
            #[IsEmail]
            public function getEmail(): string
            {
                return 'not-an-email';
            }
        };

        $violations = (new Validator())->validate($object);

        self::assertTrue($violations->hasViolations());
        self::assertSame('getEmail()', $violations->toArray()[0]->path);
    }

    public function testMagicMethodsAreIgnored(): void
    {
        $object = new class {
            public function __toString(): string
            {
                return 'hello';
            }
        };

        self::assertFalse((new Validator())->validate($object)->hasViolations());
    }

    // -------------------------------------------------------------------------
    // Logical constraints via attributes
    // -------------------------------------------------------------------------

    public function testNotConstraintAsAttribute(): void
    {
        $object = new class {
            #[Not(new IsBlank())]
            public string $value = '';
        };

        $violations = (new Validator())->validate($object);

        self::assertTrue($violations->hasViolations());
    }

    // -------------------------------------------------------------------------
    // Mixed attribute + logical composition
    // -------------------------------------------------------------------------

    public function testMultipleAttributesOnSameProperty(): void
    {
        $object = new class {
            #[MinLength(8)]
            #[PasswordStrength(PasswordStrength::THRESHOLD_FAIR)]
            public string $password = 'weak';
        };

        $violations = (new Validator())->validate($object);

        // MinLength(8) fails on 'weak', PasswordStrength(THRESHOLD_FAIR) also fails
        self::assertCount(2, $violations);
    }

    // -------------------------------------------------------------------------
    // Constraint-based takes precedence over Attribute-based
    // -------------------------------------------------------------------------

    public function testConstraintsOverrideAttributeBasedValidation(): void
    {
        $object = new class {
            #[IsEmail]
            public string $email = 'this-is-not-an-email';
        };

        // Explicit Type('object') constraint overrides Attribute inspection
        $violations = (new Validator())->validate($object, [new Type('object')]);

        // The object is indeed an object → no violation
        self::assertFalse($violations->hasViolations());
    }
}
