<?php

declare(strict_types=1);

namespace G\Validator\Tests;

use G\Validator\Violation;
use G\Validator\ViolationList;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ViolationList::class)]
final class ViolationListTest extends TestCase
{
    public function testEmptyListHasNoViolations(): void
    {
        $list = new ViolationList();

        self::assertFalse($list->hasViolations());
        self::assertCount(0, $list);
        self::assertSame([], $list->toArray());
    }

    public function testAddViolation(): void
    {
        $list = new ViolationList();
        $violation = new Violation(message: 'Error', constraint: 'C');

        $list->add($violation);

        self::assertTrue($list->hasViolations());
        self::assertCount(1, $list);
        self::assertSame([$violation], $list->toArray());
    }

    public function testMergeAddsViolationsFromOtherList(): void
    {
        $a = new ViolationList();
        $a->add(new Violation(message: 'Error 1', constraint: 'C1'));

        $b = new ViolationList();
        $b->add(new Violation(message: 'Error 2', constraint: 'C2'));
        $b->add(new Violation(message: 'Error 3', constraint: 'C3'));

        $a->merge($b);

        self::assertCount(3, $a);
    }

    public function testMergeEmptyListIsNoop(): void
    {
        $list = new ViolationList();
        $list->add(new Violation(message: 'Error', constraint: 'C'));
        $list->merge(new ViolationList());

        self::assertCount(1, $list);
    }

    public function testIsIterable(): void
    {
        $list = new ViolationList();
        $v1 = new Violation(message: 'A', constraint: 'C');
        $v2 = new Violation(message: 'B', constraint: 'C');

        $list->add($v1);
        $list->add($v2);

        $collected = [];

        foreach ($list as $violation) {
            $collected[] = $violation;
        }

        self::assertSame([$v1, $v2], $collected);
    }
}
