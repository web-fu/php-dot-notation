<?php

declare(strict_types=1);

/**
 * This file is part of web-fu/php-dot-notation
 *
 * @copyright Web-Fu <info@web-fu.it>
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace WebFu\DotNotation\Tests;

use PHPUnit\Framework\TestCase;
use stdClass;
use WebFu\DotNotation\Dot;
use WebFu\DotNotation\Exception\InvalidPathException;
use WebFu\DotNotation\Exception\PathNotFoundException;
use WebFu\DotNotation\Exception\PathNotInitialisedException;
use WebFu\DotNotation\Exception\PathUnionNotDefinedException;
use WebFu\DotNotation\Exception\UnsupportedOperationException;
use WebFu\DotNotation\Tests\TestData\ChildClass;
use WebFu\DotNotation\Tests\TestData\ClassWithComplexProperties;
use WebFu\DotNotation\Tests\TestData\OtherSimpleClass;
use WebFu\DotNotation\Tests\TestData\SimpleClass;
use WebFu\Reflection\ReflectionClass;
use WebFu\Reflection\ReflectionProperty;

/**
 * @coversDefaultClass \WebFu\DotNotation\Dot
 *
 * @group integration
 */
class DotTest extends TestCase
{
    /**
     * @covers ::get
     *
     * @dataProvider getDataProvider
     *
     * @param object|array<array-key, mixed> $element
     */
    public function testGet(array|object $element, string $path, mixed $expected): void
    {
        $dot = new Dot($element);

        $this->assertEquals($expected, $dot->get($path));
    }

    /**
     * @return iterable<array{element: object|array<array-key, mixed>, path: string, expected: mixed}>
     */
    public function getDataProvider(): iterable
    {
        yield 'class.scalar' => [
            'element' => new class {
                public string $scalar = 'scalar';
            },
            'path'     => 'scalar',
            'expected' => 'scalar',
        ];
        yield 'class.array' => [
            'element' => new class {
                /**
                 * @var int[]
                 */
                public array $list = [0, 1, 2];
            },
            'path'     => 'list',
            'expected' => [0, 1, 2],
        ];
        yield 'class.class' => [
            'element' => new class {
                public object $object;

                public function __construct()
                {
                    $this->object       = new stdClass();
                    $this->object->test = 'test';
                }
            },
            'path'     => 'object',
            'expected' => (object) ['test' => 'test'],
        ];
        yield 'class.method' => [
            'element' => new class {
                public function method(): int
                {
                    return 1;
                }
            },
            'path'     => 'method()',
            'expected' => 1,
        ];
        yield 'class.array.property' => [
            'element' => new class {
                /**
                 * @var object[]
                 */
                public array $objectList;

                public function __construct()
                {
                    $this->objectList = [
                        new class {
                            public string $string = 'test';
                        },
                    ];
                }
            },
            'path'     => 'objectList.0.string',
            'expected' => 'test',
        ];
        yield 'array.scalar' => [
            'element'  => ['scalar' => 'scalar'],
            'path'     => 'scalar',
            'expected' => 'scalar',
        ];
        yield 'array.array' => [
            'element'  => ['list' => [0, 1, 2]],
            'path'     => 'list',
            'expected' => [0, 1, 2],
        ];
        yield 'array.class' => [
            'element'  => ['object' => (object) ['test' => 'test']],
            'path'     => 'object',
            'expected' => (object) ['test' => 'test'],
        ];
        yield 'array.class.property' => [
            'element' => [
                'objectList' => [
                    new class {
                        public string $string = 'test';
                    },
                ]],
            'path'     => 'objectList.0.string',
            'expected' => 'test',
        ];
    }

    /**
     * @covers ::get
     */
    public function testGetWithCustomSeparator(): void
    {
        $element = ['foo' => ['bar' => 1], 'baz' => ['qux' => ['lol' => 2]]];
        $dot     = new Dot($element, '|');

        $this->assertEquals(1, $dot->get('foo|bar'));
        $this->assertEquals(2, $dot->get('baz|qux|lol'));
    }

    /**
     * @covers ::get
     *
     * @dataProvider invalidPathProvider
     */
    public function testGetPathNotFound(string $path): void
    {
        $element = new ChildClass();
        $dot     = new Dot($element);

        $this->expectException(PathNotFoundException::class);
        $this->expectExceptionMessage('Path `'.$path.'` not found');

        $dot->get($path);
    }

    /**
     * @return iterable<array{path: string}>
     */
    public function invalidPathProvider(): iterable
    {
        yield 'not_exits' => [
            'path' => 'notExists',
        ];
        yield 'private' => [
            'path' => 'private',
        ];
    }

    /**
     * @covers ::set
     *
     * @dataProvider setDataProvider
     *
     * @param object|array<array-key, mixed> $element
     */
    public function testSet(array|object $element, string $path, mixed $expected): void
    {
        $dot    = new Dot($element);
        $actual = $dot->set($path, $expected);
        $this->assertEquals($expected, $actual->get($path));
    }

    /**
     * @return iterable<array{element: object|array<array-key, mixed>, path: string, expected: mixed}>
     */
    public function setDataProvider(): iterable
    {
        yield 'class.scalar' => [
            'element' => new class {
                public string $scalar = 'scalar';
            },
            'path'     => 'scalar',
            'expected' => 'new',
        ];
        yield 'class.array' => [
            'element' => new class {
                /**
                 * @var int[]
                 */
                public array $list = [0, 1, 2];
            },
            'path'     => 'list',
            'expected' => [3, 4, 5],
        ];
        yield 'class.class' => [
            'element' => new class {
                public object $object;

                public function __construct()
                {
                    $this->object       = new stdClass();
                    $this->object->test = 'test';
                }
            },
            'path'     => 'object',
            'expected' => (object) ['new' => 'new'],
        ];
        yield 'array.scalar' => [
            'element'  => ['scalar' => 'scalar'],
            'path'     => 'scalar',
            'expected' => 'new',
        ];
        yield 'array.array' => [
            'element'  => ['list' => [0, 1, 2]],
            'path'     => 'list',
            'expected' => [3, 4, 5],
        ];
        yield 'array.class' => [
            'element'  => ['object' => (object) ['test' => 'test']],
            'path'     => 'object',
            'expected' => (object) ['new' => 'new'],
        ];
    }

    public function testSetWithCustomSeparator(): void
    {
        $element = ['foo' => ['bar' => 1], 'baz' => ['qux' => ['lol' => 2]]];

        $dot = new Dot($element, '|');
        $dot->set('foo|bar', 3);
        $this->assertEquals(3, $dot->get('foo|bar'));

        $dot->set('baz|qux|lol', 4);
        $this->assertEquals(4, $dot->get('baz|qux|lol'));
    }

    /**
     * @covers ::set
     */
    public function testSetExtraCases(): void
    {
        // class -> array -> class -> scalar
        $element = new class {
            /**
             * @var object[]
             */
            public array $objectList;

            public function __construct()
            {
                $this->objectList = [
                    new class {
                        public string $string = 'test';
                    },
                ];
            }
        };

        $subject = $element;
        $dot     = new Dot($subject);
        $dot->set('objectList.0.string', 'test2');

        assert(isset($element->objectList[0]->string));

        $this->assertEquals('test2', $element->objectList[0]->string);

        // class -> class -> scalar
        $complex = new ClassWithComplexProperties();

        $dot = new Dot($complex);
        $dot->set('simple', new SimpleClass());
        $dot->set('simple.public', 'new');

        $this->assertInstanceOf(SimpleClass::class, $complex->simple);
        $this->assertEquals('new', $complex->simple->public);
    }

    /**
     * @covers ::set
     */
    public function testSetFailsIfPathIsNotInitialised(): void
    {
        $element = new ClassWithComplexProperties();

        $this->expectException(PathNotInitialisedException::class);
        $this->expectExceptionMessage('Path `simple` is not initialised');

        $dot = new Dot($element);
        $dot->set('simple.public', 'new');
    }

    public function testSetFailsIfPathIsAMethod(): void
    {
        $element = new ClassWithComplexProperties();

        $this->expectException(UnsupportedOperationException::class);
        $this->expectExceptionMessage('Cannot set a class method');

        $dot = new Dot($element);
        $dot->set('simple.method()', 'new');
    }

    /**
     * @covers ::has
     *
     * @dataProvider hasDataProvider
     *
     * @param object|array<array-key, mixed> $element
     */
    public function testHas(array|object $element, string $path, bool $expected): void
    {
        $dot    = new Dot($element);
        $actual = $dot->has($path);
        $this->assertEquals($expected, $actual);
    }

    /**
     * @return iterable<array{element: object|array<array-key, mixed>, path: string, expected: bool}>
     */
    public function hasDataProvider(): iterable
    {
        yield 'class.scalar.exists' => [
            'element' => new class {
                public string $scalar = 'scalar';
            },
            'path'     => 'scalar',
            'expected' => true,
        ];
        yield 'class.scalar.not-exists' => [
            'element' => new class {
                public string $scalar = 'scalar';
            },
            'path'     => 'notExists',
            'expected' => false,
        ];
        yield 'class.array.exists' => [
            'element' => new class {
                /**
                 * @var int[]
                 */
                public array $list = [0, 1, 2];
            },
            'path'     => 'list',
            'expected' => true,
        ];
        yield 'class.array.not-exists' => [
            'element' => new class {
                /**
                 * @var int[]
                 */
                public array $list = [0, 1, 2];
            },
            'path'     => 'notExists',
            'expected' => false,
        ];
        yield 'class.class.exists' => [
            'element' => new class {
                public object $object;

                public function __construct()
                {
                    $this->object       = new stdClass();
                    $this->object->test = 'test';
                }
            },
            'path'     => 'object',
            'expected' => true,
        ];
        yield 'class.class.not-exists' => [
            'element' => new class {
                public object $object;

                public function __construct()
                {
                    $this->object       = new stdClass();
                    $this->object->test = 'test';
                }
            },
            'path'     => 'notExists',
            'expected' => false,
        ];
        yield 'class.method.exists' => [
            'element' => new class {
                public function method(): void
                {
                }
            },
            'path'     => 'method()',
            'expected' => true,
        ];
        yield 'class.method.not-exists' => [
            'element' => new class {
                public function method(): void
                {
                }
            },
            'path'     => 'notExists()',
            'expected' => false,
        ];
        yield 'class.array.property.exists' => [
            'element' => new class {
                /**
                 * @var object[]
                 */
                public array $objectList;

                public function __construct()
                {
                    $this->objectList = [
                        new class {
                            public string $string = 'test';
                        },
                    ];
                }
            },
            'path'     => 'objectList.0.string',
            'expected' => true,
        ];
        yield 'class.array.property.not-exists' => [
            'element' => new class {
                /**
                 * @var object[]
                 */
                public array $objectList;

                public function __construct()
                {
                    $this->objectList = [
                        new class {
                            public string $string = 'test';
                        },
                    ];
                }
            },
            'path'     => 'objectList.0.notExists',
            'expected' => false,
        ];
        yield 'array.scalar.exists' => [
            'element'  => ['scalar' => 'scalar'],
            'path'     => 'scalar',
            'expected' => true,
        ];
        yield 'array.scalar.not-exists' => [
            'element'  => ['scalar' => 'scalar'],
            'path'     => 'notExists',
            'expected' => false,
        ];
        yield 'array.array.exists' => [
            'element'  => ['list' => [0, 1, 2]],
            'path'     => 'list',
            'expected' => true,
        ];
        yield 'array.array.not-exists' => [
            'element'  => ['list' => [0, 1, 2]],
            'path'     => 'notExists',
            'expected' => false,
        ];
        yield 'array.class.exists' => [
            'element'  => ['object' => (object) ['test' => 'test']],
            'path'     => 'object',
            'expected' => true,
        ];
        yield 'array.class.not-exists' => [
            'element'  => ['object' => (object) ['test' => 'test']],
            'path'     => 'notExists',
            'expected' => false,
        ];
        yield 'array.class.property.exists' => [
            'element' => [
                'objectList' => [
                    new class {
                        public string $string = 'test';
                    },
                ]],
            'path'     => 'objectList.0.string',
            'expected' => true,
        ];
        yield 'array.class.property.not-exists' => [
            'element' => [
                'objectList' => [
                    new class {
                        public string $string = 'test';
                    },
                ]],
            'path'     => 'objectList.0.notExists',
            'expected' => false,
        ];
    }

    public function testHasWithCustomSeparator(): void
    {
        $element = ['foo' => ['bar' => 1], 'baz' => ['qux' => ['lol' => 2]]];
        $dot     = new Dot($element, '|');

        $this->assertTrue($dot->has('foo|bar'));
        $this->assertTrue($dot->has('baz|qux|lol'));
        $this->assertFalse($dot->has('foo|notExists'));
    }

    /**
     * @covers ::has
     */
    public function testHasNot(): void
    {
        $element = new class {
            public string $scalar = 'scalar';
        };

        $dot = new Dot($element);

        $this->assertFalse($dot->has('scalar.invalid'));
    }

    /**
     * @covers ::isInitialised
     *
     * @dataProvider initializedCaseProvider
     *
     * @param object|array<array-key, mixed> $element
     */
    public function testIsInitialised(object|array $element, string $path, bool $expected): void
    {
        $dot = new Dot($element);
        $this->assertEquals($expected, $dot->isInitialised($path));
    }

    /**
     * @return iterable<array{element: object|array<array-key, mixed>, path: string, expected: bool}>
     */
    public function initializedCaseProvider(): iterable
    {
        yield 'class.scalar' => [
            'element' => new class {
                public string $scalar = 'scalar';
            },
            'path'     => 'scalar',
            'expected' => true,
        ];
        yield 'class.array' => [
            'element' => new class {
                /**
                 * @var int[]
                 */
                public array $list = [0, 1, 2];
            },
            'path'     => 'list',
            'expected' => true,
        ];
        yield 'class.class' => [
            'element' => new class {
                public object $object;

                public function __construct()
                {
                    $this->object       = new stdClass();
                    $this->object->test = 'test';
                }
            },
            'path'     => 'object',
            'expected' => true,
        ];
        yield 'class.method' => [
            'element' => new class {
                public function method(): void
                {
                }
            },
            'path'     => 'method()',
            'expected' => true,
        ];
        yield 'class.array.property' => [
            'element' => new class {
                /**
                 * @var object[]
                 */
                public array $objectList;

                public function __construct()
                {
                    $this->objectList = [
                        new class {
                            public string $string = 'test';
                        },
                    ];
                }
            },
            'path'     => 'objectList.0.string',
            'expected' => true,
        ];
        yield 'array.scalar' => [
            'element'  => ['scalar' => 'scalar'],
            'path'     => 'scalar',
            'expected' => true,
        ];
        yield 'array.array' => [
            'element'  => ['list' => [0, 1, 2]],
            'path'     => 'list',
            'expected' => true,
        ];
        yield 'array.class' => [
            'element'  => ['object' => (object) ['test' => 'test']],
            'path'     => 'object',
            'expected' => true,
        ];
    }

    /**
     * @covers ::isInitialised
     */
    public function testIsInitializedFalse(): void
    {
        $element = new ClassWithComplexProperties();
        $dot     = new Dot($element);

        $this->assertFalse($dot->isInitialised('simple'));
    }

    /**
     * @param object|array<array-key, mixed> $element
     *
     * @dataProvider elementWithoutPathProvider
     */
    public function testIsInitializedFailsIfPathNotFound(array|object $element): void
    {
        $dot = new Dot($element);

        $this->expectException(PathNotFoundException::class);
        $this->expectExceptionMessage('Path `foo.bar` not found');

        $dot->isInitialised('foo.bar');
    }

    /**
     * @return iterable<array{element: object|array<array-key, mixed>}>
     */
    public function elementWithoutPathProvider(): iterable
    {
        yield 'array' => [
            'element' => ['foo' => 1],
        ];
        yield 'object' => [
            'element' => (object) ['foo' => 1],
        ];
    }

    /**
     * @covers ::create
     *
     * @param object|array<array-key, mixed> $element
     *
     * @dataProvider elementAndPathProvider
     */
    public function testCreate(array|object $element, string $path): void
    {
        $dot = new Dot($element);
        $dot->create($path, 'string');

        $this->assertEquals('string', $dot->get($path));
    }

    /**
     * @return iterable<array{element: object|array<array-key, mixed>, path: string}>
     */
    public function elementAndPathProvider(): iterable
    {
        yield 'array' => [
            'element' => [],
            'path'    => 'foo',
        ];
        yield 'object' => [
            'element' => new stdClass(),
            'path'    => 'foo',
        ];
        yield 'array.array' => [
            'element' => [],
            'path'    => 'foo.bar',
        ];
        yield 'object.object' => [
            'element' => new stdClass(),
            'path'    => 'foo.bar',
        ];
        yield 'recursive' => [
            'element' => new ClassWithComplexProperties(),
            'path'    => 'simple.public',
        ];
        yield 'recursive-union' => [
            'element' => (new ClassWithComplexProperties())->setUnion(new SimpleClass()),
            'path'    => 'union.public',
        ];
    }

    public function testCreateFailsIfUndefinedUnion(): void
    {
        $element = new ClassWithComplexProperties();
        $dot     = new Dot($element);

        $this->expectException(PathUnionNotDefinedException::class);
        $this->expectExceptionMessage('Cannot create path `union.public` because union is not defined');

        $dot->create('union.public', 'string');
    }

    /**
     * @covers ::unset
     */
    public function testUnset(): void
    {
        $subject = ['foo' => 1];
        $dot     = new Dot($subject);
        $dot->unset('foo');

        $this->assertArrayNotHasKey('foo', $subject);

        $subject = new class {
            /**
             * @var string[]
             */
            public array $array = [
                'foo' => 'bar',
            ];
        };

        $dot = new Dot($subject);
        $dot->unset('array.foo');

        $this->assertArrayNotHasKey('foo', $subject->array);
    }

    /**
     * @covers ::unset
     */
    public function testUnsetDoesNotChangeIfNothingToUnset(): void
    {
        $element = ['foo' => 1];
        $dot     = new Dot($element);
        $dot->unset('bar');

        $this->assertEquals(['foo' => 1], $element);
    }

    /**
     * @covers ::unset
     */
    public function testUnsetDoesNotChangeIfNotInitialized(): void
    {
        $element = new SimpleClass();
        $subject = $element;
        $dot     = new Dot($subject);
        $dot->unset('public');

        $reflection         = new ReflectionClass($element);
        $reflectionProperty = $reflection->getProperty('public');

        $this->assertInstanceof(ReflectionProperty::class, $reflectionProperty);
        $this->assertFalse($reflectionProperty->isInitialized($element));
    }

    /**
     * @covers ::dot
     */
    public function testDot(): void
    {
        $element = ['foo' => ['bar' => 1]];
        $dot     = new Dot($element);
        $barDot  = $dot->dot('foo');

        $this->assertEquals(1, $barDot->get('bar'));
    }

    public function testDotWithCustomSeparator(): void
    {
        $element = ['foo' => ['bar' => ['baz' => 1]]];
        $dot     = new Dot($element, '|');
        $barDot  = $dot->dot('foo');

        $this->assertEquals(1, $barDot->get('bar|baz'));
    }

    /**
     * @covers ::dot
     */
    public function testDotFailIfPathIsNotAnArrayOrObject(): void
    {
        $element = ['foo' => 1];
        $dot     = new Dot($element);

        $this->expectException(InvalidPathException::class);
        $this->expectExceptionMessage('Path `foo` must be an array or an object');

        $dot->dot('foo');
    }

    public function testGetPaths(): void
    {
        $element = [
            'foo' => [
                'bar' => 1,
                'baz' => 2,
                'lol' => [
                    'nan' => 3,
                ],
            ],
            'qux'      => 4,
            'nullable' => null,
        ];
        $dot = new Dot($element);

        $paths = $dot->getPaths();

        $this->assertContains('foo.bar', $paths);
        $this->assertContains('foo.baz', $paths);
        $this->assertContains('qux', $paths);
        $this->assertContains('nullable', $paths);

        $pipe = new Dot($element, '|');

        $pathsPipe = $pipe->getPaths();

        $this->assertContains('foo|bar', $pathsPipe);
        $this->assertContains('foo|baz', $pathsPipe);
        $this->assertContains('foo|lol|nan', $pathsPipe);
    }

    public function testGetPathsWithNotInitializedPath(): void
    {
        $element = new ClassWithComplexProperties();
        $dot     = new Dot($element);

        $paths = $dot->getPaths();

        $this->assertContains('simple', $paths);
        $this->assertContains('union', $paths);
        $this->assertContains('array', $paths);
    }

    public function testAll(): void
    {
        $complex                 = new ClassWithComplexProperties();
        $complex->simple         = new SimpleClass();
        $complex->simple->public = 'public value';
        $complex->union          = new OtherSimpleClass();
        $complex->union->number  = 1;
        $complex->array          = ['value1', 'value2'];
        $complex->nullableInt    = null;

        $element = [
            'foo' => [
                'bar' => 1,
                'baz' => 2,
                'lol' => [
                    'nan'      => 3,
                    'nullable' => null,
                ],
            ],
            'qux'     => 4,
            'complex' => $complex,
        ];
        $dot = new Dot($element);

        $all = $dot->all();

        $expected = [
            'foo.bar'               => 1,
            'foo.baz'               => 2,
            'foo.lol.nan'           => 3,
            'foo.lol.nullable'      => null,
            'qux'                   => 4,
            'complex.simple.public' => 'public value',
            'complex.union.number'  => 1,
            'complex.array.0'       => 'value1',
            'complex.array.1'       => 'value2',
            'complex.nullableInt'   => null,
        ];

        $this->assertEquals($expected, $all);
    }
}
