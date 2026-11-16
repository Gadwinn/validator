<?php

declare(strict_types=1);

namespace G\Validator;

use G\Validator\Constraint\ConstraintInterface;

/**
 * Entry point for validating values against constraints.
 */
interface ValidatorInterface
{
    /**
     * Validates a value against the active constraints and returns a list of violations.
     *
     * @param list<ConstraintInterface> $constraints Constraints that override the defaults.
     */
    public function validate(mixed $value, array $constraints = []): ViolationListInterface;
}
