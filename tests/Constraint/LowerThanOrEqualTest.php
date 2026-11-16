<?php

declare(strict_types=1);

namespace G\Validator\Tests\Constraint;

use G\Validator\Constraint\LowerThanOrEqual;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(LowerThanOrEqual::class)]
final class LowerThanOrEqualTest extends TestCase
{
    #[DataProvider('validValues')]
    public function testValidValuePasses(int|float $threshold, int|float $value): void
    {
        self::assertFalse((new LowerThanOrEqual($threshold))->validate($value)->hasViolations());
    }

    #[DataProvider('invalidValues')]
    public function testInvalidValueFails(int|float $threshold, mixed $value): void
    {
        $violations = (new LowerThanOrEqual($threshold))->validate($value);

        self::assertTrue($violations->hasViolations());
        self::assertSame(LowerThanOrEqual::CODE, $violations->toArray()[0]->code);
    }

    public function testCustomMessage(): void
    {
        $violations = (new LowerThanOrEqual(100, message: 'Too large.'))->validate(200);

        self::assertSame('Too large.', $violations->toArray()[0]->message);
    }

    public function testNullFails(): void
    {
        self::assertTrue((new LowerThanOrEqual(100))->validate(null)->hasViolations());
    }

    /**
     * @return array<string, array{int|float, int|float}>
     */
    public static function validValues(): array
    {
        return [
            'equal int'     => [10, 10],
            'lower int'     => [10, 5],
            'equal float'   => [10.0, 10.0],
            'lower float'   => [10.0, 9.9],
        ];
    }

    /**
     * @return array<string, array{int|float, mixed}>
     */
    public static function invalidValues(): array
    {
        return [
            'greater int'   => [10, 11],
            'greater float' => [10.0, 10.1],
            'null'          => [10, null],
            'string'        => [10, '5'],
        ];
    }
}
