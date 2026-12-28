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
use Elmphant\Tui\Tests\Support\TestMessage;
use Elmphant\Tui\Widget\Alignment;
use Elmphant\Tui\Widget\Bar\Header;
use Elmphant\Tui\Widget\Field\Button;
use Elmphant\Tui\Widget\Field\TextInput;
use Elmphant\Tui\Widget\Prose\Text;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class HeaderSlotPlacementTest extends TestCase
{
    #[Test]
    public function aRightSlotAloneIsItsOnlyChild(): void
    {
        $right = Text::new('RIGHT');

        self::assertSame([$right], Header::new()->withRight($right)->children());
    }

    #[Test]
    public function theThreeSlotsArePlacedAtTheLeftEdgeTheMiddleAndTheRightEdge(): void
    {
        $left = Text::new('LEFT');
        $center = Text::new('MID');
        $right = Text::new('RIGHT');
        $header = Header::new()->withLeft($left)->withCenter($center)->withRight($right);

        self::assertEquals(
            [
                [$left, new Rect(0, 0, 4, 1)],
                [$center, new Rect(13, 0, 3, 1)],
                [$right, new Rect(25, 0, 5, 1)],
            ],
            $header->placedChildren(Rect::fromSize(30, 1)),
        );
    }

    #[Test]
    public function aRightSlotWithNoFormThatFitsBesideTheLeftOneIsPlacedNowhere(): void
    {
        $left = Text::new('project-name');
        $header = Header::new()->withLeft($left)->withRight(Text::new('PHP 8.2.32 composer 2.8'));

        self::assertEquals([[$left, new Rect(0, 0, 12, 1)]], $header->placedChildren(Rect::fromSize(30, 1)));
    }

    #[Test]
    public function nothingIsPlacedInAnAreaWithoutACell(): void
    {
        $header = Header::new()->withLeft(Text::new('LEFT'))->withRight(Text::new('RIGHT'));

        self::assertSame([], $header->placedChildren(Rect::fromSize(0, 1)));
    }

    #[Test]
    public function aClickWhereARightSlotWouldBeNeverPressesOneThatHasGivenWay(): void
    {
        $header = Header::new()
            ->withLeft(Text::new('project-name'))
            ->withRight(Button::new('Deploy the release', new TestMessage('deploy')));
        $area = Rect::fromSize(30, 1);

        $pressed = $header->update(UserInput::press(20, 0), $area)->model;
        self::assertInstanceOf(Header::class, $pressed);

        self::assertNull($pressed->update(UserInput::release(20, 0), $area)->command);
    }

    #[Test]
    public function aLeftSlotAndACenterSlotTogetherLeaveNoPlaceForTheTitle(): void
    {
        $header = Header::new('SKYLINE')->withLeft(Text::new('branch'))->withCenter(Text::new('status'));

        self::assertSame('branch           status', rtrim(self::drawn($header, 40, 1)->lineAt(0)));
    }

    #[Test]
    public function aRightSlotThatFitsExactlyTwoCellsFromTheLeftOneKeepsItsLongForm(): void
    {
        $header = Header::new()->withLeft(Text::new('LEFT'))->withRight(Text::new('FOURTEEN-CELLS'), Text::new('R'));

        self::assertSame('LEFT  FOURTEEN-CELLS', self::drawn($header, 20, 1)->lineAt(0));
    }

    #[Test]
    public function aRightSlotOneCellTooWideBesideTheLeftOneFallsBackToItsShorterForm(): void
    {
        $header = Header::new()->withLeft(Text::new('LEFT'))->withRight(Text::new('FIFTEEN-CELLS!!'), Text::new('R'));

        self::assertSame('LEFT               R', self::drawn($header, 20, 1)->lineAt(0));
    }

    #[Test]
    public function aRightSlotAsWideAsTheBarIsDrawnWholeBesideALeftOneWithNothingToShow(): void
    {
        $header = Header::new()->withLeft(Text::new(''))->withRight(Text::new('RIGHT-SIDE'), Text::new('R'));

        self::assertSame('RIGHT-SIDE', self::drawn($header, 10, 1)->lineAt(0));
    }

    #[Test]
    public function aRightSlotOneCellWiderThanTheBarFallsBackToItsShorterForm(): void
    {
        $header = Header::new()->withLeft(Text::new(''))->withRight(Text::new('RIGHT-SIDE!'), Text::new('R'));

        self::assertSame('         R', self::drawn($header, 10, 1)->lineAt(0));
    }

    #[Test]
    public function paddingThatTakesEveryRowLeavesNoRowForTheTitle(): void
    {
        $screen = self::drawn(Header::new('TITLE')->withPadding(Spacing::vertical(1)), 20, 2);

        self::assertSame(str_repeat(' ', 20), $screen->lineAt(0));
        self::assertSame(str_repeat(' ', 20), $screen->lineAt(1));
    }

    #[Test]
    public function paddingThatTakesEveryColumnKeepsAKeyFromTheMarkedSlot(): void
    {
        $header = Header::new()
            ->withRight(TextInput::new())
            ->withMarkedSlot(Alignment::Right)
            ->withPadding(Spacing::horizontal(5));

        self::assertSame($header, $header->update(UserInput::key('a'), Rect::fromSize(10, 1))->model);
    }

    private static function drawn(Header $header, int $width, int $height): ScreenBuffer
    {
        $frame = new Frame($width, $height);
        $header->render($frame, Rect::fromSize($width, $height), RenderContext::unfocused(Theme::dark()));

        return ScreenBuffer::fromFrame($frame);
    }
}
