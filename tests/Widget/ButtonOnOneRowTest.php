<?php

declare(strict_types=1);

namespace Elmphant\Tui\Tests\Widget;

use Elmphant\Tui\Layout\Rect;
use Elmphant\Tui\Message\Pressed;
use Elmphant\Tui\Rendering\AnsiColor;
use Elmphant\Tui\Rendering\Attr;
use Elmphant\Tui\Rendering\Color;
use Elmphant\Tui\Rendering\Context\RenderContext;
use Elmphant\Tui\Rendering\Frame;
use Elmphant\Tui\Rendering\Style;
use Elmphant\Tui\Rendering\Theme;
use Elmphant\Tui\Testing\ScreenBuffer;
use Elmphant\Tui\Testing\UserInput;
use Elmphant\Tui\Tests\Support\TestMessage;
use Elmphant\Tui\Widget\Field\Button;
use Elmphant\Tui\Widget\Field\ButtonTone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ButtonOnOneRowTest extends TestCase
{
    #[Test]
    public function aBorderTakenAwayAndGivenBackAsksForThreeRows(): void
    {
        $button = Button::new('Run')->withBorder(false)->withBorder();

        self::assertSame(3, $button->sizing()->rows->max);
    }

    #[Test]
    public function aLabelWiderThanTheRowIsCutToWhatTheBracketsLeave(): void
    {
        $screen = self::drawn(Button::new('Elimination'), new Rect(0, 0, 8, 1), RenderContext::unfocused(Theme::dark()), 8);

        self::assertSame('[ Elim ]', $screen->lineAt(0));
    }

    /**
     * @return iterable<string, array{Button, int, int}>
     */
    public static function heightsAndTheRowTheLabelLandsOn(): iterable
    {
        yield 'a bordered button in two rows' => [Button::new('Run'), 2, 0];
        yield 'a button without a border in three rows' => [Button::new('Run')->withBorder(false), 3, 1];
        yield 'a button without a border in five rows' => [Button::new('Run')->withBorder(false), 5, 2];
    }

    #[Test]
    #[DataProvider('heightsAndTheRowTheLabelLandsOn')]
    public function theOneRowIsTheMiddleOfTheAreaRoundedUp(Button $button, int $height, int $row): void
    {
        $screen = self::drawn($button, new Rect(0, 0, 9, $height), RenderContext::unfocused(Theme::dark()), 9, $height);

        self::assertSame($row, $screen->rowOf('[ Run ]'));
    }

    #[Test]
    public function anIdleButtonDrawsItsLabelInTheBaseInkWithNothingBehindIt(): void
    {
        $screen = self::drawn(Button::new('Run'), new Rect(0, 0, 9, 1), RenderContext::unfocused(Theme::dark()));

        self::assertEquals(new Style(foreground: Color::hex('ABB2BF')), $screen->styleAt(3, 0));
    }

    #[Test]
    public function aDisabledButtonDrawsItsLabelDimEvenWithTheKeyboardOnIt(): void
    {
        $screen = self::drawn(Button::new('Run')->withDisabled(), new Rect(0, 0, 9, 1), RenderContext::focused(Theme::dark()));

        self::assertEquals(new Style(foreground: Color::hex('5C6370')), $screen->styleAt(3, 0));
    }

    #[Test]
    public function aFocusedPrimaryButtonFillsItsLabelWithTheAccentAndWritesInBlack(): void
    {
        $screen = self::drawn(
            Button::new('Run')->withTone(ButtonTone::Primary),
            new Rect(0, 0, 9, 1),
            RenderContext::focused(Theme::dark()),
        );

        self::assertEquals(
            new Style(foreground: Color::ansi(AnsiColor::Black), background: Color::hex('61AFEF')),
            $screen->styleAt(3, 0),
        );
    }

    #[Test]
    public function theBracketsAreBoldOnlyWhileTheKeyboardIsOnTheButton(): void
    {
        $area = new Rect(0, 0, 9, 1);

        $focused = self::drawn(Button::new('Run'), $area, RenderContext::focused(Theme::dark()));
        $idle = self::drawn(Button::new('Run'), $area, RenderContext::unfocused(Theme::dark()));

        self::assertSame(Attr::BOLD, $focused->styleAt(1, 0)->attributes);
        self::assertSame(Attr::BOLD, $focused->styleAt(7, 0)->attributes);
        self::assertSame(0, $idle->styleAt(1, 0)->attributes);
        self::assertSame(0, $idle->styleAt(7, 0)->attributes);
    }

    #[Test]
    public function theLabelIsBoldOnlyWhileTheButtonIsHeldDown(): void
    {
        $area = new Rect(0, 0, 9, 1);

        $held = self::drawn(self::heldDown(Button::new('Run'), $area), $area, RenderContext::focused(Theme::dark()));
        $focused = self::drawn(Button::new('Run'), $area, RenderContext::focused(Theme::dark()));

        self::assertSame(Attr::BOLD, $held->styleAt(3, 0)->attributes);
        self::assertSame(0, $focused->styleAt(3, 0)->attributes);
    }

    #[Test]
    public function aRaisedButtonDrawsNothingOutsideItsArea(): void
    {
        $screen = self::drawn(
            Button::new('Run'),
            new Rect(1, 1, 11, 3),
            RenderContext::unfocused(Theme::dark()->withRaisedButtons()),
            15,
            6,
        );

        self::assertSame(
            [
                '               ',
                ' ┌─────────┒   ',
                ' │   Run   ┃   ',
                ' ┕━━━━━━━━━┛   ',
                '               ',
                '               ',
            ],
            array_map($screen->lineAt(...), range(0, 5)),
        );
    }

    #[Test]
    public function aRaisedButtonMixesItsBorderThreeTenthsTowardsWhiteAndTowardsBlack(): void
    {
        $theme = Theme::dark()->withBorderStyle(new Style(foreground: Color::rgb(6, 6, 6)))->withRaisedButtons();

        $screen = self::drawn(Button::new('Run'), new Rect(0, 0, 11, 3), RenderContext::unfocused($theme), 11, 3);

        self::assertEquals(Color::rgb(81, 81, 81), $screen->styleAt(0, 0)->foreground);
        self::assertEquals(Color::rgb(4, 4, 4), $screen->styleAt(10, 2)->foreground);
    }

    #[Test]
    public function disablingAButtonHeldDownLetsItGoWithTheNextMessage(): void
    {
        $area = new Rect(0, 0, 9, 1);
        $disabled = self::heldDown(Button::new('Run'), $area)->withDisabled();

        $after = $disabled->update(UserInput::key('x'), $area)->model;

        self::assertInstanceOf(Button::class, $after);
        self::assertFalse($after->isArmed());
    }

    #[Test]
    public function aDisabledButtonIsNotHeldDownByAPress(): void
    {
        $area = new Rect(0, 0, 9, 1);

        $after = Button::new('Run')->withDisabled()->update(UserInput::press(3, 0), $area)->model;

        self::assertInstanceOf(Button::class, $after);
        self::assertFalse($after->isArmed());
    }

    #[Test]
    public function lettingGoOverAButtonHeldDownAnswersPressed(): void
    {
        $area = new Rect(0, 0, 9, 1);
        $release = UserInput::release(3, 0);

        self::assertEquals(new Pressed($release), self::heldDown(Button::new('Run'), $area)->outcomeOf($release, $area));
    }

    #[Test]
    public function lettingGoAwayFromAButtonHeldDownAnswersNothing(): void
    {
        $area = new Rect(0, 0, 9, 1);

        self::assertNull(self::heldDown(Button::new('Run'), $area)->outcomeOf(UserInput::release(3, 4), $area));
    }

    #[Test]
    public function aSecondPressOnAButtonHeldDownAnswersNothing(): void
    {
        $area = new Rect(0, 0, 9, 1);

        self::assertNull(self::heldDown(Button::new('Run'), $area)->outcomeOf(UserInput::press(3, 0), $area));
    }

    #[Test]
    public function aPressOrAReleaseOnAnIdleButtonAnswersNothing(): void
    {
        $area = new Rect(0, 0, 9, 1);
        $button = Button::new('Run');

        self::assertNull($button->outcomeOf(UserInput::press(3, 0), $area));
        self::assertNull($button->outcomeOf(UserInput::release(3, 0), $area));
    }

    #[Test]
    public function aMessageThatIsNeitherAKeyNorThePointerAnswersNothing(): void
    {
        $area = new Rect(0, 0, 9, 1);

        self::assertNull(Button::new('Run')->outcomeOf(UserInput::paste('Run'), $area));
        self::assertNull(Button::new('Run')->outcomeOf(new TestMessage('run'), $area));
    }

    private static function heldDown(Button $button, Rect $area): Button
    {
        $held = $button->update(UserInput::press($area->x + 1, $area->y), $area)->model;
        self::assertInstanceOf(Button::class, $held);
        self::assertTrue($held->isArmed());

        return $held;
    }

    private static function drawn(Button $button, Rect $area, RenderContext $context, int $width = 9, int $height = 1): ScreenBuffer
    {
        $frame = new Frame(max($width, $area->right()), max($height, $area->bottom()));
        $button->render($frame, $area, $context);

        return ScreenBuffer::fromFrame($frame);
    }
}
