<?php

declare(strict_types=1);

namespace G\Validator;

use G\Validator\Constraint\ConstraintInterface;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionMethod;
use ReflectionParameter;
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
     *  - Class properties (including those defined directly on the class)
     *  - Promoted constructor parameters (attributes live on the parameter, not the property)
     *  - Public parameterless methods (validates their return value)
     */
    private function validateObject(object $object): ViolationListInterface
    {
        $violations = new ViolationList();
        $reflection = new ReflectionClass($object);

        /** @var array<string, true> $validatedPaths Properties already validated */
        $validatedPaths = [];

        // --- Properties ---
        foreach ($reflection->getProperties() as $property) {
            $constraints = $this->extractConstraintsFrom($property);

            if ($constraints === []) {
                continue;
            }

            $validatedPaths[$property->getName()] = true;
            // A typed property that was never assigned cannot be read: it is validated as null.
            $value = $property->isInitialized($object) ? $property->getValue($object) : null;

            foreach ($constraints as $constraint) {
                $violations->merge($constraint->validate($value, $property->getName()));
            }
        }

        // --- Promoted constructor parameters ---
        // In PHP, attributes on promoted constructor params live on the PARAMETER,
        // not on the generated property. We handle them here to avoid missing them.
        $constructor = $reflection->getConstructor();

        if ($constructor !== null) {
            foreach ($constructor->getParameters() as $parameter) {
                if (!$parameter->isPromoted() || isset($validatedPaths[$parameter->getName()])) {
                    continue;
                }

                $constraints = $this->extractConstraintsFrom($parameter);

                if ($constraints === []) {
                    continue;
                }

                $property = $reflection->getProperty($parameter->getName());
                $value = $property->getValue($object);

                foreach ($constraints as $constraint) {
                    $violations->merge($constraint->validate($value, $parameter->getName()));
                }
            }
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
     * Extracts ConstraintInterface instances from the attributes of a reflectable target.
     *
     * @param ReflectionProperty|ReflectionParameter|ReflectionMethod $target
     * @return list<ConstraintInterface>
     */
    private function extractConstraintsFrom(
        ReflectionProperty|ReflectionParameter|ReflectionMethod $target,
    ): array {
        $constraints = [];

        foreach ($target->getAttributes(ConstraintInterface::class, ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
            $constraints[] = $attribute->newInstance();
        }

        return $constraints;
    }
}
