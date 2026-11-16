<?php

declare(strict_types=1);

namespace G\Validator;

/**
 * Represents a single validation violation.
 */
interface ViolationInterface
{
    /**
     * Returns the human-readable error message.
     */
    public function getMessage(): string;

    /**
     * Returns the fully-qualified class name of the constraint that triggered the violation.
     */
    public function getConstraint(): string;

    /**
     * Returns the path to the validated element (property name, method name, etc.).
     */
    public function getPath(): string;

    /**
     * Returns the short uppercase code identifying the constraint (e.g. "IS_EMAIL").
     */
    public function getCode(): string;

    /**
     * Returns the invalid value that triggered the violation.
     */
    public function getInvalidValue(): mixed;
}
