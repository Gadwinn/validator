<?php

declare(strict_types=1);

namespace G\Validator\Tests\Constraint;

use G\Validator\Constraint\MinLength;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(MinLength::class)]
final class MinLengthTest extends TestCase
{
    #[DataProvider('validValues')]
    public function testValidValuePasses(int $min, mixed $value): void
    {
        self::assertFalse((new MinLength($min))->validate($value)->hasViolations());
    }

    #[DataProvider('invalidValues')]
    public function testInvalidValueFails(int $min, mixed $value): void
    {
        $violations = (new MinLength($min))->validate($value);

        self::assertTrue($violations->hasViolations());
        self::assertSame(MinLength::CODE, $violations->toArray()[0]->code);
    }

    public function testCustomMessage(): void
    {
        $violations = (new MinLength(5, message: 'Too short.'))->validate('hi');

        self::assertSame('Too short.', $violations->toArray()[0]->message);
    }

    public function testMultibyteStringIsHandledCorrectly(): void
    {
        // "héllo" = 5 characters but 6 bytes
        self::assertFalse((new MinLength(5))->validate('héllo')->hasViolations());
        self::assertTrue((new MinLength(6))->validate('héllo')->hasViolations());
    }

    /**
     * @return array<string, array{int, mixed}>
     */
    public static function validValues(): array
    {
        return [
            'string exact length'  => [5, 'hello'],
            'string longer'        => [3, 'hello'],
            'string zero min'      => [0, ''],
            'array exact count'    => [3, [1, 2, 3]],
            'array more than min'  => [1, [1, 2, 3]],
            'array zero min'       => [0, []],
        ];
    }

    /**
     * @return array<string, array{int, mixed}>
     */
    public static function invalidValues(): array
    {
        return [
            'string too short'  => [5, 'hi'],
            'empty string'      => [1, ''],
            'array too short'   => [3, [1, 2]],
            'empty array'       => [1, []],
            'null'              => [1, null],
            'integer'           => [1, 42],
        ];
    }
}
