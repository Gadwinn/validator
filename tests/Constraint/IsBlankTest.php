<?php

declare(strict_types=1);

namespace G\Validator\Tests\Constraint;

use G\Validator\Constraint\IsBlank;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(IsBlank::class)]
final class IsBlankTest extends TestCase
{
    #[DataProvider('blankValues')]
    public function testBlankValuePasses(mixed $value): void
    {
        self::assertFalse((new IsBlank())->validate($value)->hasViolations());
    }

    #[DataProvider('nonBlankValues')]
    public function testNonBlankValueFails(mixed $value): void
    {
        $violations = (new IsBlank())->validate($value);

        self::assertTrue($violations->hasViolations());
        self::assertSame(IsBlank::CODE, $violations->toArray()[0]->code);
    }

    public function testCustomMessage(): void
    {
        $violations = (new IsBlank(message: 'Must be blank.'))->validate('oops');

        self::assertSame('Must be blank.', $violations->toArray()[0]->message);
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function blankValues(): array
    {
        return [
            'null'            => [null],
            'empty string'    => [''],
            'spaces only'     => ['   '],
            'tab only'        => ["\t"],
            'newline only'    => ["\n"],
        ];
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function nonBlankValues(): array
    {
        return [
            'non-empty string' => ['hello'],
            'zero integer'     => [0],
            'false'            => [false],
            'empty array'      => [[]],
            'float zero'       => [0.0],
        ];
    }
}
