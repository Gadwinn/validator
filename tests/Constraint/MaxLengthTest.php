<?php

declare(strict_types=1);

namespace G\Validator\Tests\Constraint;

use G\Validator\Constraint\MaxLength;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(MaxLength::class)]
final class MaxLengthTest extends TestCase
{
    #[DataProvider('validValues')]
    public function testValidValuePasses(int $max, mixed $value): void
    {
        self::assertFalse((new MaxLength($max))->validate($value)->hasViolations());
    }

    #[DataProvider('invalidValues')]
    public function testInvalidValueFails(int $max, mixed $value): void
    {
        $violations = (new MaxLength($max))->validate($value);

        self::assertTrue($violations->hasViolations());
        self::assertSame(MaxLength::CODE, $violations->toArray()[0]->code);
    }

    public function testCustomMessage(): void
    {
        $violations = (new MaxLength(3, message: 'Too long.'))->validate('hello');

        self::assertSame('Too long.', $violations->toArray()[0]->message);
    }

    public function testMultibyteStringIsHandledCorrectly(): void
    {
        // "héllo" = 5 characters
        self::assertFalse((new MaxLength(5))->validate('héllo')->hasViolations());
        self::assertTrue((new MaxLength(4))->validate('héllo')->hasViolations());
    }

    /**
     * @return array<string, array{int, mixed}>
     */
    public static function validValues(): array
    {
        return [
            'string exact length'  => [5, 'hello'],
            'string shorter'       => [10, 'hello'],
            'empty string'         => [0, ''],
            'array exact count'    => [3, [1, 2, 3]],
            'array fewer'          => [5, [1, 2]],
            'empty array'          => [0, []],
        ];
    }

    /**
     * @return array<string, array{int, mixed}>
     */
    public static function invalidValues(): array
    {
        return [
            'string too long'   => [3, 'hello'],
            'array too long'    => [2, [1, 2, 3]],
            'null'              => [5, null],
            'integer'           => [5, 42],
        ];
    }
}
