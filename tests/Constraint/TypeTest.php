<?php

declare(strict_types=1);

namespace G\Validator\Tests\Constraint;

use G\Validator\Constraint\Type;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

#[CoversClass(Type::class)]
final class TypeTest extends TestCase
{
    #[DataProvider('validValues')]
    public function testValidValue(string $type, mixed $value): void
    {
        self::assertFalse((new Type($type))->validate($value)->hasViolations());
    }

    #[DataProvider('invalidValues')]
    public function testInvalidValue(string $type, mixed $value): void
    {
        $violations = (new Type($type))->validate($value);

        self::assertTrue($violations->hasViolations());
        self::assertSame(Type::CODE, $violations->toArray()[0]->code);
    }

    public function testCustomMessage(): void
    {
        $violations = (new Type('int', message: 'Must be int.'))->validate('nope');

        self::assertSame('Must be int.', $violations->toArray()[0]->message);
    }

    public function testPathIsPreservedInViolation(): void
    {
        $violations = (new Type('int'))->validate('x', 'age');

        self::assertSame('age', $violations->toArray()[0]->path);
    }

    public function testInstanceofCheckWithFqcn(): void
    {
        self::assertFalse((new Type(stdClass::class))->validate(new stdClass())->hasViolations());
        self::assertTrue((new Type(stdClass::class))->validate('string')->hasViolations());
    }

    /**
     * @return array<string, array{string, mixed}>
     */
    public static function validValues(): array
    {
        return [
            'null type with null'     => ['null', null],
            'bool with true'          => ['bool', true],
            'bool with false'         => ['bool', false],
            'boolean alias'           => ['boolean', true],
            'int with 42'             => ['int', 42],
            'integer alias'           => ['integer', 0],
            'float with 3.14'         => ['float', 3.14],
            'double alias'            => ['double', 1.0],
            'number alias'            => ['number', 0.5],
            'string with hello'       => ['string', 'hello'],
            'array with list'         => ['array', [1, 2, 3]],
            'array empty'             => ['array', []],
            'object with stdClass'    => ['object', new stdClass()],
            'class alias'             => ['class', new stdClass()],
            'json with object'        => ['json', '{"key":"value"}'],
            'json with array'         => ['json', '[1,2,3]'],
            'email valid'             => ['email', 'user@example.com'],
        ];
    }

    /**
     * @return array<string, array{string, mixed}>
     */
    public static function invalidValues(): array
    {
        return [
            'null type with string'   => ['null', 'hello'],
            'null type with 0'        => ['null', 0],
            'bool with 1'             => ['bool', 1],
            'bool with null'          => ['bool', null],
            'int with string'         => ['int', '42'],
            'int with float'          => ['int', 1.5],
            'int with null'           => ['int', null],
            'float with int'          => ['float', 1],
            'float with null'         => ['float', null],
            'string with int'         => ['string', 123],
            'string with null'        => ['string', null],
            'array with string'       => ['array', 'hello'],
            'array with null'         => ['array', null],
            'object with string'      => ['object', 'hello'],
            'object with null'        => ['object', null],
            'json invalid string'     => ['json', 'not json'],
            'json with int'           => ['json', 42],
            'email invalid'           => ['email', 'not-an-email'],
            'email without domain'    => ['email', 'user@'],
            'email with null'         => ['email', null],
        ];
    }

    public function testNumberAcceptsIntegersAndFloats(): void
    {
        self::assertFalse((new Type('number'))->validate(5)->hasViolations());
        self::assertFalse((new Type('number'))->validate(0.5)->hasViolations());
        self::assertTrue((new Type('number'))->validate('5')->hasViolations());
        self::assertTrue((new Type('float'))->validate(5)->hasViolations());
    }

    public function testInterfaceNameIsAnInstanceofCheck(): void
    {
        self::assertFalse((new Type(\Countable::class))->validate(new \ArrayObject())->hasViolations());
        self::assertTrue((new Type(\Countable::class))->validate(new stdClass())->hasViolations());
    }

    public function testUnknownTypeIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Type('Unknown\ClassName');
    }
}
