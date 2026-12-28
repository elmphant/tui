<?php

declare(strict_types=1);

namespace Elmphant\Tui\Tests\Widget\Tree;

use Elmphant\Tui\Core\Message;
use Elmphant\Tui\Layout\Rect;
use Elmphant\Tui\Rendering\Context\RenderContext;
use Elmphant\Tui\Rendering\Frame;
use Elmphant\Tui\Rendering\Theme;
use Elmphant\Tui\Testing\ScreenBuffer;
use Elmphant\Tui\Testing\UserInput;
use Elmphant\Tui\Widget\Tree\SimpleTreeNode;
use Elmphant\Tui\Widget\Tree\TreeNode;
use Elmphant\Tui\Widget\Tree\TreePath;
use Elmphant\Tui\Widget\Tree\TreeView;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class TreeViewPointerAndNarrowDrawingTest extends TestCase
{
    /**
     * @return iterable<string, array{Message}>
     */
    public static function messagesTheTreeLeavesAlone(): iterable
    {
        yield 'a paste' => [UserInput::paste('total')];
        yield 'a letter no action is bound to' => [UserInput::key('x')];
        yield 'a release over a row' => [UserInput::release(3, 1)];
        yield 'a drag over a row' => [UserInput::drag(3, 1)];
        yield 'a press beside the tree' => [UserInput::press(35, 1)];
        yield 'a press below the tree' => [UserInput::press(3, 8)];
    }

    #[Test]
    #[DataProvider('messagesTheTreeLeavesAlone')]
    public function aMessageThatIsNotForTheTreeLeavesItAsItIs(Message $message): void
    {
        $tree = self::folderAndFile();

        self::assertSame($tree, $tree->update($message, Rect::fromSize(30, 6))->model);
    }

    /**
     * @return iterable<string, array{Message}>
     */
    public static function messagesThatChooseNothing(): iterable
    {
        yield 'a paste' => [UserInput::paste('total')];
        yield 'a letter' => [UserInput::key('x')];
        yield 'a wheel notch over a leaf' => [UserInput::wheel(3, 1, 1)];
        yield 'a release over a leaf' => [UserInput::release(3, 1)];
        yield 'a press beside the leaf' => [UserInput::press(35, 1)];
    }

    #[Test]
    #[DataProvider('messagesThatChooseNothing')]
    public function onlyEnterOrAPressOnALeafChoosesIt(Message $message): void
    {
        self::assertNull(self::folderAndFile()->outcomeOf($message, Rect::fromSize(30, 6)));
    }

    #[Test]
    public function aKeyOnAnEmptyTreeLeavesItAsItIs(): void
    {
        $tree = TreeView::new([]);

        self::assertSame($tree, $tree->update(UserInput::key('down'), Rect::fromSize(30, 6))->model);
    }

    #[Test]
    public function keysPressedWhileTheTreeHasNoHeightLeaveItsScrollAlone(): void
    {
        $tree = TreeView::new(self::leaves(20));

        foreach (range(1, 3) as $ignored) {
            $tree = self::updated($tree, UserInput::key('down'), Rect::fromSize(20, 0));
        }

        self::assertSame(['item 3'], $tree->cursor()->keys);
        self::assertSame('▪ item 0', rtrim(self::drawn($tree, Rect::fromSize(20, 10), 20, 10)->lineAt(0)));
    }

    #[Test]
    public function aNegativeScrollPaddingCountsAsNone(): void
    {
        $area = Rect::fromSize(20, 5);
        $tree = TreeView::new(self::leaves(20))->withScrollPadding(-1);

        foreach (range(1, 5) as $ignored) {
            $tree = self::updated($tree, UserInput::key('down'), $area);
        }

        self::assertSame('▪ item 1', rtrim(self::drawn($tree, $area, 20, 5)->lineAt(0)));
    }

    #[Test]
    public function aScrollPaddingOfZeroLetsTheCursorReachTheLastRowInView(): void
    {
        $area = Rect::fromSize(20, 5);
        $tree = TreeView::new(self::leaves(20))->withScrollPadding(1)->withScrollPadding(0);

        foreach (range(1, 4) as $ignored) {
            $tree = self::updated($tree, UserInput::key('down'), $area);
        }

        self::assertSame('▪ item 0', rtrim(self::drawn($tree, $area, 20, 5)->lineAt(0)));
    }

    #[Test]
    public function theNodesThatStartedWaitingAreAnsweredAsAList(): void
    {
        $before = TreeView::new([
            new SimpleTreeNode('first', 'first', '', null),
            new SimpleTreeNode('second', 'second', '', null),
        ])->expand(TreePath::root()->child('first'));

        $pending = $before->expand(TreePath::root()->child('second'))->pendingSince($before);

        self::assertSame([['second']], array_map(static fn (TreePath $path): array => $path->keys, $pending));
    }

    #[Test]
    public function aCursorBelowAClosedBranchThatHasNotLoadedAnswersTheBranch(): void
    {
        $branch = TreePath::root()->child('lazy');
        $tree = TreeView::new([new SimpleTreeNode('lazy', 'lazy', '', null)])->withCursor($branch->child('child'));

        self::assertSame(['lazy'], $tree->cursor()->keys);
    }

    #[Test]
    public function theCursorCanSitOnARowBelowAWaitingBranch(): void
    {
        $tree = TreeView::new([
            new SimpleTreeNode('lazy', 'lazy', '', null),
            new SimpleTreeNode('total', 'total', '94.2'),
        ])->expand(TreePath::root()->child('lazy'));

        $moved = self::updated($tree, UserInput::key('down'), Rect::fromSize(30, 6));

        self::assertSame(['total'], $moved->cursor()->keys);
        self::assertSame('total', $moved->cursorNode()?->key());
    }

    #[Test]
    public function theRowsBelowAnOpenBranchWithoutChildrenAreStillDrawn(): void
    {
        $tree = TreeView::new([
            new SimpleTreeNode('empty', 'empty', '', [], true),
            new SimpleTreeNode('after', 'after'),
        ])->expand(TreePath::root()->child('empty'));

        $screen = self::drawn($tree, Rect::fromSize(20, 3), 20, 3);

        self::assertSame(2, $tree->measureHeight(20));
        self::assertSame('▾ empty', rtrim($screen->lineAt(0)));
        self::assertSame('▪ after', rtrim($screen->lineAt(1)));
    }

    #[Test]
    public function aNarrowTreeAwayFromTheOriginCutsItsGuidesAndMarkersAtItsRightEdge(): void
    {
        $root = TreePath::root()->child('r');
        $tree = TreeView::new([
            new SimpleTreeNode('r', 'r', '', [new SimpleTreeNode('c', 'c', '', [new SimpleTreeNode('g', 'g')])]),
        ])->expand($root)->expand($root->child('c'));

        $screen = self::drawn($tree, new Rect(2, 0, 3, 3), 12, 3);

        self::assertSame('  ▾ r       ', $screen->lineAt(0));
        self::assertSame('  └─▾       ', $screen->lineAt(1));
        self::assertSame('    └       ', $screen->lineAt(2));
    }

    #[Test]
    public function aLabelAwayFromTheOriginExpandsItsTabsFromTheEdgeOfTheTree(): void
    {
        $screen = self::drawn(TreeView::new([new SimpleTreeNode('tab', "a\tb")]), new Rect(3, 0, 30, 1), 40, 1);

        self::assertSame('▪ a     b', $screen->textAt(3, 0, 9));
    }

    #[Test]
    public function aDetailWiderThanTheRoomLeftIsCutAtTheRightEdge(): void
    {
        $screen = self::drawn(TreeView::new([new SimpleTreeNode('key', 'key', 'abcdefgh')]), Rect::fromSize(22, 1), 40, 1);

        self::assertSame('▪ key              abc', rtrim($screen->lineAt(0)));
    }

    #[Test]
    public function aTreeThatEndsWhereTheDetailColumnStartsGivesTheLabelTheWholeRow(): void
    {
        $tree = TreeView::new([new SimpleTreeNode('key', 'abcdefghijklmnopq', 'value')]);

        $screen = self::drawn($tree, Rect::fromSize(19, 1), 30, 1);

        self::assertSame('▪ abcdefghijklmnopq', rtrim($screen->lineAt(0)));
    }

    #[Test]
    public function aDetailThatStartsWithATabStillShowsItsText(): void
    {
        $tree = TreeView::new([new SimpleTreeNode('long', 'abcdefghijklmnopqrstuvwxyz012345', "\tx")]);

        $screen = self::drawn($tree, Rect::fromSize(40, 1), 40, 1);

        self::assertSame('▪ abcdefghijklmnopqrstuvwxyz0…  x', rtrim($screen->lineAt(0)));
    }

    #[Test]
    public function aRowWhoseMarkerEndsWhereTheDetailColumnStartsDrawsItsLabelAndNoDetail(): void
    {
        $screen = self::drawn(self::nineLevelsDeep(), Rect::fromSize(30, 12), 30, 12);

        self::assertSame(str_repeat(' ', 16) . '└─▸ deep', rtrim($screen->lineAt(9)));
    }

    #[Test]
    public function aRowWhoseMarkerEndsWhereTheDetailColumnStartsOpensWhereverItIsPressed(): void
    {
        $pressed = self::updated(self::nineLevelsDeep(), UserInput::press(25, 9), Rect::fromSize(30, 12));

        self::assertSame('deep', $pressed->cursorNode()?->key());
        self::assertTrue($pressed->isExpanded($pressed->cursor()));
    }

    #[Test]
    public function aBranchWithoutADetailOpensWhenPressedFarToTheRightOfItsLabel(): void
    {
        $pressed = self::updated(self::folderAndFile(), UserInput::press(25, 0), Rect::fromSize(40, 6));

        self::assertTrue($pressed->isExpanded(TreePath::root()->child('folder')));
    }

    #[Test]
    public function aPressOnTheLabelOfATreeFarFromTheOriginStillOpensTheBranch(): void
    {
        $tree = TreeView::new([
            new SimpleTreeNode('order', 'order', 'Order(2)', [new SimpleTreeNode('customer', 'customer', '"Ada"')]),
        ]);

        $pressed = self::updated($tree, UserInput::press(13, 0), new Rect(10, 0, 30, 6));

        self::assertTrue($pressed->isExpanded(TreePath::root()->child('order')));
    }

    private static function folderAndFile(): TreeView
    {
        return TreeView::new([
            new SimpleTreeNode('folder', 'folder', '', [new SimpleTreeNode('nested', 'nested')]),
            new SimpleTreeNode('file', 'file'),
        ]);
    }

    private static function nineLevelsDeep(): TreeView
    {
        $node = new SimpleTreeNode('deep', 'deep', 'value', [new SimpleTreeNode('leaf', 'leaf')]);
        foreach (range(1, 9) as $level) {
            $node = new SimpleTreeNode('level' . $level, 'level' . $level, '', [$node]);
        }

        $tree = TreeView::new([$node, new SimpleTreeNode('wide', 'wide', 'xxxxxxxxxx')]);
        $path = TreePath::root();
        foreach (range(9, 1) as $level) {
            $path = $path->child('level' . $level);
            $tree = $tree->expand($path);
        }

        return $tree;
    }

    /**
     * @return list<TreeNode>
     */
    private static function leaves(int $count): array
    {
        return array_map(static fn (int $number): SimpleTreeNode => new SimpleTreeNode('item ' . $number, 'item ' . $number), range(0, $count - 1));
    }

    private static function updated(TreeView $tree, Message $message, Rect $area): TreeView
    {
        $model = $tree->update($message, $area)->model;
        self::assertInstanceOf(TreeView::class, $model);

        return $model;
    }

    private static function drawn(TreeView $tree, Rect $area, int $frameWidth, int $frameHeight): ScreenBuffer
    {
        $frame = new Frame($frameWidth, $frameHeight);
        $tree->render($frame, $area, RenderContext::focused(Theme::dark()));

        return ScreenBuffer::fromFrame($frame);
    }
}
