<?php

declare(strict_types=1);

namespace Elmphant\Tui\Tests\Widget;

use Elmphant\Tui\Layout\Constraint;
use Elmphant\Tui\Layout\Rect;
use Elmphant\Tui\Layout\Sizing;
use Elmphant\Tui\Rendering\Context\RenderContext;
use Elmphant\Tui\Rendering\Frame;
use Elmphant\Tui\Rendering\Theme;
use Elmphant\Tui\Widget\Field\TextInput;
use Elmphant\Tui\Widget\Popup\PositionedOverlay;
use Elmphant\Tui\Widget\Prose\Paragraph;
use Elmphant\Tui\Widget\Prose\Text;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PositionedOverlayPlacementTest extends TestCase
{
    #[Test]
    public function contentPositionedAboveAndLeftOfTheAreaFillsTheWholeArea(): void
    {
        $area = new Rect(4, 2, 10, 6);
        $overlay = PositionedOverlay::at(0, 0)->withContent(self::filling(Constraint::flex()));

        self::assertEquals(new Rect(4, 2, 10, 6), iterator_to_array($overlay->placedChildren($area))[0][1]);
    }

    #[Test]
    public function contentWithAFloorOfRowsThatMayGrowTakesTheRowsLeftOfTheArea(): void
    {
        $overlay = PositionedOverlay::at(1, 1)->withContent(self::filling(Constraint::min(2)->withFlex()));

        self::assertEquals(new Rect(1, 1, 19, 9), iterator_to_array($overlay->placedChildren(Rect::fromSize(20, 10)))[0][1]);
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function sizesWithoutACell(): iterable
    {
        yield 'no columns' => [0, 2];
        yield 'no rows' => [2, 0];
    }

    #[Test]
    #[DataProvider('sizesWithoutACell')]
    public function contentInASizeWithoutACellIsPlacedNowhere(int $width, int $height): void
    {
        $overlay = PositionedOverlay::at(5, 3)->withContent(Text::new('Hi'))->withSize($width, $height);

        self::assertSame([], iterator_to_array($overlay->placedChildren(Rect::fromSize(20, 10))));
    }

    #[Test]
    public function itsFirstChildReplacedIsItsNewContent(): void
    {
        $replacement = Text::new('new');
        $overlay = PositionedOverlay::at(5, 3)->withContent(Text::new('old'))->withChildAt(0, $replacement);

        self::assertSame([$replacement], iterator_to_array($overlay->children()));
    }

    #[Test]
    public function aChildItDoesNotHoldIsNotTakenIn(): void
    {
        $filled = PositionedOverlay::at(5, 3)->withContent(Text::new('old'));
        $empty = PositionedOverlay::at(5, 3);

        self::assertSame($filled, $filled->withChildAt(1, Text::new('new')));
        self::assertSame($empty, $empty->withChildAt(0, Text::new('new')));
        self::assertSame($empty, $empty->withChildAt(1, Text::new('new')));
    }

    #[Test]
    public function aFieldInsideItShowsItsCaretWhileTheKeyboardIsOnIt(): void
    {
        $context = RenderContext::unfocused(Theme::dark());
        $overlay = PositionedOverlay::at(5, 3)->withContent(TextInput::new());
        $frame = new Frame(20, 10);

        $context->focusOnChild(0, static fn () => $overlay->render($frame, Rect::fromSize(20, 10), $context));

        $caret = $frame->cursorPosition();
        self::assertNotNull($caret);
        self::assertSame([5, 3], [$caret->x, $caret->y]);
    }

    #[Test]
    public function aFieldInsideItShowsNoCaretWhileTheKeyboardIsOnTheOverlayItself(): void
    {
        $context = RenderContext::unfocused(Theme::dark());
        $overlay = PositionedOverlay::at(5, 3)->withContent(TextInput::new());
        $frame = new Frame(20, 10);

        $context->focusHere(static fn () => $overlay->render($frame, Rect::fromSize(20, 10), $context));

        self::assertNull($frame->cursorPosition());
    }

    private static function filling(Constraint $rows): Paragraph
    {
        return Paragraph::fromText('Hi')->withSizing(Sizing::of(Constraint::flex(), $rows));
    }
}
