<?php

declare(strict_types=1);

namespace G\Validator;

use ArrayIterator;
use Traversable;

/**
 * An ordered, mutable collection of ViolationInterface objects.
 */
final class ViolationList implements ViolationListInterface
{
    /** @var list<ViolationInterface> */
    private array $violations = [];

    public function add(ViolationInterface $violation): void
    {
        $this->violations[] = $violation;
    }

    public function merge(ViolationListInterface $other): void
    {
        foreach ($other as $violation) {
            $this->violations[] = $violation;
        }
    }

    public function hasViolations(): bool
    {
        return $this->violations !== [];
    }

    public function count(): int
    {
        return count($this->violations);
    }

    /**
     * @return Traversable<int, ViolationInterface>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->violations);
    }

    /**
     * @return list<ViolationInterface>
     */
    public function toArray(): array
    {
        return $this->violations;
    }
}
