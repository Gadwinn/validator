<?php

declare(strict_types=1);

namespace G\Validator\Tests\Constraint;

use G\Validator\Constraint\GreaterThanOrEqual;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(GreaterThanOrEqual::class)]
final class GreaterThanOrEqualTest extends TestCase
{
    #[DataProvider('validValues')]
    public function testValidValuePasses(int|float $threshold, int|float $value): void
    {
        self::assertFalse((new GreaterThanOrEqual($threshold))->validate($value)->hasViolations());
    }

    #[DataProvider('invalidValues')]
    public function testInvalidValueFails(int|float $threshold, mixed $value): void
    {
        $violations = (new GreaterThanOrEqual($threshold))->validate($value);

        self::assertTrue($violations->hasViolations());
        self::assertSame(GreaterThanOrEqual::CODE, $violations->toArray()[0]->code);
    }

    public function testCustomMessage(): void
    {
        $violations = (new GreaterThanOrEqual(10, message: 'Too small.'))->validate(5);

        self::assertSame('Too small.', $violations->toArray()[0]->message);
    }

    public function testNullFails(): void
    {
        self::assertTrue((new GreaterThanOrEqual(0))->validate(null)->hasViolations());
    }

    public function testStringFails(): void
    {
        self::assertTrue((new GreaterThanOrEqual(0))->validate('5')->hasViolations());
    }

    /**
     * @return array<string, array{int|float, int|float}>
     */
    public static function validValues(): array
    {
        return [
            'equal int'      => [5, 5],
            'greater int'    => [5, 10],
            'equal float'    => [5.0, 5.0],
            'greater float'  => [1.5, 2.5],
            'int threshold float value' => [5, 5.1],
        ];
    }

    /**
     * @return array<string, array{int|float, mixed}>
     */
    public static function invalidValues(): array
    {
        return [
            'less int'    => [5, 4],
            'less float'  => [5.0, 4.9],
            'null'        => [5, null],
            'string'      => [5, '10'],
            'bool'        => [0, false],
        ];
    }
}
