<?php

declare(strict_types=1);

namespace Elmphant\Tui\Tests\Widget;

use Elmphant\Tui\Layout\Rect;
use Elmphant\Tui\Layout\Spacing;
use Elmphant\Tui\Rendering\Context\RenderContext;
use Elmphant\Tui\Rendering\Frame;
use Elmphant\Tui\Rendering\Theme;
use Elmphant\Tui\Testing\ScreenBuffer;
use Elmphant\Tui\Testing\UserInput;
use Elmphant\Tui\Widget\Alignment;
use Elmphant\Tui\Widget\Bar\Footer;
use Elmphant\Tui\Widget\Bar\StatusBar;
use Elmphant\Tui\Widget\Field\TextInput;
use Elmphant\Tui\Widget\Prose\Text;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class FooterSlotPlacementTest extends TestCase
{
    #[Test]
    public function theThreeSlotsArePlacedAtTheLeftEdgeTheMiddleAndTheRightEdge(): void
    {
        $left = Text::new('LEFT');
        $center = Text::new('MID');
        $right = Text::new('RIGHT');
        $footer = Footer::new()->withLeft($left)->withCenter($center)->withRight($right);

        self::assertEquals(
            [
                [$left, new Rect(0, 0, 4, 1)],
                [$center, new Rect(13, 0, 3, 1)],
                [$right, new Rect(25, 0, 5, 1)],
            ],
            $footer->placedChildren(Rect::fromSize(30, 1)),
        );
    }

    #[Test]
    public function aLeftSlotOfFixedWidthIsPlacedAsWideAsItsText(): void
    {
        $left = Text::new('LEFT');
        $right = Text::new('RIGHT');
        $footer = Footer::new()->withLeft($left)->withRight($right);

        self::assertEquals(
            [[$left, new Rect(0, 0, 4, 1)], [$right, new Rect(25, 0, 5, 1)]],
            $footer->placedChildren(Rect::fromSize(30, 1)),
        );
    }

    #[Test]
    public function aGrowingLeftSlotReachesUpToTwoCellsBeforeTheRightOne(): void
    {
        $left = StatusBar::new('left side');
        $right = Text::new('RIGHT');
        $footer = Footer::new()->withLeft($left)->withRight($right);

        self::assertEquals(
            [[$left, new Rect(5, 2, 23, 1)], [$right, new Rect(30, 2, 5, 1)]],
            $footer->placedChildren(new Rect(5, 2, 30, 1)),
        );
    }

    #[Test]
    public function aGrowingLeftSlotBesideACenterStaysAsWideAsItsText(): void
    {
        $left = StatusBar::new('left side');
        $center = Text::new('MID');
        $footer = Footer::new()->withLeft($left)->withCenter($center);

        self::assertEquals(
            [[$left, new Rect(0, 0, 10, 1)], [$center, new Rect(13, 0, 3, 1)]],
            $footer->placedChildren(Rect::fromSize(30, 1)),
        );
    }

    #[Test]
    public function aGrowingLeftSlotIsPlacedInTheSingleCellTheRightOneLeaves(): void
    {
        $left = StatusBar::new('');
        $right = Text::new('SEVENTH');
        $footer = Footer::new()->withLeft($left)->withRight($right);

        self::assertEquals(
            [[$left, new Rect(0, 0, 1, 1)], [$right, new Rect(3, 0, 7, 1)]],
            $footer->placedChildren(Rect::fromSize(10, 1)),
        );
    }

    #[Test]
    public function aLeftSlotWithNothingToShowIsNotPlaced(): void
    {
        $right = Text::new('RIGHT');
        $footer = Footer::new()->withLeft(Text::new(''))->withRight($right);

        self::assertEquals([[$right, new Rect(25, 0, 5, 1)]], $footer->placedChildren(Rect::fromSize(30, 1)));
    }

    #[Test]
    public function nothingIsPlacedInAnAreaWithoutACell(): void
    {
        $footer = Footer::new()->withLeft(Text::new('LEFT'))->withRight(Text::new('RIGHT'));

        self::assertSame([], $footer->placedChildren(Rect::fromSize(0, 1)));
        self::assertNull($footer->rightSlotArea(Rect::fromSize(0, 1)));
    }

    #[Test]
    public function aRightSlotAsWideAsTheBarIsDrawnWholeBesideAnEmptyGrowingLeftOne(): void
    {
        $footer = Footer::new()->withLeft(StatusBar::new(''))->withRight(Text::new('RIGHT-SIDE'), Text::new('R'));

        self::assertSame('RIGHT-SIDE', self::drawn($footer, 10, 1)->lineAt(0));
    }

    #[Test]
    public function aRightSlotOneCellWiderThanTheBarFallsBackToItsShorterForm(): void
    {
        $footer = Footer::new()->withLeft(StatusBar::new(''))->withRight(Text::new('RIGHT-SIDE!'), Text::new('R'));

        self::assertSame('         R', self::drawn($footer, 10, 1)->lineAt(0));
    }

    #[Test]
    public function paddingThatTakesEveryRowLeavesNoRowForTheSlots(): void
    {
        $footer = Footer::new()->withLeft(Text::new('LEFT'))->withPadding(Spacing::vertical(1));

        $screen = self::drawn($footer, 20, 2);

        self::assertSame(str_repeat(' ', 20), $screen->lineAt(0));
        self::assertSame(str_repeat(' ', 20), $screen->lineAt(1));
    }

    #[Test]
    public function paddingThatTakesEveryColumnKeepsAKeyFromTheMarkedSlot(): void
    {
        $footer = Footer::new()
            ->withRight(TextInput::new())
            ->withMarkedSlot(Alignment::Right)
            ->withPadding(Spacing::horizontal(5));

        self::assertSame($footer, $footer->update(UserInput::key('a'), Rect::fromSize(10, 1))->model);
    }

    private static function drawn(Footer $footer, int $width, int $height): ScreenBuffer
    {
        $frame = new Frame($width, $height);
        $footer->render($frame, Rect::fromSize($width, $height), RenderContext::unfocused(Theme::dark()));

        return ScreenBuffer::fromFrame($frame);
    }
}
