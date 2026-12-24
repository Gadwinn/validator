<?php

declare(strict_types=1);

namespace G\Validator\Constraint;

use Attribute;
use InvalidArgumentException;

/**
 * Validates the strength of a password using Shannon entropy (bits).
 *
 * Shannon entropy measures the actual information content of the password by looking
 * at the frequency distribution of its characters:
 *
 *   H = -Σ(pᵢ × log₂(pᵢ)) × L
 *
 * where pᵢ is the relative frequency of each distinct character and L is the total
 * length. Unlike theoretical entropy (L × log₂(charsetSize)), Shannon naturally
 * penalises repetitions: a password of 8 identical characters scores 0 bits.
 *
 * Use the public THRESHOLD_* constants as named presets for the minEntropy parameter:
 *   - THRESHOLD_VERY_WEAK  =  0.0 bits  (any non-empty, non-trivial password)
 *   - THRESHOLD_WEAK       = 20.0 bits
 *   - THRESHOLD_FAIR       = 35.0 bits  (default)
 *   - THRESHOLD_STRONG     = 55.0 bits
 *   - THRESHOLD_VERY_STRONG = 75.0 bits
 *
 * @example new PasswordStrength()                                          // ≥ 35 bits (FAIR)
 * @example new PasswordStrength(PasswordStrength::THRESHOLD_STRONG)        // ≥ 55 bits
 * @example new PasswordStrength(minEntropy: 45.0)                          // custom threshold
 */
#[Attribute(
    Attribute::TARGET_PROPERTY |
        Attribute::TARGET_PARAMETER |
        Attribute::TARGET_METHOD |
        Attribute::IS_REPEATABLE
)]
final class PasswordStrength extends AbstractConstraint
{
    public const string CODE = 'PASSWORD_STRENGTH';

    /** Characters analysed at most: a huge value sent by a client must not cost memory */
    private const int MAX_ANALYSED = 4096;

    public const float THRESHOLD_VERY_WEAK   =  0.0;
    public const float THRESHOLD_WEAK        = 20.0;
    public const float THRESHOLD_FAIR        = 35.0;
    public const float THRESHOLD_STRONG      = 55.0;
    public const float THRESHOLD_VERY_STRONG = 75.0;

    public function __construct(
        private readonly float $minEntropy = self::THRESHOLD_FAIR,
        ?string $message = null,
    ) {
        if ($minEntropy < 0.0) {
            throw new InvalidArgumentException(
                sprintf('minEntropy must be a non-negative float, got %s.', $minEntropy)
            );
        }

        $this->message = $message;
    }

    protected function isValid(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }

        return $this->computeEntropy($value) >= $this->minEntropy;
    }

    private function computeEntropy(#[\SensitiveParameter] string $password): float
    {
        $chars = preg_split('//u', mb_substr($password, 0, self::MAX_ANALYSED), -1, PREG_SPLIT_NO_EMPTY);
        if ($chars === false || $chars === []) {
            return 0.0;
        }

        $length = count($chars);
        $frequencies = array_count_values($chars);

        $perCharEntropy = 0.0;
        foreach ($frequencies as $count) {
            $probability = $count / $length;
            $perCharEntropy -= $probability * log($probability, 2.0);
        }

        return $perCharEntropy * $length;
    }

    protected function getDefaultMessage(): string
    {
        return sprintf(
            'The password entropy must be at least %.1f bits.',
            $this->minEntropy,
        );
    }

    protected function getConstraintCode(): string
    {
        return self::CODE;
    }
}
