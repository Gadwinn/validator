<?php

declare(strict_types=1);

namespace G\Validator\Constraint\Logical;

use Attribute;
use G\Validator\Constraint\ConstraintInterface;
use G\Validator\ViolationListInterface;
use G\Validator\ViolationList;

/**
 * Logical AND: all constraints must pass.
 *
 * Collects and returns violations from every constraint that fails.
 * This is the implicit default when multiple constraints are passed to Validator::validate().
 *
 * @example new All([new MinLength(8), new Regex('/[A-Z]/')])
 */
#[Attribute(
    Attribute::TARGET_PROPERTY |
        Attribute::TARGET_PARAMETER |
        Attribute::TARGET_METHOD |
        Attribute::IS_REPEATABLE
)]
final class All implements ConstraintInterface
{
    /**
     * @param list<ConstraintInterface> $constraints
     */
    public function __construct(
        private readonly array $constraints,
    ) { //
    }

    public function validate(mixed $value, string $path = ''): ViolationListInterface
    {
        $violations = new ViolationList();

        foreach ($this->constraints as $constraint) {
            $violations->merge($constraint->validate($value, $path));
        }

        return $violations;
    }
}
