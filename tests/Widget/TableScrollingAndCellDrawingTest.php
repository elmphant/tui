<?php

declare(strict_types=1);

namespace Elmphant\Tui\Tests\Widget;

use Elmphant\Tui\Layout\Constraint;
use Elmphant\Tui\Layout\Rect;
use Elmphant\Tui\Rendering\AnsiColor;
use Elmphant\Tui\Rendering\Color;
use Elmphant\Tui\Rendering\Context\RenderContext;
use Elmphant\Tui\Rendering\Frame;
use Elmphant\Tui\Rendering\Line;
use Elmphant\Tui\Rendering\Span;
use Elmphant\Tui\Rendering\Style;
use Elmphant\Tui\Rendering\Theme;
use Elmphant\Tui\Testing\ScreenBuffer;
use Elmphant\Tui\Testing\UserInput;
use Elmphant\Tui\Widget\Table\Column;
use Elmphant\Tui\Widget\Table\Row;
use Elmphant\Tui\Widget\Table\Table;
use Elmphant\Tui\Widget\Wrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class TableScrollingAndCellDrawingTest extends TestCase
{
    #[Test]
    public function theViewStaysAtTheTopWhileACursorSetFromOutsideStillFits(): void
    {
        $table = self::tenRows()->withCursor(2);

        self::assertSame(0, $table->scrollOffset(new Rect(0, 0, 10, 3)));
    }

    #[Test]
    #[DataProvider('paddingsThatLeaveNoRowsAroundTheCursor')]
    public function withoutScrollPaddingTheCursorRowMayBeTheLastOneShown(int $padding): void
    {
        $table = self::tenRows()->withScrollPadding($padding)->withCursor(3);

        self::assertSame(1, $table->scrollOffset(new Rect(0, 0, 10, 3)));
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function paddingsThatLeaveNoRowsAroundTheCursor(): iterable
    {
        yield 'none' => [0];
        yield 'a negative number' => [-1];
    }

    #[Test]
    public function theFirstRowStaysInViewWhenTheRowsBelowItAreTooTallForThePadding(): void
    {
        $table = self::oneColumn(['a', "b\nb", "c\nc\nc", 'd', 'e', 'f', 'g', 'h'])->withScrollPadding(2);

        self::assertSame(0, $table->scrollOffset(new Rect(0, 0, 10, 4)));
    }

    #[Test]
    public function aTallRowInsideTheScrollPaddingIsShownWhole(): void
    {
        $table = self::oneColumn(['a', 'b', 'c', 'd', "e\ne", 'f', 'g', 'h'])->withScrollPadding(1)->withCursor(3);

        self::assertSame(2, $table->scrollOffset(new Rect(0, 0, 10, 4)));
    }

    #[Test]
    public function aCursorSetBeforeTheFirstRowLandsOnTheFirstRowThatCanBeChosen(): void
    {
        $table = Table::new([Column::new('Name', Constraint::flex())], [Row::header('Group'), Row::new('Alice')]);

        self::assertSame(1, $table->withCursor(-1)->cursor());
    }

    #[Test]
    public function theCursorLineCountsTheHeaderAndTheRowsAboveTheCursor(): void
    {
        $table = Table::fromCells([Column::new('Name', Constraint::flex())], [['a'], ['b'], ['c']])->withCursor(2);

        self::assertSame(3, $table->cursorLine(20));
    }

    #[Test]
    public function reloadingKeepsTheSelectionOnTheNearerOfTwoRowsWithTheSameKey(): void
    {
        $cells = [['same'], ['other'], ['same'], ['last']];
        $table = Table::fromCells([Column::new('Name', Constraint::flex())], $cells)->withSelectedIndex(2);

        self::assertSame(2, $table->withCells($cells)->selectedIndex());
    }

    #[Test]
    public function aClickOnTheHeaderOfAScrolledTableChoosesNothing(): void
    {
        $area = new Rect(0, 0, 10, 4);
        $table = self::tenRows()->withHeader(true)->withScrollOffset(3);
        $click = UserInput::press(1, 0);

        self::assertNull($table->update($click, $area)->model->selectedIndex());
        self::assertNull($table->outcomeOf($click, $area));
    }

    #[Test]
    public function aClickBesideTheTableChoosesNothing(): void
    {
        $area = new Rect(0, 0, 10, 4);
        $table = self::tenRows();
        $click = UserInput::press(15, 2);

        self::assertNull($table->update($click, $area)->model->selectedIndex());
        self::assertNull($table->outcomeOf($click, $area));
    }

    #[Test]
    public function wheelingUpAtTheTopLeavesTheFirstRowWhereItIs(): void
    {
        $area = new Rect(0, 0, 10, 3);
        $table = self::tenRows()->update(UserInput::key('end'), $area)->model->withCursor(0);

        $wheeled = $table->update(UserInput::wheel(1, 1, -1), $area)->model;

        self::assertSame('row 0', self::screenOf($wheeled, 10, 3)->textAt(0, 0, 5));
    }

    #[Test]
    public function oneWheelMessageOfTwoNotchesScrollsTwoLinesBackThroughATallRow(): void
    {
        $area = new Rect(0, 0, 10, 3);
        $table = self::oneColumn(["l0\nl1\nl2\nl3\nl4\nl5", 'next']);

        $wheeled = $table
            ->update(UserInput::wheel(1, 1, 3), $area)->model
            ->update(UserInput::wheel(1, 1, -2), $area)->model;

        self::assertSame('l1', self::screenOf($wheeled, 10, 3)->textAt(0, 0, 2));
    }

    #[Test]
    public function aPulsingRowIsFilledAcrossItsWholeWidth(): void
    {
        $table = Table::new(
            [Column::new('Job', Constraint::flex())],
            [Row::new('build'), Row::new('ab')->withPulsing()],
        );

        $screen = self::screenOf($table, 10, 3);

        self::assertNotNull($screen->styleAt(0, 2)->background);
        self::assertEquals($screen->styleAt(0, 2)->background, $screen->styleAt(8, 2)->background);
    }

    #[Test]
    public function aPlainCellAfterACellOfSpansIsDrawn(): void
    {
        $table = Table::new(
            [Column::new('A', Constraint::exact(4)), Column::new('B', Constraint::exact(6))],
            [Row::new(new Line([Span::raw('ab')]), 'second')],
        );

        self::assertSame('ab   second', rtrim(self::screenOf($table, 12, 2)->lineAt(1)));
    }

    #[Test]
    public function theLinesUnderAShortCellOfSpansStayBlank(): void
    {
        $table = Table::new(
            [Column::new('A', Constraint::exact(4)), Column::new('B', Constraint::exact(5))],
            [Row::new(new Line([Span::raw('ab')]), "one\ntwo")],
        );

        self::assertSame('     two', rtrim(self::screenOf($table, 12, 3)->lineAt(2)));
    }

    #[Test]
    public function aLineAfterAnEmptyLineKeepsTheStyleOfItsOwnSpan(): void
    {
        $cell = new Line([
            Span::styled('xab', new Style(foreground: Color::ansi(AnsiColor::Red))),
            Span::raw("\n\n"),
            Span::styled('ab', new Style(foreground: Color::ansi(AnsiColor::Blue))),
        ]);

        $screen = self::screenOf(Table::new([Column::new('A', Constraint::exact(5))], [Row::new($cell)]), 6, 4);

        self::assertSame('ab', rtrim($screen->lineAt(3)));
        self::assertEquals(Color::ansi(AnsiColor::Blue), $screen->styleAt(0, 3)->foreground);
    }

    #[Test]
    public function theIndentOfACellOfSpansIsDrawnInItsSpansStyle(): void
    {
        $cell = new Line([Span::styled('  ab', new Style(background: Color::ansi(AnsiColor::Red)))]);

        $screen = self::screenOf(Table::new([Column::new('A', Constraint::exact(6))], [Row::new($cell)]), 6, 2);

        self::assertEquals(Color::ansi(AnsiColor::Red), $screen->styleAt(0, 1)->background);
    }

    #[Test]
    public function anEllipsisAtASpanBoundaryTakesTheStyleOfTheSpanItCutsOff(): void
    {
        $cell = new Line([
            Span::styled('abcdef', new Style(foreground: Color::ansi(AnsiColor::Red))),
            Span::styled('ghij', new Style(foreground: Color::ansi(AnsiColor::Blue))),
        ]);
        $column = Column::new('A', Constraint::exact(7))->withWrap(Wrap::NoWrap);

        $screen = self::screenOf(Table::new([$column], [Row::new($cell)]), 8, 2);

        self::assertSame('abcdef…', rtrim($screen->lineAt(1)));
        self::assertEquals(Color::ansi(AnsiColor::Blue), $screen->styleAt(6, 1)->foreground);
    }

    #[Test]
    public function theThirdSpanOfAWrappedCellIsDrawnInFullOnItsLine(): void
    {
        $cell = new Line([
            Span::styled('aa ', new Style(foreground: Color::ansi(AnsiColor::Red))),
            Span::styled('bb ', new Style(foreground: Color::ansi(AnsiColor::Blue))),
            Span::styled('cc dd', new Style(foreground: Color::ansi(AnsiColor::Green))),
        ]);

        $screen = self::screenOf(Table::new([Column::new('A', Constraint::exact(5))], [Row::new($cell)]), 6, 3);

        self::assertSame('cc dd', rtrim($screen->lineAt(2)));
        self::assertEquals(Color::ansi(AnsiColor::Green), $screen->styleAt(0, 2)->foreground);
    }

    #[Test]
    public function anIndentedContinuationLineKeepsEverySpanOnIt(): void
    {
        $cell = new Line([
            Span::raw('  aa bb '),
            Span::styled('cc ', new Style(foreground: Color::ansi(AnsiColor::Red))),
            Span::styled('dd', new Style(foreground: Color::ansi(AnsiColor::Blue))),
        ]);

        $screen = self::screenOf(Table::new([Column::new('A', Constraint::exact(7))], [Row::new($cell)]), 8, 3);

        self::assertSame('  cc dd', rtrim($screen->lineAt(2)));
        self::assertEquals(Color::ansi(AnsiColor::Blue), $screen->styleAt(5, 2)->foreground);
    }

    #[Test]
    public function aTableWithoutColumnsPaintsNoCursorBand(): void
    {
        $frame = new Frame(5, 3);
        Table::new([], [Row::new('a')])->render($frame, new Rect(0, 0, 5, 3), RenderContext::focused(Theme::dark()));

        self::assertNull(ScreenBuffer::fromFrame($frame)->styleAt(0, 1)->background);
    }

    #[Test]
    public function aOneRowTableInASingleLineKeepsItsFullWidthForTheHeader(): void
    {
        $table = Table::fromCells([Column::new('Name', Constraint::flex())], [['a']]);

        self::assertSame('Name', self::screenOf($table, 4, 1)->lineAt(0));
    }

    #[Test]
    public function aSpanningRowIsMeasuredAgainOnceAWiderGapGivesItMoreRoom(): void
    {
        $narrow = Table::new(
            [Column::new('A', Constraint::exact(5)), Column::new('B', Constraint::exact(5))],
            [Row::header('aaaaa bbbbb cc')],
        );

        self::assertSame(3, $narrow->measureHeight(30));
        self::assertSame(2, $narrow->withColumnGap(4)->measureHeight(30));
    }

    #[Test]
    public function wideningTheGapOfATableAlreadyDrawnMovesItsColumns(): void
    {
        $table = Table::fromCells(
            [Column::new('A', Constraint::exact(2)), Column::new('B', Constraint::exact(2))],
            [['ab', 'cd']],
        );

        self::assertSame('ab cd', rtrim(self::screenOf($table, 10, 2)->lineAt(1)));
        self::assertSame('ab   cd', rtrim(self::screenOf($table->withColumnGap(3), 10, 2)->lineAt(1)));
    }

    #[Test]
    public function hidingTheHeaderOfATableAlreadyDrawnShrinksAContentColumnToItsCells(): void
    {
        $table = Table::fromCells(
            [Column::new('Long title', Constraint::content()), Column::new('B', Constraint::exact(2))],
            [['ab', 'cd']],
        );

        self::assertSame('ab         cd', rtrim(self::screenOf($table, 20, 2)->lineAt(1)));
        self::assertSame('ab cd', rtrim(self::screenOf($table->withHeader(false), 20, 2)->lineAt(0)));
    }

    #[Test]
    public function withoutAHeaderAContentColumnOfEmptyCellsTakesNoWidth(): void
    {
        $table = Table::fromCells(
            [Column::new('Long title', Constraint::content()), Column::new('B', Constraint::exact(2))],
            [['', 'cd']],
        )->withHeader(false);

        self::assertSame(' cd', rtrim(self::screenOf($table, 20, 2)->lineAt(0)));
    }

    private static function tenRows(): Table
    {
        return self::oneColumn(array_map(static fn (int $row): string => 'row ' . $row, range(0, 9)));
    }

    /**
     * @param list<string> $cells
     */
    private static function oneColumn(array $cells): Table
    {
        return Table::fromCells(
            [Column::new('Text', Constraint::flex())],
            array_map(static fn (string $cell): array => [$cell], $cells),
        )->withHeader(false);
    }

    private static function screenOf(Table $table, int $width, int $height): ScreenBuffer
    {
        $frame = new Frame($width, $height);
        $table->render($frame, new Rect(0, 0, $width, $height), RenderContext::unfocused(Theme::dark()));

        return ScreenBuffer::fromFrame($frame);
    }
}
