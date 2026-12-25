<?php

declare(strict_types=1);

namespace G\Validator\Constraint\Logical;

use Attribute;
use G\Validator\Constraint\ConstraintInterface;
use G\Validator\ViolationListInterface;
use G\Validator\Violation;
use G\Validator\ViolationList;

/**
 * Logical XOR: exactly one constraint must pass.
 *
 * Adds a violation if zero or more than one constraint passes.
 *
 * @example new OneOf([new Type('int'), new Type('float')])
 */
#[Attribute(
    Attribute::TARGET_PROPERTY |
        Attribute::TARGET_PARAMETER |
        Attribute::TARGET_METHOD |
        Attribute::IS_REPEATABLE
)]
final class OneOf implements ConstraintInterface
{
    public const string CODE = 'ONE_OF';
    private const string DEFAULT_MESSAGE = 'The value must satisfy exactly one of the given constraints.';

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
        $passCount = 0;
        $evaluable = true;

        foreach ($this->constraints as $constraint) {
            $inner = $constraint->validate($value, $path);
            if (!$inner->hasViolations()) {
                $passCount++;
            }

            $evaluable = $evaluable && !NotEvaluable::is($inner);
        }

        // A regex says nothing of a string it could not read, which may satisfy it too. Any other
        // value simply does not match.
        if ($passCount !== 1 || (!$evaluable && is_string($value))) {
            $violations->add(new Violation(
                message: $this->message ?? self::DEFAULT_MESSAGE,
                constraint: self::class,
                path: $path,
                code: self::CODE,
                invalidValue: $value,
                evaluable: $evaluable || $passCount > 1,
            ));
        }

        return $violations;
    }
}
