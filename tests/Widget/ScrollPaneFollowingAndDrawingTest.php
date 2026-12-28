<?php

declare(strict_types=1);

namespace Elmphant\Tui\Tests\Widget;

use ArrayObject;
use Elmphant\Tui\Core\ComponentId;
use Elmphant\Tui\Core\FocusState;
use Elmphant\Tui\Core\Message;
use Elmphant\Tui\Core\UpdateResult;
use Elmphant\Tui\Layout\Constraint;
use Elmphant\Tui\Layout\Rect;
use Elmphant\Tui\Layout\Sizing;
use Elmphant\Tui\Rendering\Context\RenderContext;
use Elmphant\Tui\Rendering\Context\RenderPass;
use Elmphant\Tui\Rendering\Frame;
use Elmphant\Tui\Rendering\Theme;
use Elmphant\Tui\Testing\ScreenBuffer;
use Elmphant\Tui\Testing\UserInput;
use Elmphant\Tui\Widget\CursorAware;
use Elmphant\Tui\Widget\Focus\Navigates;
use Elmphant\Tui\Widget\Focus\Navigation;
use Elmphant\Tui\Widget\Focusable;
use Elmphant\Tui\Widget\Layout\Layout;
use Elmphant\Tui\Widget\Prose\Text;
use Elmphant\Tui\Widget\Structure\FocusGutter;
use Elmphant\Tui\Widget\Structure\ScrollPane;
use Elmphant\Tui\Widget\Widget;
use Elmphant\Tui\Widget\WidgetContainer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ScrollPaneFollowingAndDrawingTest extends TestCase
{
    #[Test]
    #[DataProvider('panesWithOneCursor')]
    public function theOnlyCursorInThePaneIsKeptInViewWithNobodyTellingIt(Widget ...$children): void
    {
        self::assertSame('row5', self::texts(ScrollPane::of(...$children), 4)[3]);
    }

    /**
     * @return iterable<string, list<Widget>>
     */
    public static function panesWithOneCursor(): iterable
    {
        yield 'a field below a line of text' => [
            Text::new('intro'),
            self::field(8, 5),
        ];
        yield 'a field in a column under its label' => [
            Text::new('intro'),
            Layout::column(Text::new('label'), self::field(8, 5)),
        ];
        yield 'a field two columns deep' => [
            Layout::column(Text::new('outer'), Layout::column(Text::new('inner'), self::field(8, 5))),
        ];
    }

    #[Test]
    #[DataProvider('childrenThatAreNotTheOnlyCursor')]
    public function aPaneStaysAtTheTopWhereNoSingleCursorSaysWhereTheReaderIs(Widget ...$below): void
    {
        $pane = ScrollPane::of(...self::lines(6), ...$below);

        self::assertSame(['line0', 'line1', 'line2'], self::texts($pane, 3));
    }

    /**
     * @return iterable<string, list<Widget>>
     */
    public static function childrenThatAreNotTheOnlyCursor(): iterable
    {
        yield 'two fields' => [self::field(2, 1), self::field(2, 1)];
        yield 'a focusable without a cursor' => [self::focusable('plain')];
        yield 'a column of two fields' => [Layout::column(self::field(2, 1), self::field(2, 1))];
        yield 'a column of a label and a focusable without a cursor' => [Layout::column(Text::new('label'), self::focusable('plain'))];
        yield 'a field in a pane that scrolls itself' => [ScrollPane::of(self::field(2, 1))];
    }

    #[Test]
    public function aToldChildHoldingTwoCursorsIsFollowedAtItsTop(): void
    {
        $pane = ScrollPane::of(...self::lines(3), ...[Layout::column(self::field(4, 3), self::field(4, 3))])
            ->withKeyboardAt(3);

        self::assertSame(['row0', 'row1'], self::texts($pane, 2));
    }

    #[Test]
    public function aCursorPastTheRowsOfItsChildIsFollowedAtTheLastRow(): void
    {
        $pane = ScrollPane::of(self::field(8, 20))->withFollowChild(0);

        self::assertSame(['row4', 'row5', 'row6', 'row7'], self::texts($pane, 4));
    }

    #[Test]
    public function aFollowedChildBeforeTheFirstShowsTheTop(): void
    {
        $pane = ScrollPane::of(...self::lines(5))->withFollowChild(-1);

        self::assertSame(['line0', 'line1'], self::texts($pane, 2));
    }

    #[Test]
    #[DataProvider('spansThatFit')]
    public function aFollowedSpanReachedFromBelowShowsItsFirstChild(int $first, int $viewportHeight, string $expectedTopRow): void
    {
        $pane = ScrollPane::of(...self::lines(6))->withScrollOffset(5)->withFollowChild($first, 2);

        self::assertSame($expectedTopRow, self::texts($pane, $viewportHeight)[0]);
    }

    /**
     * @return iterable<string, array{int, int, string}>
     */
    public static function spansThatFit(): iterable
    {
        yield 'the span fills the viewport' => [2, 2, 'line2'];
        yield 'the viewport has a row to spare' => [1, 3, 'line1'];
    }

    #[Test]
    public function aPaneWithNoRowsToDrawInReportsNoScroll(): void
    {
        $pane = ScrollPane::of(...self::lines(6))->withFollowChild(4);

        self::assertSame(0, $pane->scrollOffset(new Rect(0, 0, 20, 0)));
    }

    #[Test]
    public function contentThatFitsKeepsFollowingTheKeyboardThroughAWheel(): void
    {
        $pane = ScrollPane::of(Text::new('one'), Text::new('two'), self::field(1, 0))->withKeyboardAt(2);

        self::assertSame($pane, $pane->update(UserInput::wheel(0, 0, 1), Rect::fromSize(20, 5))->model);
    }

    #[Test]
    public function aPaneToldToFollowTheEndShowsItsLastRow(): void
    {
        $pane = ScrollPane::of(...self::lines(6))->withFollowingTheEnd();

        self::assertTrue($pane->isFollowingTheEnd());
        self::assertSame(['line4', 'line5', ''], self::texts($pane, 3));
    }

    #[Test]
    public function aFieldAmongTheRowsDoesNotTakeAPaneOffTheEndItFollows(): void
    {
        $pane = ScrollPane::of(self::field(1, 0), ...self::lines(6))->withFollowingTheEnd();

        self::assertTrue($pane->isFollowingTheEnd());
        self::assertSame(['line4', 'line5', ''], self::texts($pane, 3));
    }

    #[Test]
    public function endTakesAPaneFollowingTheEndOffTheKeyboardChildAndBackToTheEnd(): void
    {
        $pane = ScrollPane::of(self::field(1, 0), ...self::lines(6))->withFollowingTheEnd()->withKeyboardAt(0);

        $atTheEnd = $pane->update(UserInput::key('end'), Rect::fromSize(20, 3))->model;

        self::assertInstanceOf(ScrollPane::class, $atTheEnd);
        self::assertFalse($pane->isFollowingTheEnd());
        self::assertTrue($atTheEnd->isFollowingTheEnd());
        self::assertSame(['line4', 'line5', ''], self::texts($atTheEnd, 3));
    }

    #[Test]
    public function onlyTheChildrenInTheViewportAreAskedToDraw(): void
    {
        /** @var ArrayObject<int, string> $drawn */
        $drawn = new ArrayObject();
        $pane = ScrollPane::of(
            self::recording('a', $drawn),
            self::recording('b', $drawn),
            self::recording('c', $drawn),
            self::recording('d', $drawn),
        )->withScrollOffset(1);

        $pane->render(new Frame(20, 2), Rect::fromSize(20, 2), RenderContext::unfocused(Theme::dark()));

        self::assertSame(['b', 'c'], $drawn->getArrayCopy());
    }

    #[Test]
    public function aPaneHoldingTheKeyboardWithNoStopBelowItLightsItsFirstFocusable(): void
    {
        $pane = ScrollPane::of(Text::new('plain'), self::focusable('a'), self::focusable('b'));

        self::assertSame(['plain', 'a*', 'b'], self::texts($pane, 3, self::keyboardOnThePane(...)));
    }

    #[Test]
    public function aRowTheHostHoldsIsLitInPlaceOfTheFirstFocusable(): void
    {
        $pane = ScrollPane::of(self::focusable('a'), FocusGutter::beside(self::focusable('b'), true));

        self::assertSame(['a', FocusGutter::BAR . ' b*'], self::texts($pane, 2, self::keyboardOnThePane(...)));
    }

    #[Test]
    #[DataProvider('waysAChildIsReached')]
    public function aPaneIsAStopOnlyWhileNoChildCanTakeTheKeyboard(Navigation $child, Navigation $expected): void
    {
        self::assertSame($expected, ScrollPane::of(self::navigating($child))->navigation());
    }

    /**
     * @return iterable<string, array{Navigation, Navigation}>
     */
    public static function waysAChildIsReached(): iterable
    {
        yield 'a tab stop' => [Navigation::Regular, Navigation::Never];
        yield 'reached by the pointer only' => [Navigation::Pointer, Navigation::Never];
        yield 'never reached' => [Navigation::Never, Navigation::Regular];
    }

    #[Test]
    public function aFocusableInsideAContainerThatPublishesNoChildrenLeavesThePaneAStop(): void
    {
        $pane = ScrollPane::of(self::closedContainerAround(self::focusable('a')));

        self::assertSame(Navigation::Regular, $pane->navigation());
    }

    #[Test]
    #[DataProvider('panesDraggedPastTheirRightEdge')]
    public function aDragPastTheRightEdgeEndsTheMarkOnTheLastTextColumn(int $lines, int $expectedColumn): void
    {
        $area = Rect::fromSize(10, 3);
        $pressed = ScrollPane::of(...self::lines($lines))->update(UserInput::press(0, 0), $area)->model;
        self::assertInstanceOf(ScrollPane::class, $pressed);

        $dragged = $pressed->update(UserInput::drag(30, 1), $area)->model;

        self::assertInstanceOf(ScrollPane::class, $dragged);
        self::assertSame($expectedColumn, $dragged->marked()?->endColumn);
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function panesDraggedPastTheirRightEdge(): iterable
    {
        yield 'content that fits uses every column' => [2, 9];
        yield 'a scrollbar takes the last column' => [6, 8];
    }

    #[Test]
    public function aPressOnTheScrollbarColumnStartsAMarkAtTheLastTextColumn(): void
    {
        $pressed = ScrollPane::of(...self::lines(6))->update(UserInput::press(9, 0), Rect::fromSize(10, 3))->model;

        self::assertInstanceOf(ScrollPane::class, $pressed);
        self::assertSame(8, $pressed->marked()?->anchorColumn);
    }

    #[Test]
    public function aPaneOneColumnWideStillMeasuresItsRows(): void
    {
        self::assertSame(2, ScrollPane::of(Text::new('a'), Text::new('b'))->measureHeight(1));
    }

    #[Test]
    public function aPaneWithNoWidthNeedsNoRows(): void
    {
        self::assertSame(0, ScrollPane::of(Text::new('a'), Text::new('b'))->measureHeight(0));
    }

    /**
     * @param (callable(RenderPass): void)|null $placeKeyboard
     *
     * @return list<string>
     */
    private static function texts(ScrollPane $pane, int $height, ?callable $placeKeyboard = null): array
    {
        $frame = new Frame(20, $height);
        $pass = RenderPass::new(Theme::dark());
        $placeKeyboard === null
            ? $pass->focus->focusOn(FocusState::nowhere())
            : $placeKeyboard($pass);
        $context = $pass->context;
        $context->withinComponent(
            ComponentId::named('pane'),
            static fn () => $pane->render($frame, Rect::fromSize(20, $height), $context),
        );
        $screen = ScreenBuffer::fromFrame($frame);

        return array_map(static fn (int $row): string => trim($screen->textAt(0, $row, 12)), range(0, $height - 1));
    }

    private static function keyboardOnThePane(RenderPass $pass): void
    {
        $pass->focus->focusOn(FocusState::on(ComponentId::named('pane')));
    }

    /**
     * @return list<Text>
     */
    private static function lines(int $count): array
    {
        return array_map(static fn (int $index): Text => Text::new("line{$index}"), range(0, $count - 1));
    }

    private static function field(int $rows, int $cursorLine): Focusable
    {
        return new class($rows, $cursorLine) implements Focusable, CursorAware {
            public function __construct(
                private readonly int $rows,
                private readonly int $cursorLine,
            ) {
            }

            public function sizing(): Sizing
            {
                return Sizing::of(Constraint::flex(), Constraint::exact($this->rows));
            }

            public function cursorLine(int $width): int
            {
                return $this->cursorLine;
            }

            public function update(Message $message, Rect $area): UpdateResult
            {
                return new UpdateResult($this);
            }

            public function render(Frame $frame, Rect $area, RenderContext $context): void
            {
                for ($row = 0; $row < $this->rows; ++$row) {
                    $frame->putStyled($area->x, $area->y + $row, 'row' . $row, $context->theme->base);
                }
            }
        };
    }

    private static function focusable(string $label): Focusable
    {
        return self::navigating(null, $label);
    }

    private static function navigating(?Navigation $navigation, string $label = 'child'): Focusable
    {
        if ($navigation === null) {
            return new class($label) implements Focusable {
                public function __construct(private readonly string $label)
                {
                }

                public function sizing(): Sizing
                {
                    return Sizing::of(Constraint::flex(), Constraint::exact(1));
                }

                public function update(Message $message, Rect $area): UpdateResult
                {
                    return new UpdateResult($this);
                }

                public function render(Frame $frame, Rect $area, RenderContext $context): void
                {
                    $frame->putStyled($area->x, $area->y, $this->label . ($context->hasFocus() ? '*' : ''), $context->theme->base);
                }
            };
        }

        return new class($navigation) implements Focusable, Navigates {
            public function __construct(private readonly Navigation $navigation)
            {
            }

            public function navigation(): Navigation
            {
                return $this->navigation;
            }

            public function sizing(): Sizing
            {
                return Sizing::of(Constraint::flex(), Constraint::exact(1));
            }

            public function update(Message $message, Rect $area): UpdateResult
            {
                return new UpdateResult($this);
            }

            public function render(Frame $frame, Rect $area, RenderContext $context): void
            {
            }
        };
    }

    private static function closedContainerAround(Widget $child): Widget
    {
        return new class($child) implements Widget, WidgetContainer {
            public function __construct(private readonly Widget $child)
            {
            }

            public function sizing(): Sizing
            {
                return Sizing::of(Constraint::flex(), Constraint::exact(1));
            }

            public function children(): iterable
            {
                return [$this->child];
            }

            public function placedChildren(Rect $area): iterable
            {
                return [[$this->child, $area]];
            }

            public function render(Frame $frame, Rect $area, RenderContext $context): void
            {
            }
        };
    }

    /**
     * @param ArrayObject<int, string> $drawn
     */
    private static function recording(string $name, ArrayObject $drawn): Widget
    {
        return new class($name, $drawn) implements Widget {
            /**
             * @param ArrayObject<int, string> $drawn
             */
            public function __construct(
                private readonly string $name,
                private readonly ArrayObject $drawn,
            ) {
            }

            public function sizing(): Sizing
            {
                return Sizing::of(Constraint::flex(), Constraint::exact(1));
            }

            public function render(Frame $frame, Rect $area, RenderContext $context): void
            {
                $this->drawn->append($this->name);
            }
        };
    }
}
