<?php

declare(strict_types=1);

namespace Elmphant\Tui\Tests\Widget;

use Elmphant\Tui\Core\Message;
use Elmphant\Tui\Layout\Rect;
use Elmphant\Tui\Rendering\Color;
use Elmphant\Tui\Rendering\Context\RenderContext;
use Elmphant\Tui\Rendering\Frame;
use Elmphant\Tui\Rendering\Theme;
use Elmphant\Tui\Testing\ScreenBuffer;
use Elmphant\Tui\Testing\UserInput;
use Elmphant\Tui\Widget\Listing\ListItem;
use Elmphant\Tui\Widget\Listing\ListView;
use Elmphant\Tui\Widget\Listing\SimpleListItem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ListViewReloadAndDrawingTest extends TestCase
{
    #[Test]
    public function theSameItemsHandedInAgainAnswerTheSameList(): void
    {
        $list = ListView::fromStrings(['build', 'deploy']);

        self::assertSame($list, $list->withItems($list->items()));
    }

    #[Test]
    public function aReloadThatPushesTheCursorItemOutOfViewScrollsToIt(): void
    {
        $list = ListView::fromStrings(['target'])->withItems([...self::items(20), new SimpleListItem('target')]);

        self::assertSame(20, $list->cursor());
        self::assertSame(16, $list->scrollOffset(Rect::fromSize(20, 5)));
    }

    #[Test]
    public function removingTheItemUnderTheCursorKeepsEveryOtherItem(): void
    {
        $list = ListView::fromStrings(['build', 'deploy', 'test'])->withoutCursorItem();

        self::assertSame(['deploy', 'test'], array_map(static fn (ListItem $item): string => $item->title(), $list->items()));
    }

    #[Test]
    public function theCursorOfAnEmptyListStaysAtTheFirstPlace(): void
    {
        self::assertSame(0, ListView::new([])->withCursor(3)->cursor());
    }

    #[Test]
    public function enterOnAnEmptyListSelectsNothing(): void
    {
        $list = ListView::new([]);

        $answered = $list->update(UserInput::key('enter'), Rect::fromSize(20, 5))->model;

        self::assertSame($list, $answered);
        self::assertNull($answered->selectedIndex());
    }

    #[Test]
    public function aNegativeScrollPaddingCountsAsNone(): void
    {
        $list = ListView::fromStrings(self::labels(20))->withScrollPadding(-1)->withCursor(5);

        self::assertSame(1, $list->scrollOffset(Rect::fromSize(20, 5)));
    }

    #[Test]
    public function aScrollPaddingOfZeroLetsTheCursorReachTheLastRowInView(): void
    {
        $list = ListView::fromStrings(self::labels(20))->withScrollPadding(1)->withScrollPadding(0)->withCursor(4);

        self::assertSame(0, $list->scrollOffset(Rect::fromSize(20, 5)));
    }

    #[Test]
    public function aKeyThatMovesTheCursorMakesTheViewFollowItAgain(): void
    {
        $list = ListView::fromStrings(self::labels(20))->withCursor(7)->withScrollOffset(0);

        $moved = $list->update(UserInput::key('down'), Rect::fromSize(20, 10))->model;

        self::assertSame(0, $moved->scrollOffset(Rect::fromSize(20, 10)));
        self::assertSame(6, $moved->scrollOffset(Rect::fromSize(20, 3)));
    }

    #[Test]
    public function aClickBesideTheListChoosesNothing(): void
    {
        $list = ListView::fromStrings(['build', 'deploy']);

        self::assertNull($list->outcomeOf(UserInput::press(15, 1), Rect::fromSize(10, 5)));
    }

    /**
     * @return iterable<string, array{Message}>
     */
    public static function messagesThatChooseNothing(): iterable
    {
        yield 'a paste' => [UserInput::paste('build')];
        yield 'a wheel notch' => [UserInput::wheel(1, 1, 1)];
        yield 'a letter' => [UserInput::key('x')];
        yield 'a release' => [UserInput::release(1, 1)];
    }

    #[Test]
    #[DataProvider('messagesThatChooseNothing')]
    public function onlyEnterOrAClickChoosesAnItem(Message $message): void
    {
        self::assertNull(ListView::fromStrings(['build', 'deploy'])->outcomeOf($message, Rect::fromSize(10, 5)));
    }

    #[Test]
    public function aPasteLeavesTheListAsItIs(): void
    {
        $list = ListView::fromStrings(['build', 'deploy']);

        self::assertSame($list, $list->update(UserInput::paste('deploy'), Rect::fromSize(10, 5))->model);
    }

    #[Test]
    public function aListInAnAreaWithoutWidthDrawsNothing(): void
    {
        $frame = new Frame(10, 3);

        ListView::fromStrings(self::labels(10))->render($frame, new Rect(5, 0, 0, 3), RenderContext::unfocused(Theme::dark()));

        self::assertSame('', trim(ScreenBuffer::fromFrame($frame)->plainText()));
    }

    #[Test]
    public function aListOneColumnWideMeasuresOneRowForEachShortItem(): void
    {
        self::assertSame(2, ListView::fromStrings(['a', 'b'])->measureHeight(1));
    }

    /**
     * @return iterable<string, array{ListView, int, int}>
     */
    public static function cursorLines(): iterable
    {
        yield 'no width has no line' => [ListView::fromStrings(['a', 'b', 'c'])->withCursor(2), 0, 0];
        yield 'one column still counts the rows above' => [ListView::fromStrings(['a', 'b', 'c'])->withCursor(2), 1, 2];
        yield 'a description above takes a row of its own' => [
            ListView::new([new SimpleListItem('build', 'compiles'), new SimpleListItem('deploy', 'ships'), new SimpleListItem('test')])->withCursor(2),
            20,
            4,
        ];
        yield 'an empty list starts at the top' => [ListView::new([]), 20, 0];
    }

    #[Test]
    #[DataProvider('cursorLines')]
    public function theCursorLineCountsTheRowsDrawnAboveTheCursor(ListView $list, int $width, int $line): void
    {
        self::assertSame($line, $list->cursorLine($width));
    }

    #[Test]
    public function aPulsingItemAwayFromTheCursorIsFilledPastItsText(): void
    {
        $list = ListView::new([new SimpleListItem('build'), (new SimpleListItem('deploy'))->withPulsing(), new SimpleListItem('test')]);

        $screen = self::drawn($list, 20, 3, RenderContext::unfocused(Theme::dark()));

        self::assertNotNull($screen->styleAt(15, 1)->background);
        self::assertNull($screen->styleAt(15, 2)->background);
    }

    #[Test]
    public function aScrollingListTwoColumnsWideStillDrawsOneColumnOfText(): void
    {
        $screen = self::drawn(ListView::fromStrings(['a', 'b', 'c', 'd', 'e']), 2, 2, RenderContext::unfocused(Theme::dark()));

        self::assertSame('a', $screen->textAt(0, 0, 1));
        self::assertSame('b', $screen->textAt(0, 1, 1));
    }

    #[Test]
    public function aScrollingListThreeColumnsWideWrapsItsItemsIntoOneColumn(): void
    {
        $screen = self::drawn(ListView::fromStrings(['ab', 'cd', 'ef', 'gh']), 3, 2, RenderContext::unfocused(Theme::dark()));

        self::assertSame('a ', $screen->textAt(0, 0, 2));
        self::assertSame('b ', $screen->textAt(0, 1, 2));
    }

    /**
     * @return iterable<string, array{Theme}>
     */
    public static function themesWithAndWithoutACanvas(): iterable
    {
        yield 'on the terminal background' => [Theme::dark()];
        yield 'on a painted canvas' => [Theme::dark()->withCanvas(Color::rgb(10, 10, 10))];
    }

    #[Test]
    #[DataProvider('themesWithAndWithoutACanvas')]
    public function theDescriptionOfARowAwayFromTheCursorIsDrawnDim(Theme $theme): void
    {
        $list = ListView::new([new SimpleListItem('build', 'compiles'), new SimpleListItem('deploy', 'ships')]);

        $screen = self::drawn($list, 20, 4, RenderContext::focused($theme));

        self::assertSame('ships', $screen->textAt(2, 3, 5));
        self::assertEquals($theme->dim->foreground, $screen->styleAt(2, 3)->foreground);
        self::assertNotEquals($theme->base->foreground, $screen->styleAt(2, 3)->foreground);
    }

    private static function drawn(ListView $list, int $width, int $height, RenderContext $context): ScreenBuffer
    {
        $frame = new Frame($width, $height);
        $list->render($frame, Rect::fromSize($width, $height), $context);

        return ScreenBuffer::fromFrame($frame);
    }

    /**
     * @return list<SimpleListItem>
     */
    private static function items(int $count): array
    {
        return array_map(static fn (string $label): SimpleListItem => new SimpleListItem($label), self::labels($count));
    }

    /**
     * @return list<string>
     */
    private static function labels(int $count): array
    {
        return array_map(static fn (int $number): string => 'item ' . $number, range(0, $count - 1));
    }
}
