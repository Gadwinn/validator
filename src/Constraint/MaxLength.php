<?php

declare(strict_types=1);

namespace G\Validator\Constraint;

use Attribute;

/**
 * Validates that a string or array does not exceed a maximum length / count.
 *
 * Uses mb_strlen() for strings (multibyte-safe) and count() for arrays.
 *
 * @example new MaxLength(255)
 */
#[Attribute(
    Attribute::TARGET_PROPERTY |
        Attribute::TARGET_PARAMETER |
        Attribute::TARGET_METHOD |
        Attribute::IS_REPEATABLE
)]
final class MaxLength extends AbstractConstraint
{
    public const string CODE = 'MAX_LENGTH';

    public function __construct(
        private readonly int $max,
        ?string $message = null,
    ) {
        $this->message = $message;
    }

    protected function isValid(mixed $value): bool
    {
        if (is_string($value)) {
            return mb_strlen($value) <= $this->max;
        }

        if (is_array($value)) {
            return count($value) <= $this->max;
        }

        return false;
    }

    protected function getDefaultMessage(): string
    {
        return sprintf('The value must have a maximum length of %d.', $this->max);
    }

    protected function getConstraintCode(): string
    {
        return self::CODE;
    }
}
