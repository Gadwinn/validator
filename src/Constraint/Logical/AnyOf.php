<?php

declare(strict_types=1);

namespace G\Validator\Constraint\Logical;

use Attribute;
use G\Validator\Constraint\ConstraintInterface;
use G\Validator\ViolationListInterface;
use G\Validator\Violation;
use G\Validator\ViolationList;

/**
 * Logical OR: at least one constraint must pass.
 *
 * Returns a single violation if all constraints fail.
 * Returns an empty violation list as soon as one constraint passes.
 *
 * @example new AnyOf([new IsEmail(), new Regex('/^@\w+$/')])
 */
#[Attribute(
    Attribute::TARGET_PROPERTY |
        Attribute::TARGET_PARAMETER |
        Attribute::TARGET_METHOD |
        Attribute::IS_REPEATABLE
)]
final class AnyOf implements ConstraintInterface
{
    public const string CODE = 'ANY_OF';
    private const string DEFAULT_MESSAGE = 'The value must satisfy at least one of the given constraints.';

    /**
     * @param list<ConstraintInterface> $constraints
     */
    public function __construct(
        private readonly array $constraints,
        private readonly ?string $message = null,
    ) { //
    }

    public function validate(mixed $value, string $path = ''): ViolationListInterface
    {
        $violations = new ViolationList();
        $evaluable = true;

        foreach ($this->constraints as $constraint) {
            $inner = $constraint->validate($value, $path);
            if (!$inner->hasViolations()) {
                return $violations; // At least one passes → valid
            }

            $evaluable = $evaluable && !NotEvaluable::is($inner);
        }

        $violations->add(new Violation(
            message: $this->message ?? self::DEFAULT_MESSAGE,
            constraint: self::class,
            path: $path,
            code: self::CODE,
            invalidValue: $value,
            evaluable: $evaluable,
        ));
        return $violations;
    }
}
