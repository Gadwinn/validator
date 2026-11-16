<?php

declare(strict_types=1);

namespace G\Validator\Tests\Constraint;

use G\Validator\Constraint\PasswordStrength;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(PasswordStrength::class)]
final class PasswordStrengthTest extends TestCase
{
    /**
     * Verifies that a password passes a given threshold but fails the next one.
     *
     * Shannon entropy reference values:
     *   - 'abc'              ≈  4.8 bits  (3 unique lowercase, log₂(3) × 3)
     *   - 'abcdefghi'        ≈ 28.5 bits  (9 unique lowercase, log₂(9) × 9)
     *   - 'Abcde1fgh!X'      ≈ 38.1 bits  (11 unique mixed chars, log₂(11) × 11)
     *   - 'P@ssw0rd!XYZ123'  ≈ 56.6 bits  (15 chars, 's' repeated once)
     *
     * @param non-empty-string $password
     */
    #[DataProvider('thresholdBoundaries')]
    public function testPasswordMeetsThresholdButFailsNext(
        string $password,
        float $passingThreshold,
        float $failingThreshold,
    ): void {
        self::assertFalse(
            (new PasswordStrength($passingThreshold))->validate($password)->hasViolations(),
            sprintf('Expected "%s" to pass threshold %.1f.', $password, $passingThreshold),
        );
        self::assertTrue(
            (new PasswordStrength($failingThreshold))->validate($password)->hasViolations(),
            sprintf('Expected "%s" to fail threshold %.1f.', $password, $failingThreshold),
        );
    }

    public function testVeryStrongPasswordPassesHighestThreshold(): void
    {
        // 'P@ssw0rd!XYZ12345678' ≈ 84.4 bits Shannon (20 chars, 19 unique)
        self::assertFalse(
            (new PasswordStrength(PasswordStrength::THRESHOLD_VERY_STRONG))->validate('P@ssw0rd!XYZ12345678')->hasViolations()
        );
    }

    public function testNullFails(): void
    {
        self::assertTrue((new PasswordStrength(PasswordStrength::THRESHOLD_WEAK))->validate(null)->hasViolations());
    }

    public function testIntegerFails(): void
    {
        self::assertTrue((new PasswordStrength(PasswordStrength::THRESHOLD_WEAK))->validate(12345678)->hasViolations());
    }

    public function testCustomMessage(): void
    {
        // 'short' ≈ 11.6 bits Shannon → fails a 200-bit threshold
        $violations = (new PasswordStrength(minEntropy: 200.0, message: 'Weak password.'))->validate('short');

        self::assertSame('Weak password.', $violations->toArray()[0]->getMessage());
    }

    public function testNegativeMinEntropyThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new PasswordStrength(-1.0);
    }

    public function testDefaultMinEntropyIsFair(): void
    {
        // 'P@ssw0rd!XYZ1' ≈ 49.8 bits Shannon ≥ THRESHOLD_FAIR (35.0) → passes default
        self::assertFalse((new PasswordStrength())->validate('P@ssw0rd!XYZ1')->hasViolations());

        // 'abc' ≈ 4.8 bits Shannon < THRESHOLD_FAIR (35.0) → fails default
        self::assertTrue((new PasswordStrength())->validate('abc')->hasViolations());
    }

    public function testDefaultMessageContainsThreshold(): void
    {
        $violations = (new PasswordStrength(PasswordStrength::THRESHOLD_STRONG))->validate('weak');

        self::assertStringContainsString('55.0', $violations->toArray()[0]->getMessage());
    }

    public function testViolationCodeIsSet(): void
    {
        $violations = (new PasswordStrength(PasswordStrength::THRESHOLD_STRONG))->validate('weak');

        self::assertSame(PasswordStrength::CODE, $violations->toArray()[0]->getCode());
    }

    /**
     * @return array<string, array{string, float, float}>
     */
    public static function thresholdBoundaries(): array
    {
        return [
            // 'abc' ≈ 4.8 bits (log₂(3) × 3)  → passes VERY_WEAK (0), fails WEAK (20)
            'below weak threshold'         => ['abc',             PasswordStrength::THRESHOLD_VERY_WEAK, PasswordStrength::THRESHOLD_WEAK],
            // 'abcdefghi' ≈ 28.5 bits (log₂(9) × 9) → passes WEAK (20), fails FAIR (35)
            'weak to fair boundary'        => ['abcdefghi',       PasswordStrength::THRESHOLD_WEAK,      PasswordStrength::THRESHOLD_FAIR],
            // 'Abcde1fgh!X' ≈ 38.1 bits (log₂(11) × 11) → passes FAIR (35), fails STRONG (55)
            'fair to strong boundary'      => ['Abcde1fgh!X',     PasswordStrength::THRESHOLD_FAIR,      PasswordStrength::THRESHOLD_STRONG],
            // 'P@ssw0rd!XYZ123' ≈ 56.6 bits (15 chars, 's' ×2) → passes STRONG (55), fails VERY_STRONG (75)
            'strong to very-strong bound'  => ['P@ssw0rd!XYZ123', PasswordStrength::THRESHOLD_STRONG,    PasswordStrength::THRESHOLD_VERY_STRONG],
        ];
    }
}
