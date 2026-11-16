<?php

declare(strict_types=1);

namespace G\Validator;

use Countable;
use IteratorAggregate;
use Traversable;

/**
 * An ordered, iterable collection of ViolationInterface objects.
 *
 * @extends IteratorAggregate<int, ViolationInterface>
 */
interface ViolationListInterface extends Countable, IteratorAggregate
{
    /**
     * Adds a violation to the list.
     */
    public function add(ViolationInterface $violation): void;

    /**
     * Merges all violations from another list into this one.
     */
    public function merge(self $other): void;

    /**
     * Returns true when the list contains at least one violation.
     */
    public function hasViolations(): bool;

    /**
     * Returns all violations as an array.
     *
     * @return list<ViolationInterface>
     */
    public function toArray(): array;

    /**
     * @return Traversable<int, ViolationInterface>
     */
    public function getIterator(): Traversable;
}
