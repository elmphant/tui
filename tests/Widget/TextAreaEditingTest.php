<?php

declare(strict_types=1);

namespace Elmphant\Tui\Tests\Widget;

use Elmphant\Tui\Layout\Rect;
use Elmphant\Tui\Rendering\Context\RenderContext;
use Elmphant\Tui\Rendering\Frame;
use Elmphant\Tui\Rendering\Theme;
use Elmphant\Tui\Testing\ScreenBuffer;
use Elmphant\Tui\Testing\UserInput;
use Elmphant\Tui\Testing\WidgetHarness;
use Elmphant\Tui\Widget\Field\TextArea;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class TextAreaEditingTest extends TestCase
{
    #[Test]
    public function leftAtTheStartOfALineGoesToTheEndOfTheLineAbove(): void
    {
        $area = WidgetHarness::for(TextArea::new("one\ntwo")->withCursor(1, 0), width: 20, height: 4)->press('left');

        self::assertSame([0, 3], $area->widget()->cursor());
    }

    #[Test]
    public function leftInsideALineStepsOneCharacterBack(): void
    {
        $area = WidgetHarness::for(TextArea::new("one\ntwo")->withCursor(1, 1), width: 20, height: 4)->press('left');

        self::assertSame([1, 0], $area->widget()->cursor());
    }

    #[Test]
    public function rightAtTheEndOfALineGoesToTheStartOfTheLineBelow(): void
    {
        $area = WidgetHarness::for(TextArea::new("one\ntwo")->withCursor(0, 3), width: 20, height: 4)->press('right');

        self::assertSame([1, 0], $area->widget()->cursor());
    }

    #[Test]
    public function rightOneCharacterBeforeTheEndOfALineStaysOnThatLine(): void
    {
        $area = WidgetHarness::for(TextArea::new("one\ntwo")->withCursor(0, 2), width: 20, height: 4)->press('right');

        self::assertSame([0, 3], $area->widget()->cursor());
    }

    #[Test]
    public function rightAtTheEndOfTheSecondToLastLineReachesTheLastLine(): void
    {
        $area = WidgetHarness::for(TextArea::new("a\nb\nc")->withCursor(1, 1), width: 20, height: 4)->press('right');

        self::assertSame([2, 0], $area->widget()->cursor());
    }

    /**
     * @return iterable<string, array{string, int, int, string}>
     */
    public static function keysThatHaveNowhereToGo(): iterable
    {
        yield 'left at the very start' => ["one\ntwo", 0, 0, 'left'];
        yield 'right at the very end' => ["one\ntwo", 1, 3, 'right'];
        yield 'up on the first line' => ["one\ntwo", 0, 1, 'up'];
        yield 'down on the last line' => ["one\ntwo", 1, 1, 'down'];
        yield 'backspace at the very start' => ["one\ntwo", 0, 0, 'backspace'];
        yield 'delete at the very end' => ["one\ntwo", 1, 3, 'delete'];
        yield 'home at the start of a line' => ["one\ntwo", 1, 0, 'home'];
        yield 'end at the end of a line' => ["one\ntwo", 0, 3, 'end'];
    }

    #[Test]
    #[DataProvider('keysThatHaveNowhereToGo')]
    public function aKeyWithNowhereToGoLeavesTheAreaAsItIs(string $text, int $row, int $column, string $key): void
    {
        $area = TextArea::new($text)->withCursor($row, $column);

        self::assertSame($area, $area->update(UserInput::key($key), new Rect(0, 0, 20, 4))->model);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function wordLeftKeys(): iterable
    {
        yield 'alt+left' => ['alt+left'];
        yield 'ctrl+left' => ['ctrl+left'];
        yield 'alt+b' => ['alt+b'];
    }

    #[Test]
    #[DataProvider('wordLeftKeys')]
    public function aWordLeftKeyGoesToTheStartOfTheWord(string $key): void
    {
        $area = WidgetHarness::for(TextArea::new('one two'), width: 20, height: 4)->press($key);

        self::assertSame([0, 4], $area->widget()->cursor());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function wordRightKeys(): iterable
    {
        yield 'alt+right' => ['alt+right'];
        yield 'ctrl+right' => ['ctrl+right'];
        yield 'alt+f' => ['alt+f'];
    }

    #[Test]
    #[DataProvider('wordRightKeys')]
    public function aWordRightKeyGoesToTheEndOfTheWord(string $key): void
    {
        $area = WidgetHarness::for(TextArea::new('one two')->withCursor(0, 0), width: 20, height: 4)->press($key);

        self::assertSame([0, 3], $area->widget()->cursor());
    }

    #[Test]
    public function wordLeftAtTheStartOfALineGoesToTheEndOfTheLineAbove(): void
    {
        $area = WidgetHarness::for(TextArea::new("one\ntwo")->withCursor(1, 0), width: 20, height: 4)->press('alt+left');

        self::assertSame([0, 3], $area->widget()->cursor());
    }

    #[Test]
    public function wordLeftOneCharacterIntoALineStaysOnThatLine(): void
    {
        $area = WidgetHarness::for(TextArea::new("one\ntwo")->withCursor(1, 1), width: 20, height: 4)->press('alt+left');

        self::assertSame([1, 0], $area->widget()->cursor());
    }

    #[Test]
    public function wordRightAtTheEndOfALineGoesToTheStartOfTheLineBelow(): void
    {
        $area = WidgetHarness::for(TextArea::new("one\ntwo")->withCursor(0, 3), width: 20, height: 4)->press('alt+right');

        self::assertSame([1, 0], $area->widget()->cursor());
    }

    #[Test]
    public function controlHomeGoesToTheStartOfTheText(): void
    {
        $area = WidgetHarness::for(TextArea::new("one\ntwo\nthree")->withCursor(1, 2), width: 20, height: 4)->press('ctrl+home');

        self::assertSame([0, 0], $area->widget()->cursor());
    }

    #[Test]
    public function controlEndGoesToTheEndOfTheText(): void
    {
        $area = WidgetHarness::for(TextArea::new("one\ntwo\nthree")->withCursor(0, 0), width: 20, height: 4)->press('ctrl+end');

        self::assertSame([2, 5], $area->widget()->cursor());
    }

    #[Test]
    public function homeAndEndStayOnTheLine(): void
    {
        $area = WidgetHarness::for(TextArea::new("one\ntwo\nthree")->withCursor(1, 1), width: 20, height: 4);

        self::assertSame([1, 3], $area->press('end')->widget()->cursor());
        self::assertSame([1, 0], $area->press('home')->widget()->cursor());
    }

    #[Test]
    public function homeForgetsTheColumnUpAndDownWereKeeping(): void
    {
        $area = WidgetHarness::for(TextArea::new("hello\n\nworld")->withCursor(0, 5), width: 20, height: 4)->press('down', 'home', 'down');

        self::assertSame([2, 0], $area->widget()->cursor());
    }

    #[Test]
    public function aPageKeyMovesOneRowLessThanTheAreaIsTall(): void
    {
        $area = WidgetHarness::for(TextArea::new(self::numberedLines(10))->withCursor(0, 0), width: 20, height: 4);

        self::assertSame([3, 0], $area->press('page_down')->widget()->cursor());
        self::assertSame([6, 0], $area->press('page_down')->widget()->cursor());
        self::assertSame([3, 0], $area->press('page_up')->widget()->cursor());
    }

    #[Test]
    public function aPageKeyInAnAreaOneRowTallMovesOneRow(): void
    {
        $area = WidgetHarness::for(TextArea::new(self::numberedLines(10))->withCursor(4, 0), width: 20, height: 1);

        self::assertSame([5, 0], $area->press('page_down')->widget()->cursor());
        self::assertSame([4, 0], $area->press('page_up')->widget()->cursor());
    }

    #[Test]
    public function aPageKeyStopsAtTheFirstAndTheLastLine(): void
    {
        $area = WidgetHarness::for(TextArea::new("a\nb\nc")->withCursor(1, 0), width: 20, height: 10);

        self::assertSame([2, 0], $area->press('page_down')->widget()->cursor());
        self::assertSame([0, 0], $area->press('page_up')->widget()->cursor());
    }

    #[Test]
    public function downMovesExactlyOneLine(): void
    {
        $area = WidgetHarness::for(TextArea::new("a\nb\nc")->withCursor(0, 0), width: 20, height: 4)->press('down');

        self::assertSame([1, 0], $area->widget()->cursor());
    }

    #[Test]
    public function upMovesExactlyOneLine(): void
    {
        $area = WidgetHarness::for(TextArea::new("a\nb\nc")->withCursor(2, 0), width: 20, height: 4)->press('up');

        self::assertSame([1, 0], $area->widget()->cursor());
    }

    #[Test]
    public function leftAtTheStartOfTheThirdLineGoesToTheEndOfTheSecond(): void
    {
        $area = WidgetHarness::for(TextArea::new("a\nbcd\ne")->withCursor(2, 0), width: 20, height: 4)->press('left');

        self::assertSame([1, 3], $area->widget()->cursor());
    }

    #[Test]
    public function theWheelMovesTheCursorThreeLinesANotch(): void
    {
        $area = WidgetHarness::for(TextArea::new(self::numberedLines(10))->withCursor(0, 0), width: 20, height: 4);

        self::assertSame([3, 0], $area->wheel('line 0', 1)->widget()->cursor());
        self::assertSame([6, 0], $area->wheel('line 3', 1)->widget()->cursor());
        self::assertSame([3, 0], $area->wheel('line 6', -1)->widget()->cursor());
    }

    #[Test]
    public function backspaceInsideALineRemovesTheCharacterBeforeTheCursor(): void
    {
        $area = WidgetHarness::for(TextArea::new('abcd')->withCursor(0, 2), width: 20, height: 4)->press('backspace');

        self::assertSame('acd', $area->widget()->value());
        self::assertSame([0, 1], $area->widget()->cursor());
    }

    #[Test]
    public function deleteInsideALineRemovesTheCharacterUnderTheCursor(): void
    {
        $area = WidgetHarness::for(TextArea::new('abcd')->withCursor(0, 1), width: 20, height: 4)->press('delete');

        self::assertSame('acd', $area->widget()->value());
        self::assertSame([0, 1], $area->widget()->cursor());
    }

    #[Test]
    public function backspaceOneCharacterIntoALineKeepsTheLineBreak(): void
    {
        $area = WidgetHarness::for(TextArea::new("one\ntwo")->withCursor(1, 1), width: 20, height: 4)->press('backspace');

        self::assertSame("one\nwo", $area->widget()->value());
    }

    #[Test]
    public function deleteOneCharacterBeforeTheEndOfALineKeepsTheLineBreak(): void
    {
        $area = WidgetHarness::for(TextArea::new("one\ntwo")->withCursor(0, 2), width: 20, height: 4)->press('delete');

        self::assertSame("on\ntwo", $area->widget()->value());
    }

    #[Test]
    public function backspaceJoiningTwoLinesLeavesTheLinesBelowAlone(): void
    {
        $area = WidgetHarness::for(TextArea::new("a\nb\nc")->withCursor(1, 0), width: 20, height: 4)->press('backspace');

        self::assertSame("ab\nc", $area->widget()->value());
        self::assertSame([0, 1], $area->widget()->cursor());
    }

    #[Test]
    public function deleteJoiningTwoLinesLeavesTheLinesBelowAlone(): void
    {
        $area = WidgetHarness::for(TextArea::new("a\nb\nc")->withCursor(0, 1), width: 20, height: 4)->press('delete');

        self::assertSame("ab\nc", $area->widget()->value());
        self::assertSame([0, 1], $area->widget()->cursor());
    }

    #[Test]
    public function deleteAtTheEndOfTheSecondToLastLineJoinsTheLastLine(): void
    {
        $area = WidgetHarness::for(TextArea::new("a\nb\nc")->withCursor(1, 1), width: 20, height: 4)->press('delete');

        self::assertSame("a\nbc", $area->widget()->value());
    }

    #[Test]
    public function deletingAWordBackwardAtTheStartOfALineJoinsItToTheOneAbove(): void
    {
        $area = WidgetHarness::for(TextArea::new("one\ntwo")->withCursor(1, 0), width: 20, height: 4)->press('ctrl+w');

        self::assertSame('onetwo', $area->widget()->value());
        self::assertSame([0, 3], $area->widget()->cursor());
    }

    #[Test]
    public function deletingAWordForwardAtTheEndOfALineJoinsTheNextOne(): void
    {
        $area = WidgetHarness::for(TextArea::new("one\ntwo")->withCursor(0, 3), width: 20, height: 4)->press('alt+d');

        self::assertSame('onetwo', $area->widget()->value());
        self::assertSame([0, 3], $area->widget()->cursor());
    }

    #[Test]
    public function controlDeleteRemovesTheWordAfterTheCursor(): void
    {
        $area = WidgetHarness::for(TextArea::new('one two')->withCursor(0, 0), width: 20, height: 4)->press('ctrl+delete');

        self::assertSame(' two', $area->widget()->value());
    }

    #[Test]
    public function typingOnALineLeavesTheLinesBelowAlone(): void
    {
        $area = WidgetHarness::for(TextArea::new("a\nb")->withCursor(0, 1), width: 20, height: 4)->type('x');

        self::assertSame("ax\nb", $area->widget()->value());
        self::assertSame([0, 2], $area->widget()->cursor());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function keysThatAreNotText(): iterable
    {
        yield 'a control chord' => ['ctrl+x'];
        yield 'an alt chord' => ['alt+x'];
        yield 'a named key' => ['f5'];
    }

    #[Test]
    #[DataProvider('keysThatAreNotText')]
    public function aKeyThatIsNotTextIsNotTyped(string $key): void
    {
        $area = WidgetHarness::for(TextArea::new('ab'), width: 20, height: 4)->press($key);

        self::assertSame('ab', $area->widget()->value());
    }

    #[Test]
    public function aCursorPlacedOutsideTheTextLandsOnTheNearestPlaceInIt(): void
    {
        $area = TextArea::new("ab\ncde");

        self::assertSame([1, 3], $area->withCursor(99, 99)->cursor());
        self::assertSame([0, 0], $area->withCursor(-5, -5)->cursor());
        self::assertSame([1, 2], $area->withCursor(1, 2)->cursor());
        self::assertSame([0, 2], $area->withCursor(0, 99)->cursor());
    }

    #[Test]
    public function noValueIsAnEmptyText(): void
    {
        self::assertSame('', TextArea::new('ab')->withValue(null)->value());
    }

    #[Test]
    public function aClickBelowTheTextLandsOnTheLastLine(): void
    {
        $area = WidgetHarness::for(TextArea::new("first\nsecond")->withCursor(0, 0), width: 20, height: 6)->clickAt(2, 4);

        self::assertSame([1, 2], $area->widget()->cursor());
    }

    #[Test]
    public function aClickIsCountedFromWhereTheAreaIsDrawn(): void
    {
        $area = TextArea::new("first\nsecond\nthird")->withCursor(0, 0);

        $clicked = $area->update(UserInput::press(7, 4), new Rect(5, 3, 20, 4))->model;

        self::assertInstanceOf(TextArea::class, $clicked);
        self::assertSame([1, 2], $clicked->cursor());
    }

    #[Test]
    public function aClickOutsideTheAreaLeavesItAsItIs(): void
    {
        $area = TextArea::new("first\nsecond")->withCursor(0, 0);

        self::assertSame($area, $area->update(UserInput::press(1, 1), new Rect(5, 3, 20, 4))->model);
    }

    #[Test]
    public function aReleaseInsideTheAreaLeavesItAsItIs(): void
    {
        $area = TextArea::new("first\nsecond")->withCursor(0, 0);

        self::assertSame($area, $area->update(UserInput::release(7, 4), new Rect(5, 3, 20, 4))->model);
    }

    #[Test]
    public function aClickInAScrolledTextLandsOnTheLineDrawnThere(): void
    {
        $area = WidgetHarness::for(TextArea::new(self::numberedLines(10)), width: 20, height: 3)->click('line 8', offset: 2);

        self::assertSame([8, 2], $area->widget()->cursor());
    }

    #[Test]
    public function aClickInALineScrolledSidewaysLandsOnTheCharacterDrawnThere(): void
    {
        $area = WidgetHarness::for(TextArea::new('0123456789abcdefghij'), width: 10, height: 2)->click('f');

        self::assertSame([0, 15], $area->widget()->cursor());
    }

    #[Test]
    public function theViewShowsTheLastLinesOnceTheCursorIsAtTheEnd(): void
    {
        $screen = WidgetHarness::for(TextArea::new(self::numberedLines(10)), width: 20, height: 3)->screen();

        self::assertSame(['line 7', 'line 8', 'line 9'], [trim($screen->lineAt(0)), trim($screen->lineAt(1)), trim($screen->lineAt(2))]);
    }

    #[Test]
    public function theViewStaysWhileTheCursorMovesInsideIt(): void
    {
        $area = WidgetHarness::for(TextArea::new(self::numberedLines(10))->withCursor(0, 0), width: 20, height: 3)->press('down', 'down');

        self::assertSame('line 0', trim($area->screen()->lineAt(0)));
    }

    #[Test]
    public function theViewScrollsOneLineWhenTheCursorLeavesItByOne(): void
    {
        $area = WidgetHarness::for(TextArea::new(self::numberedLines(10))->withCursor(0, 0), width: 20, height: 3)->press('down', 'down', 'down');

        self::assertSame(['line 1', 'line 3'], [trim($area->screen()->lineAt(0)), trim($area->screen()->lineAt(2))]);
    }

    #[Test]
    public function theViewScrollsBackOnceLinesAtTheEndAreJoined(): void
    {
        $area = WidgetHarness::for(TextArea::new(self::numberedLines(10)), width: 20, height: 3)->press('home', 'backspace');

        self::assertSame(['line 6', 'line 7', 'line 8line 9'], [trim($area->screen()->lineAt(0)), trim($area->screen()->lineAt(1)), trim($area->screen()->lineAt(2))]);
    }

    #[Test]
    public function aNewAreaShowsItsTextFromTheFirstLineAndColumn(): void
    {
        $frame = new Frame(10, 3);

        TextArea::new(self::numberedLines(10))->withCursor(2, 5)->render($frame, new Rect(0, 0, 10, 3), RenderContext::focused(Theme::dark()));

        self::assertSame('line 0', trim(ScreenBuffer::fromFrame($frame)->lineAt(0)));
    }

    #[Test]
    public function aNewAreaShowsALongLineFromItsStartWhileTheCursorFits(): void
    {
        $frame = new Frame(10, 1);

        TextArea::new('0123456789abcdefghij')->withCursor(0, 5)->render($frame, new Rect(0, 0, 10, 1), RenderContext::focused(Theme::dark()));

        self::assertSame('0123456789', ScreenBuffer::fromFrame($frame)->lineAt(0));
    }

    #[Test]
    public function aLineAsWideAsTheAreaIsShownWholeWhileTheCursorIsOnItsLastCharacter(): void
    {
        $frame = new Frame(10, 1);

        TextArea::new('0123456789')->withCursor(0, 9)->render($frame, new Rect(0, 0, 10, 1), RenderContext::focused(Theme::dark()));

        self::assertSame('0123456789', ScreenBuffer::fromFrame($frame)->lineAt(0));
        self::assertSame(9, $frame->cursorPosition()?->x);
    }

    #[Test]
    public function theCaretOfALineScrolledSidewaysSitsInTheLastColumn(): void
    {
        $area = WidgetHarness::for(TextArea::new(str_repeat('a', 30) . 'END'), width: 10, height: 2);

        self::assertSame(9, $area->screen()->cursorPosition()->x);
    }

    #[Test]
    public function aLineThatGetsShorterScrollsBackSoTheCaretStaysInTheLastColumn(): void
    {
        $area = WidgetHarness::for(TextArea::new(str_repeat('a', 30) . 'END'), width: 10, height: 2)
            ->press('backspace', 'backspace', 'backspace', 'backspace', 'backspace');

        self::assertSame(9, $area->screen()->cursorPosition()->x);
    }

    #[Test]
    public function anAreaOneColumnWideKeepsTheCaretInIt(): void
    {
        $frame = new Frame(4, 1);

        TextArea::new('abc')->render($frame, new Rect(0, 0, 1, 1), RenderContext::focused(Theme::dark()));

        self::assertSame(0, $frame->cursorPosition()?->x);
    }

    #[Test]
    public function anAreaOneCellBigDrawsItsText(): void
    {
        $frame = new Frame(4, 2);

        TextArea::new('a')->withCursor(0, 0)->render($frame, new Rect(0, 0, 1, 1), RenderContext::focused(Theme::dark()));

        self::assertSame('a', ScreenBuffer::fromFrame($frame)->textAt(0, 0, 1));
    }

    #[Test]
    public function anAreaWithNoRowsPlacesNoCaret(): void
    {
        $frame = new Frame(5, 2);

        TextArea::new('ab')->render($frame, new Rect(0, 0, 5, 0), RenderContext::focused(Theme::dark()));

        self::assertNull($frame->cursorPosition());
    }

    #[Test]
    public function theTextIsDrawnOnlyInsideTheArea(): void
    {
        $frame = new Frame(10, 4);

        TextArea::new("one\ntwo\nthree")->withCursor(0, 0)->render($frame, new Rect(0, 0, 10, 2), RenderContext::focused(Theme::dark()));

        self::assertSame('', trim(ScreenBuffer::fromFrame($frame)->lineAt(2)));
    }

    #[Test]
    public function theWholeAreaIsFilledWithTheInputBackground(): void
    {
        $theme = Theme::dark();
        $area = WidgetHarness::for(TextArea::new('ab'), width: 20, height: 4, theme: $theme);

        self::assertNotNull($theme->inputStyle->background);
        self::assertEquals($theme->inputStyle->background, $area->screen()->styleAt(15, 3)->background);
        self::assertEquals($theme->inputStyle->background, $area->screen()->styleAt(0, 0)->background);
    }

    #[Test]
    public function aTextHidesThePlaceholder(): void
    {
        $area = WidgetHarness::for(TextArea::new('ab')->withPlaceholder('request body'), width: 20, height: 4);

        self::assertNull($area->screen()->find('quest'));
    }

    private static function numberedLines(int $count): string
    {
        return implode("\n", array_map(static fn (int $line): string => "line {$line}", range(0, $count - 1)));
    }
}
