<?php

declare(strict_types=1);

namespace G\Validator;

/**
 * Represents a single validation violation.
 *
 * @see ViolationList
 */
final readonly class Violation implements ViolationInterface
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
}
