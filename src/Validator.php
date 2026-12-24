<?php

declare(strict_types=1);

namespace G\Validator;

use G\Validator\Constraint\ConstraintInterface;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;

/**
 * Entry point for validating values against constraints.
 *
 * Supports two validation modes:
 *
 * 1. **Constraint-based** – pass constraints to the constructor (default) or override them
 *    per call:
 *    ```php
 *    $validator = new Validator([new IsEmail()]);
 *    $violations = $validator->validate($email);
 *    $violations = $validator->validate($email, [new MinLength(5)]); // override
 *    ```
 *
 * 2. **Attribute-based** – when no constraints are provided and the value is an object,
 *    constraints are read from PHP Attributes on its properties, promoted constructor
 *    parameters, and public parameterless methods:
 *    ```php
 *    $violations = (new Validator())->validate($userObject);
 *    ```
 */
class Validator implements ValidatorInterface
{
    /**
     * @param list<ConstraintInterface> $defaultConstraints
     */
    public function __construct(
        private readonly array $defaultConstraints = [],
    ) { //
    }

    /**
     * Validates a value against the active constraints.
     *
     * Resolution order:
     *  - If $constraints is non-empty → use $constraints
     *  - Else if $defaultConstraints is non-empty → use $defaultConstraints
     *  - Else if $value is an object → perform Attribute-based validation
     *
     * @param list<ConstraintInterface> $constraints Constraints that override the defaults.
     */
    public function validate(mixed $value, array $constraints = []): ViolationListInterface
    {
        $activeConstraints = $constraints !== [] ? $constraints : $this->defaultConstraints;

        if ($activeConstraints === [] && is_object($value)) {
            return $this->validateObject($value);
        }

        $violations = new ViolationList();

        foreach ($activeConstraints as $constraint) {
            $violations->merge($constraint->validate($value));
        }

        return $violations;
    }

    /**
     * Performs Attribute-based validation on an object.
     *
     * Inspects:
     *  - Class properties, including the private ones of the parent classes
     *  - Promoted constructor parameters
     *  - Public parameterless methods (validates their return value)
     */
    private function validateObject(object $object): ViolationListInterface
    {
        $violations = new ViolationList();
        $reflection = new ReflectionClass($object);

        $violations->merge($this->validateProperties($object, $reflection));
        for ($parent = $reflection->getParentClass(); $parent !== false; $parent = $parent->getParentClass()) {
            $violations->merge($this->validateProperties($object, $parent, ReflectionProperty::IS_PRIVATE));
        }

        // --- Public parameterless methods ---
        // Validates the return value of getter-style methods.
        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if (
                str_starts_with($method->getName(), '__')
                || $method->getNumberOfRequiredParameters() > 0
            ) {
                continue;
            }

            $constraints = $this->extractConstraintsFrom($method);

            if ($constraints === []) {
                continue;
            }

            $returnValue = $method->invoke($object);

            foreach ($constraints as $constraint) {
                $violations->merge($constraint->validate($returnValue, $method->getName() . '()'));
            }
        }

        return $violations;
    }

    /**
     * Validates the properties visible from a class. PHP gives the attributes of a promoted
     * constructor parameter to the property too.
     *
     * @param ReflectionClass<object> $reflection
     */
    private function validateProperties(
        object $object,
        ReflectionClass $reflection,
        ?int $filter = null
    ): ViolationListInterface {
        $violations = new ViolationList();

        foreach ($reflection->getProperties($filter) as $property) {
            $constraints = $this->extractConstraintsFrom($property);

            if ($constraints === []) {
                continue;
            }

            // A typed property that was never assigned cannot be read: it is validated as null.
            $value = $property->isInitialized($object) ? $property->getValue($object) : null;

            foreach ($constraints as $constraint) {
                $violations->merge($constraint->validate($value, $property->getName()));
            }
        }

        return $violations;
    }

    /**
     * Extracts ConstraintInterface instances from the attributes of a reflectable target.
     *
     * @param ReflectionProperty|ReflectionMethod $target
     * @return list<ConstraintInterface>
     */
    private function extractConstraintsFrom(
        ReflectionProperty|ReflectionMethod $target,
    ): array {
        $constraints = [];

        foreach ($target->getAttributes(ConstraintInterface::class, ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
            $constraints[] = $attribute->newInstance();
        }

        return $constraints;
    }
}
