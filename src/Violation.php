<?php

declare(strict_types=1);

namespace G\Validator;

use JsonSerializable;

/**
 * Represents a single validation violation.
 *
 * The invalid value may be a password: it is left out of JSON and of dumps, and only given by
 * getInvalidValue().
 *
 * @see ViolationList
 */
final readonly class Violation implements ViolationInterface, JsonSerializable
{
    public function __construct(
        /** The human-readable error message. */
        public string $message,
        /** The fully-qualified class name of the constraint that triggered the violation. */
        public string $constraint,
        /** The path to the validated element (property name, method name, etc.). */
        public string $path = '',
        /** A short uppercase code identifying the constraint (e.g. "IS_EMAIL"). */
        public string $code = '',
        /** The invalid value that triggered the violation. */
        public mixed $invalidValue = null,
        /** False when the constraint could not be checked, rather than checked and not satisfied. */
        public bool $evaluable = true,
    ) { //
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function getConstraint(): string
    {
        return $this->constraint;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getInvalidValue(): mixed
    {
        return $this->invalidValue;
    }

    /**
     * @return array<string, string>
     */
    public function jsonSerialize(): array
    {
        return [
            'message' => $this->message,
            'constraint' => $this->constraint,
            'path' => $this->path,
            'code' => $this->code,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function __debugInfo(): array
    {
        return [...$this->jsonSerialize(), 'invalidValue' => '(' . get_debug_type($this->invalidValue) . ')'];
    }
}
