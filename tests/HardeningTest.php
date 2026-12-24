<?php

declare(strict_types=1);

namespace G\Validator\Tests;

use G\Validator\Constraint\IsBlank;
use G\Validator\Constraint\IsEmail;
use G\Validator\Constraint\Logical\All;
use G\Validator\Constraint\Logical\AnyOf;
use G\Validator\Constraint\Logical\Not;
use G\Validator\Constraint\Logical\OneOf;
use G\Validator\Constraint\PasswordStrength;
use G\Validator\Constraint\Regex;
use G\Validator\Constraint\Type;
use G\Validator\Validator;
use G\Validator\ViolationInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ParentWithPrivateProperties
{
    #[IsEmail]
    private string $email = 'not an email';

    #[IsEmail]
    protected string $visible = 'not an email';

    public function __construct(
        #[IsEmail]
        private string $promoted = 'not an email'
    ) {
    }

    public function read(): string
    {
        return $this->email . $this->promoted;
    }
}

final class ChildWithoutOwnProperties extends ParentWithPrivateProperties
{
}

final class HardeningTest extends TestCase
{
    public function testPrivatePropertiesOfTheParentsAreValidated(): void
    {
        $violations = (new Validator())->validate(new ChildWithoutOwnProperties());
        $paths = array_map(static fn (ViolationInterface $v): string => $v->getPath(), $violations->toArray());
        sort($paths);

        self::assertSame(['email', 'promoted', 'visible'], $paths);
    }

    #[DataProvider('unexaminedValues')]
    public function testNotRefusesAValueThatNothingExamined(mixed $value): void
    {
        $regex = new Regex('/<script/u');

        self::assertTrue($regex->validate($value)->hasViolations());
        self::assertTrue((new Not($regex))->validate($value)->hasViolations());
        self::assertTrue((new Not(new Not($regex)))->validate($value)->hasViolations());
        self::assertTrue((new Not(new AnyOf([$regex, new IsEmail()])))->validate($value)->hasViolations());
        self::assertTrue((new Not(new OneOf([$regex, new IsEmail()])))->validate($value)->hasViolations());
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function unexaminedValues(): iterable
    {
        yield 'invalid UTF-8' => ["<script>\xFF"];
        yield 'array' => [['<script>']];
    }

    public function testNotAcceptsAnExaminedOrMissingValue(): void
    {
        $not = new Not(new Regex('/<script/u'));

        self::assertFalse($not->validate('hello')->hasViolations());
        self::assertFalse($not->validate(null)->hasViolations());
        self::assertTrue($not->validate('<script>')->hasViolations());
    }

    public function testInvalidValueStaysOutOfJsonAndDumps(): void
    {
        $violations = (new PasswordStrength())->validate('hunter2', 'password');

        self::assertStringNotContainsString('hunter2', (string) json_encode($violations->toArray()));
        self::assertStringNotContainsString('hunter2', print_r($violations, true));
        self::assertSame('hunter2', $violations->toArray()[0]->getInvalidValue());
    }

    public function testHugePasswordIsAnalysedQuickly(): void
    {
        $value = str_repeat('aB3$', 2_500_000);
        $before = memory_get_usage();
        memory_reset_peak_usage();

        self::assertFalse((new PasswordStrength())->validate($value)->hasViolations());
        self::assertLessThan(5_000_000, memory_get_peak_usage() - $before);
    }

    public function testMisspelledTypeIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Type('interger');
    }

    public function testInvisibleCharactersAreBlank(): void
    {
        foreach (["\u{00A0}", "\u{200B}\u{FEFF}", " \t\u{3000}\n", "\u{2800}"] as $value) {
            self::assertFalse((new IsBlank())->validate($value)->hasViolations(), bin2hex($value));
        }

        foreach (['a', "\u{00A0}é", "\xFF"] as $value) {
            self::assertTrue((new IsBlank())->validate($value)->hasViolations(), bin2hex($value));
        }
    }

    public function testOneOfAcceptsAValueThatOnlyTheRegexCannotRead(): void
    {
        $id = new OneOf([new Type('int'), new Regex('/^\d+$/D')]);

        self::assertFalse($id->validate(42)->hasViolations());
        self::assertFalse($id->validate('42')->hasViolations());
        self::assertTrue($id->validate('x')->hasViolations());
        self::assertTrue($id->validate(4.2)->hasViolations());
        self::assertTrue((new OneOf([new Type('string'), new Regex('/a/u')]))->validate("a\xFF")->hasViolations());
    }

    public function testNotAcceptsAValueThatAnotherConstraintAlreadyRefused(): void
    {
        $admin = new All([new Type('string'), new Regex('/^admin/')]);

        self::assertFalse((new Not($admin))->validate(42)->hasViolations());
        self::assertFalse((new Not($admin))->validate('user')->hasViolations());
        self::assertTrue((new Not($admin))->validate('admin1')->hasViolations());
        self::assertFalse((new Not(new OneOf([new Type('int'), new Type('number'), new Regex('/a/')])))
            ->validate(42)->hasViolations());
    }

    public function testNotKeepsItsOwnMessageForAnUnexaminedValue(): void
    {
        $violation = (new Not(new Regex('/<script/u'), 'HTML is not allowed'))->validate(['<script>'])->toArray()[0];

        self::assertSame('HTML is not allowed', $violation->getMessage());
        self::assertSame(Not::CODE, $violation->getCode());
    }

    public function testAnArrayOfEmailsIsNotHarmless(): void
    {
        $not = new Not(new IsEmail());

        self::assertTrue($not->validate(['user@example.com'])->hasViolations());
        self::assertFalse($not->validate(null)->hasViolations());
        self::assertFalse($not->validate(42)->hasViolations());
    }
}
