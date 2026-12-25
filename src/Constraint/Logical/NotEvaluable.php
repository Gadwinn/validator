<?php

declare(strict_types=1);

namespace G\Validator\Constraint\Logical;

use G\Validator\Violation;
use G\Validator\ViolationListInterface;

/**
 * Tells "could not be checked" from "checked and not satisfied": a logical constraint draws no
 * conclusion from the former.
 *
 * @internal
 */
final class NotEvaluable
{
    /**
     * True when the violations only come from constraints that could not be checked: a single
     * checked one is enough to know that the whole is not satisfied.
     */
    public static function is(ViolationListInterface $violations): bool
    {
        foreach ($violations as $violation) {
            if (!$violation instanceof Violation || $violation->evaluable) {
                return false;
            }
        }

        return $violations->hasViolations();
    }
}
