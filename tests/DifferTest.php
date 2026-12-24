<?php declare(strict_types=1);
/*
 * This file is part of sebastian/diff.
 *
 * (c) Sebastian Bergmann <sebastian@phpunit.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace SebastianBergmann\Diff;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use ReflectionObject;
use SebastianBergmann\Diff\Output\StrictUnifiedDiffOutputBuilder;

#[CoversClass(Differ::class)]
#[CoversClass(StrictUnifiedDiffOutputBuilder::class)]
#[UsesClass(MyersDiff::class)]
#[Small]
final class DifferTest extends TestCase
{
    private Differ $differ;

    /**
     * @return array<array-key, array{0: list<array{0: mixed, 1: int}>, 1: array<int|string, int|string>|string, 2: array<int|string, int|string>|string}>
     */
    public static function arrayProvider(): array
    {
        return [
            [
                [
                    ['a', Differ::REMOVED],
                    ['b', Differ::ADDED],
                ],
                'a',
                'b',
            ],
            [
                [
                    ['ba', Differ::REMOVED],
                    ['bc', Differ::ADDED],
                ],
                'ba',
                'bc',
            ],
            [
                [
                    ['ab', Differ::REMOVED],
                    ['cb', Differ::ADDED],
                ],
                'ab',
                'cb',
            ],
            [
                [
                    ['abc', Differ::REMOVED],
                    ['adc', Differ::ADDED],
                ],
                'abc',
                'adc',
            ],
            [
                [
                    ['ab', Differ::REMOVED],
                    ['abc', Differ::ADDED],
                ],
                'ab',
                'abc',
            ],
            [
                [
                    ['bc', Differ::REMOVED],
                    ['abc', Differ::ADDED],
                ],
                'bc',
                'abc',
            ],
            [
                [
                    ['abc', Differ::REMOVED],
                    ['abbc', Differ::ADDED],
                ],
                'abc',
                'abbc',
            ],
            [
                [
                    ['abcdde', Differ::REMOVED],
                    ['abcde', Differ::ADDED],
                ],
                'abcdde',
                'abcde',
            ],
            'same start' => [
                [
                    [17, Differ::OLD],
                    ['b', Differ::REMOVED],
                    ['d', Differ::ADDED],
                ],
                [30 => 17, 'a' => 'b'],
                [30 => 17, 'c' => 'd'],
            ],
            'same end' => [
                [
                    [1, Differ::REMOVED],
                    [2, Differ::ADDED],
                    ['b', Differ::OLD],
                ],
                [1 => 1, 'a' => 'b'],
                [1 => 2, 'a' => 'b'],
            ],
            'same start (2), same end (1)' => [
                [
                    [17, Differ::OLD],
                    [2, Differ::OLD],
                    [4, Differ::REMOVED],
                    ['a', Differ::ADDED],
                    [5, Differ::ADDED],
                    ['x', Differ::OLD],
                ],
                [30 => 17, 1 => 2, 2 => 4, 'z' => 'x'],
                [30 => 17, 1 => 2, 3 => 'a', 2 => 5, 'z' => 'x'],
            ],
            'same' => [
                [
                    ['x', Differ::OLD],
                ],
                ['z' => 'x'],
                ['z' => 'x'],
            ],
            'diff' => [
                [
                    ['y', Differ::REMOVED],
                    ['x', Differ::ADDED],
                ],
                ['x' => 'y'],
                ['z' => 'x'],
            ],
            'diff 2' => [
                [
                    ['y', Differ::REMOVED],
                    ['b', Differ::REMOVED],
                    ['x', Differ::ADDED],
                    ['d', Differ::ADDED],
                ],
                ['x' => 'y', 'a' => 'b'],
                ['z' => 'x', 'c' => 'd'],
            ],
            'common suffix retains its order across different keys' => [
                [
                    ['old', Differ::REMOVED],
                    ['new', Differ::ADDED],
                    ['first', Differ::OLD],
                    ['second', Differ::OLD],
                ],
                ['old', 'a' => 'first', 42 => 'second'],
                ['new', 7 => 'first', 'b' => 'second'],
            ],
            'common prefix and suffix supply both line endings' => [
                [
                    ["first\n", Differ::OLD],
                    ["old\r\n", Differ::REMOVED],
                    ["new\n", Differ::ADDED],
                    ["last\r\n", Differ::OLD],
                ],
                "first\nold\r\nlast\r\n",
                "first\nnew\nlast\r\n",
            ],
            'inserted line introduces a different line ending' => [
                [
                    ["#Warning: Strings contain different line endings!\n", Differ::DIFF_LINE_END_WARNING],
                    ["first\n", Differ::OLD],
                    ["added\r\n", Differ::ADDED],
                ],
                "first\n",
                "first\nadded\r\n",
            ],
            'different order of line endings in changed lines' => [
                [
                    ["a\n", Differ::REMOVED],
                    ["b\r\n", Differ::REMOVED],
                    ["c\r\n", Differ::ADDED],
                    ["d\n", Differ::ADDED],
                ],
                "a\nb\r\n",
                "c\r\nd\n",
            ],
            'test line diff detection' => [
                [
                    [
                        "#Warning: Strings contain different line endings!\n",
                        Differ::DIFF_LINE_END_WARNING,
                    ],
                    [
                        "<?php\r\n",
                        Differ::REMOVED,
                    ],
                    [
                        "<?php\n",
                        Differ::ADDED,
                    ],
                ],
                "<?php\r\n",
                "<?php\n",
            ],
            'test line diff detection in array input' => [
                [
                    [
                        "#Warning: Strings contain different line endings!\n",
                        Differ::DIFF_LINE_END_WARNING,
                    ],
                    [
                        "<?php\r\n",
                        Differ::REMOVED,
                    ],
                    [
                        "<?php\n",
                        Differ::ADDED,
                    ],
                ],
                ["<?php\r\n"],
                ["<?php\n"],
            ],
        ];
    }

    /**
     * @return array<
     *     array{
     *         0: string,
     *         1: string,
     *         2: string,
     *     }
     * >
     */
    public static function textProvider(): array
    {
        return [
            [
                "--- Original\n+++ New\n@@ @@\n-a\n\\ No newline at end of file\n+b\n\\ No newline at end of file\n",
                'a',
                'b',
            ],
            [
                "--- Original\n+++ New\n@@ @@\n-A\n+A1\n B\n\\ No newline at end of file\n",
                "A\nB",
                "A1\nB",
            ],
            [
                <<<'EOF'
--- Original
+++ New
@@ @@
 a
-b
+p
 c
 d
 e
@@ @@
 g
 h
 i
-j
+w
 k

EOF
                ,
                "a\nb\nc\nd\ne\nf\ng\nh\ni\nj\nk\n",
                "a\np\nc\nd\ne\nf\ng\nh\ni\nw\nk\n",
            ],
            [
                <<<'EOF'
--- Original
+++ New
@@ @@
-A
+B
 1
 2
 3

EOF
                ,
                "A\n1\n2\n3\n4\n5\n6\n1\n1\n1\n1\n1\n1\n1\n1\n1\n1\n1\n1\n1\n1\n1\n",
                "B\n1\n2\n3\n4\n5\n6\n1\n1\n1\n1\n1\n1\n1\n1\n1\n1\n1\n1\n1\n1\n1\n",
            ],
            [
                "--- Original\n+++ New\n@@ @@\n #Warning: Strings contain different line endings!\n-<?php\r\n+<?php\n A\n",
                "<?php\r\nA\n",
                "<?php\nA\n",
            ],
            [
                "--- Original\n+++ New\n@@ @@\n #Warning: Strings contain different line endings!\n-a\r\n+\n+c\r\n\\ No newline at end of file\n",
                "a\r\n",
                "\nc\r",
            ],
        ];
    }

    /**
     * @return array<
     *     array{
     *         0: array<string>,
     *         1: string,
     *     }
     * >
     */
    public static function provideSplitStringByLinesCases(): array
    {
        return [
            [
                [],
                '',
            ],
            [
                ['a'],
                'a',
            ],
            [
                ["a\n"],
                "a\n",
            ],
            [
                ["a\r"],
                "a\r",
            ],
            [
                ["a\r\n"],
                "a\r\n",
            ],
            [
                ["\n"],
                "\n",
            ],
            [
                ["\r"],
                "\r",
            ],
            [
                ["\r\n"],
                "\r\n",
            ],
            [
                [
                    "A\n",
                    "B\n",
                    "\n",
                    "C\n",
                ],
                "A\nB\n\nC\n",
            ],
            [
                [
                    "A\r\n",
                    "B\n",
                    "\n",
                    "C\r",
                ],
                "A\r\nB\n\nC\r",
            ],
            [
                [
                    "\n",
                    "A\r\n",
                    "B\n",
                    "\n",
                    'C',
                ],
                "\nA\r\nB\n\nC",
            ],
        ];
    }

    protected function setUp(): void
    {
        $this->differ = new Differ(
            new StrictUnifiedDiffOutputBuilder([
                'fromFile'               => 'Original',
                'toFile'                 => 'New',
                'addLineNumbers'         => false,
                'emitDiffLineEndWarning' => true,
            ]),
        );
    }

    /**
     * @param list<array{0: mixed, 1: int}>        $expected
     * @param array<int|string, int|string>|string $from
     * @param array<int|string, int|string>|string $to
     */
    #[DataProvider('arrayProvider')]
    public function testArrayRepresentationOfDiffCanBeRendered(array $expected, array|string $from, array|string $to): void
    {
        $this->assertSame($expected, $this->differ->diffToArray($from, $to));
    }

    #[DataProvider('textProvider')]
    public function testTextRepresentationOfDiffCanBeRendered(string $expected, string $from, string $to): void
    {
        $this->assertSame($expected, $this->differ->diff($from, $to));
    }

    public function testArrayDiffs(): void
    {
        $this->assertSame(
            '--- Original
+++ New
@@ @@
-one
\ No newline at end of file
+two
\ No newline at end of file
',
            $this->differ->diff(['one'], ['two']),
        );
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('provideSplitStringByLinesCases')]
    public function testSplitStringByLines(array $expected, string $input): void
    {
        $reflection = new ReflectionObject($this->differ);
        $method     = $reflection->getMethod('splitStringByLines');

        $this->assertSame($expected, $method->invoke($this->differ, $input));
    }
}
