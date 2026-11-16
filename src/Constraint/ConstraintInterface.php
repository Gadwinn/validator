<?php

declare(strict_types=1);

namespace G\Validator\Constraint;

use G\Validator\ViolationListInterface;

interface ConstraintInterface
{
    /**
     * Validates a value and returns a list of violations.
     * An empty list means the value is valid.
     */
    public function validate(mixed $value, string $path = ''): ViolationListInterface;
}
