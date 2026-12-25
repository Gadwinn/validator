<?php

declare(strict_types=1);

namespace G\Validator\Constraint\Logical;

use Attribute;
use G\Validator\Constraint\ConstraintInterface;
use G\Validator\ViolationListInterface;
use G\Validator\Violation;
use G\Validator\ViolationList;

/**
 * Logical NOT: the wrapped constraint must fail.
 *
 * Adds a violation when the inner constraint passes.
 * Returns no violation when the inner constraint fails, except when it could not be checked (e.g. a
 * regex on invalid UTF-8): the value is then refused.
 *
 * @example new Not(new IsBlank())     // value must not be blank
 * @example new Not(new IsEmail())     // value must not look like an email
 */
#[Attribute(
    Attribute::TARGET_PROPERTY |
        Attribute::TARGET_PARAMETER |
        Attribute::TARGET_METHOD |
        Attribute::IS_REPEATABLE
)]
final class Not implements ConstraintInterface
{
    public const string CODE = 'NOT';
    private const string DEFAULT_MESSAGE = 'The value must not satisfy the given constraint.';

    public function __construct(
        private readonly ConstraintInterface $constraint,
        private readonly ?string $message = null,
    ) { //
    }

    public function validate(mixed $value, string $path = ''): ViolationListInterface
    {
        $violations = new ViolationList();
        $inner = $this->constraint->validate($value, $path);
        $evaluable = !NotEvaluable::is($inner);

        if (!$inner->hasViolations() || !$evaluable) {
            $violations->add(new Violation(
                message: $this->message ?? self::DEFAULT_MESSAGE,
                constraint: self::class,
                path: $path,
                code: self::CODE,
                invalidValue: $value,
                evaluable: $evaluable,
            ));
        }

        return $violations;
    }
}
