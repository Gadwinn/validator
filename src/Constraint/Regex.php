<?php

declare(strict_types=1);

namespace G\Validator\Constraint;

use Attribute;
use InvalidArgumentException;

/**
 * Validates that a string matches a given regular expression pattern.
 *
 * Beware: without the D modifier, $ also accepts a trailing line break.
 *
 * @example new Regex('/^\d{4}$/D')
 * @example new Regex('/^[a-z]+$/Di')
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

    /**
     * An array, or a string on which the regex engine gives up (invalid UTF-8 with /u, backtracking
     * limit), has not been examined.
     */
    protected function isEvaluable(mixed $value): bool
    {
        return $value === null || (is_string($value) && preg_match($this->pattern, $value) !== false);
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
