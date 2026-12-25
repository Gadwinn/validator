<?php

declare(strict_types=1);

namespace G\Validator\Constraint;

use Attribute;

/**
 * Validates that a value is blank: null, an empty string, or a string of whitespace and invisible
 * characters only (no-break space, zero-width space...).
 *
 * Combine with Not to require a non-blank value: new Not(new IsBlank()).
 */
#[Attribute(
    Attribute::TARGET_PROPERTY |
        Attribute::TARGET_PARAMETER |
        Attribute::TARGET_METHOD |
        Attribute::IS_REPEATABLE
)]
final class IsBlank extends AbstractConstraint
{
    public const string CODE = 'IS_BLANK';
    /** Spaces, control and formatting characters, Braille blank and Hangul filler */
    private const string REGEX_INVISIBLE = '/^[\s\p{Z}\p{Cc}\p{Cf}\x{2800}\x{3164}]*$/Du';
    private const string DEFAULT_MESSAGE = 'The value must be blank (null or empty string).';

    public function __construct(?string $message = null)
    {
        $this->message = $message;
    }

    protected function isValid(mixed $value): bool
    {
        if ($value === null) {
            return true;
        }

        if (!is_string($value)) {
            return false;
        }

        return trim($value) === '' || preg_match(self::REGEX_INVISIBLE, $value) === 1;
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
