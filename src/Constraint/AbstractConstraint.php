<?php

declare(strict_types=1);

namespace G\Validator\Constraint;

use G\Validator\ViolationListInterface;
use G\Validator\Violation;
use G\Validator\ViolationList;

/**
 * Base class for simple pass/fail constraints.
 *
 * Subclasses must implement isValid(), getDefaultMessage(), and getConstraintCode().
 * Each subclass constructor should assign $this->message = $message to support
 * custom messages passed by the caller.
 */
abstract class AbstractConstraint implements ConstraintInterface
{
    /**
     * Optional custom error message, overrides the default when set.
     */
    protected ?string $message = null;

    /**
     * Returns true if the value satisfies this constraint, false otherwise.
     */
    abstract protected function isValid(mixed $value): bool;

    /**
     * Returns false when the constraint could not be checked on this value, which is not the same
     * as "not satisfied": Not would otherwise accept a value that nothing has examined.
     */
    protected function isEvaluable(mixed $value): bool
    {
        return true;
    }

    /**
     * Returns the default violation message when no custom message is provided.
     */
    abstract protected function getDefaultMessage(): string;

    /**
     * Returns the short uppercase code identifying this constraint (e.g. "IS_EMAIL").
     */
    abstract protected function getConstraintCode(): string;

    public function validate(mixed $value, string $path = ''): ViolationListInterface
    {
        $violations = new ViolationList();

        if (!$this->isValid($value)) {
            $violations->add(new Violation(
                message: $this->message ?? $this->getDefaultMessage(),
                constraint: static::class,
                path: $path,
                code: $this->getConstraintCode(),
                invalidValue: $value,
                evaluable: $this->isEvaluable($value),
            ));
        }

        return $violations;
    }
}
