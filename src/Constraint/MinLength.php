<?php

declare(strict_types=1);

namespace G\Validator\Constraint;

use Attribute;

/**
 * Validates that a string or array has a minimum length / count.
 *
 * Uses mb_strlen() for strings (multibyte-safe) and count() for arrays.
 *
 * @example new MinLength(3)
 */
#[Attribute(
    Attribute::TARGET_PROPERTY |
        Attribute::TARGET_PARAMETER |
        Attribute::TARGET_METHOD |
        Attribute::IS_REPEATABLE
)]
final class MinLength extends AbstractConstraint
{
    public const string CODE = 'MIN_LENGTH';

    public function __construct(
        private readonly int $min,
        ?string $message = null,
    ) {
        $this->message = $message;
    }

    protected function isValid(mixed $value): bool
    {
        if (is_string($value)) {
            return mb_strlen($value) >= $this->min;
        }

        if (is_array($value)) {
            return count($value) >= $this->min;
        }

        return false;
    }

    protected function getDefaultMessage(): string
    {
        return sprintf('The value must have a minimum length of %d.', $this->min);
    }

    protected function getConstraintCode(): string
    {
        return self::CODE;
    }
}
