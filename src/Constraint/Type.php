<?php

declare(strict_types=1);

namespace G\Validator\Constraint;

use Attribute;
use InvalidArgumentException;

/**
 * Validates that a value matches the expected PHP type.
 *
 * Supported types: null, bool/boolean, int/integer, float/double, number (int or float),
 * string, array, object/class, json, email.
 * A class or interface name (e.g. MyClass::class) performs an instanceof check.
 *
 * @example new Type('int')
 * @example new Type('email')
 * @example new Type(\DateTimeImmutable::class)
 */
#[Attribute(
    Attribute::TARGET_PROPERTY |
        Attribute::TARGET_PARAMETER |
        Attribute::TARGET_METHOD |
        Attribute::IS_REPEATABLE
)]
final class Type extends AbstractConstraint
{
    public const string CODE = 'TYPE';
    private const array TYPES = [
        'null', 'bool', 'boolean', 'int', 'integer', 'float', 'double', 'number', 'string', 'array',
        'object', 'class', 'json', 'email',
    ];

    /**
     * @throws InvalidArgumentException When the type is neither a known one, nor a class or interface.
     */
    public function __construct(
        private readonly string $type,
        ?string $message = null,
    ) {
        if (!in_array($type, self::TYPES, true) && !class_exists($type) && !interface_exists($type)) {
            throw new InvalidArgumentException(sprintf('Unknown type: "%s".', $type));
        }

        $this->message = $message;
    }

    protected function isValid(mixed $value): bool
    {
        return match ($this->type) {
            'null' => $value === null,
            'bool', 'boolean' => is_bool($value),
            'int', 'integer' => is_int($value),
            'float', 'double' => is_float($value),
            'number' => is_int($value) || is_float($value),
            'string' => is_string($value),
            'array' => is_array($value),
            'object', 'class' => is_object($value),
            'json' => is_string($value) && json_validate($value),
            'email' => is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
            default => $value instanceof $this->type, // class or interface name
        };
    }

    protected function getDefaultMessage(): string
    {
        return sprintf('The value must be of type "%s".', $this->type);
    }

    protected function getConstraintCode(): string
    {
        return self::CODE;
    }
}
