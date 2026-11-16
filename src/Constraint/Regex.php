<?php

declare(strict_types=1);

namespace G\Validator\Constraint;

use Attribute;
use InvalidArgumentException;

/**
 * Validates that a string matches a given regular expression pattern.
 *
 * @example new Regex('/^\d{4}$/')
 * @example new Regex('/^[a-z]+$/i')
 */
#[Attribute(
    Attribute::TARGET_PROPERTY |
        Attribute::TARGET_PARAMETER |
        Attribute::TARGET_METHOD |
        Attribute::IS_REPEATABLE
)]
final class Regex extends AbstractConstraint
{
    public const string CODE = 'REGEX';

    public function __construct(
        private readonly string $pattern,
        ?string $message = null,
    ) {
        $this->assertValidPattern($pattern);
        $this->message = $message;
    }

    protected function isValid(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }

        return preg_match($this->pattern, $value) === 1;
    }

    protected function getDefaultMessage(): string
    {
        return sprintf('The value does not match the pattern "%s".', $this->pattern);
    }

    protected function getConstraintCode(): string
    {
        return self::CODE;
    }

    /**
     * Validates that the regex pattern is syntactically correct.
     *
     * @throws InvalidArgumentException When the pattern is invalid.
     */
    private function assertValidPattern(string $pattern): void
    {
        set_error_handler(static fn(): bool => true, E_WARNING);

        try {
            $result = preg_match($pattern, '');
        } finally {
            restore_error_handler();
        }

        if ($result === false) {
            throw new InvalidArgumentException(
                sprintf('Invalid regex pattern: "%s".', $pattern)
            );
        }
    }
}
