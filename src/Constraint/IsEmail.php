<?php

declare(strict_types=1);

namespace G\Validator\Constraint;

use Attribute;

/**
 * Validates that a value is a syntactically valid email address.
 *
 * Uses PHP's FILTER_VALIDATE_EMAIL filter internally.
 */
#[Attribute(
    Attribute::TARGET_PROPERTY |
        Attribute::TARGET_PARAMETER |
        Attribute::TARGET_METHOD |
        Attribute::IS_REPEATABLE
)]
final class IsEmail extends AbstractConstraint
{
    public const string CODE = 'IS_EMAIL';
    private const string DEFAULT_MESSAGE = 'The value is not a valid email address.';

    public function __construct(?string $message = null)
    {
        $this->message = $message;
    }

    protected function isValid(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }

        return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * An array may hold email addresses.
     */
    protected function isEvaluable(mixed $value): bool
    {
        return $value === null || is_scalar($value);
    }

    protected function getDefaultMessage(): string
    {
        return self::DEFAULT_MESSAGE;
    }

    protected function getConstraintCode(): string
    {
        return self::CODE;
    }
}
