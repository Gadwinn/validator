<?php

declare(strict_types=1);

namespace G\Validator\Constraint;

use Attribute;

/**
 * Validates that a numeric value is greater than or equal to a threshold.
 *
 * @example new GreaterThanOrEqual(0)
 * @example new GreaterThanOrEqual(18.0)
 */
#[Attribute(
    Attribute::TARGET_PROPERTY |
        Attribute::TARGET_PARAMETER |
        Attribute::TARGET_METHOD |
        Attribute::IS_REPEATABLE
)]
final class GreaterThanOrEqual extends AbstractConstraint
{
    public const string CODE = 'GREATER_THAN_OR_EQUAL';

    public function __construct(
        private readonly int|float $threshold,
        ?string $message = null,
    ) {
        $this->message = $message;
    }

    protected function isValid(mixed $value): bool
    {
        if (!is_int($value) && !is_float($value)) {
            return false;
        }

        return $value >= $this->threshold;
    }

    protected function getDefaultMessage(): string
    {
        return sprintf('The value must be greater than or equal to %s.', $this->threshold);
    }

    protected function getConstraintCode(): string
    {
        return self::CODE;
    }
}
