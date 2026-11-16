<?php

declare(strict_types=1);

namespace G\Validator\Tests;

use G\Validator\Constraint\IsBlank;
use G\Validator\Constraint\Logical\Not;
use G\Validator\Constraint\MinLength;
use G\Validator\Validator;
use PHPUnit\Framework\TestCase;

final class UninitializedPropertyTest extends TestCase
{
    public function testUninitializedTypedPropertyIsValidatedAsNull(): void
    {
        $object = new class {
            #[MinLength(3)]
            public string $name;

            #[IsBlank]
            public string $comment;
        };

        $violations = (new Validator())->validate($object);

        self::assertCount(1, $violations);
        self::assertSame('name', $violations->toArray()[0]->getPath());
        self::assertNull($violations->toArray()[0]->getInvalidValue());
    }
}
