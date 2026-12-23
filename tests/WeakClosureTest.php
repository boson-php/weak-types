<?php

declare(strict_types=1);

namespace Boson\Component\WeakType\Tests;

use Boson\Component\WeakType\Tests\WeakClosureTest\ParentStub;
use Boson\Component\WeakType\Tests\WeakClosureTest\StaticStub;
use Boson\Component\WeakType\WeakClosure;
use Testo\Assert;
use Testo\Expect;
use Testo\Test;

#[Test]
final class WeakClosureTest
{
    public function testCreateReturnsSameInstance(): void
    {
        $closure = WeakClosure::create(static function () {
            return 123;
        });

        Assert::same(WeakClosure::create($closure), $closure);
    }

    public function testInstanceMethodWhileObjectAlive(): void
    {
        $object = new class {
            public function foo(): int
            {
                return 42;
            }
        };

        $closure = WeakClosure::create($object->foo(...));

        Assert::same($closure(), 42);
    }

    public function testInstanceMethodAfterGarbageCollectionThrows(): void
    {
        $closure = (function () {
            $object = new class {
                public function foo(): int
                {
                    return 42;
                }
            };

            return WeakClosure::create($object->foo(...));
        })();

        gc_collect_cycles();

        Expect::exception(\RuntimeException::class);
        $closure();
    }

    public function testProtectedMethodScopeIsPreserved(): void
    {
        $object = new class {
            protected function foo(): int
            {
                return 123;
            }

            public function get(): \Closure
            {
                return $this->foo(...);
            }
        };

        $closure = WeakClosure::create($object->get());

        Assert::same($closure(), 123);
    }

    public function testInheritedMethodAfterGarbageCollection(): void
    {
        $closure = (function () {
            $object = new class extends ParentStub {
                public function get(): \Closure
                {
                    return $this->value(...);
                }
            };

            return WeakClosure::create($object->get());
        })();

        gc_collect_cycles();

        Expect::exception(\RuntimeException::class);
        $closure();
    }

    public function testStaticMethodIsCallableAfterGc(): void
    {
        $closure = WeakClosure::create(StaticStub::value(...));

        gc_collect_cycles();

        Assert::same($closure(), 10);
    }

    public function testPureClosureIsNotWeakReferenced(): void
    {
        $closure = WeakClosure::create(fn () => 123);

        gc_collect_cycles();

        Assert::same($closure(), 123);
    }

    public function testRepeatedInvocationAfterGcAlwaysFails(): void
    {
        $closure = (function () {
            $object = new class {
                public function foo(): int { return 1; }
            };
            return WeakClosure::create($object->foo(...));
        })();

        gc_collect_cycles();

        try {
            $closure();
        } catch (\RuntimeException) {}

        Expect::exception(\RuntimeException::class);
        $closure();
    }

    public function testInvokeMethod(): void
    {
        $object = new class {
            public function __invoke(): int
            {
                return 7;
            }
        };

        $closure = WeakClosure::create($object(...));

        Assert::same($closure(), 7);
    }
}
