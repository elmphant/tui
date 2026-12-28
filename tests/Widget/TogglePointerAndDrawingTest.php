<?php

declare(strict_types=1);

namespace Elmphant\Tui\Tests\Widget;

use Elmphant\Tui\Layout\Rect;
use Elmphant\Tui\Rendering\Context\RenderContext;
use Elmphant\Tui\Rendering\Frame;
use Elmphant\Tui\Rendering\Theme;
use Elmphant\Tui\Testing\ScreenBuffer;
use Elmphant\Tui\Testing\UserInput;
use Elmphant\Tui\Tests\Support\TestMessage;
use Elmphant\Tui\Widget\Choice\Toggle;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class TogglePointerAndDrawingTest extends TestCase
{
    /**
     * @return iterable<string, array{bool, int, bool}>
     */
    public static function pressesAndTheAnswerAfterThem(): iterable
    {
        yield 'the last letter of the left label picks it' => [false, 4, true];
        yield 'the first cell of the separator leaves no as it is' => [false, 5, false];
        yield 'the last cell of the separator leaves no as it is' => [false, 7, false];
        yield 'the first cell of the separator leaves yes as it is' => [true, 5, true];
        yield 'the last cell of the separator leaves yes as it is' => [true, 7, true];
        yield 'the mark of the right label picks it' => [true, 8, false];
    }

    #[Test]
    #[DataProvider('pressesAndTheAnswerAfterThem')]
    public function aPressPicksTheLabelUnderItAndTheSeparatorPicksNeither(bool $isOn, int $column, bool $expected): void
    {
        $toggle = Toggle::new()->withOn($isOn)->update(UserInput::press($column, 0), new Rect(0, 0, 20, 1))->model;

        self::assertInstanceOf(Toggle::class, $toggle);
        self::assertSame($expected, $toggle->isOn());
    }

    #[Test]
    public function aPressIsMeasuredFromWhereTheToggleIsDrawn(): void
    {
        $toggle = Toggle::new()->update(UserInput::press(10, 0), new Rect(10, 0, 20, 1))->model;

        self::assertInstanceOf(Toggle::class, $toggle);
        self::assertTrue($toggle->isOn());
    }

    #[Test]
    public function lettingGoOfTheButtonOverALabelPicksNothing(): void
    {
        $toggle = Toggle::new()->update(UserInput::release(1, 0), new Rect(0, 0, 20, 1))->model;

        self::assertInstanceOf(Toggle::class, $toggle);
        self::assertFalse($toggle->isOn());
    }

    #[Test]
    public function aSubmittingToggleAnswersNothingForAPress(): void
    {
        self::assertNull(Toggle::new()->withSubmit()->outcomeOf(UserInput::press(1, 0), new Rect(0, 0, 20, 1)));
    }

    #[Test]
    public function aSubmittingToggleWithoutAMessageSendsNothingOnEnter(): void
    {
        $result = Toggle::new()->withSubmit()->update(UserInput::key('enter'), new Rect(0, 0, 20, 1));

        self::assertNull($result->command);
    }

    #[Test]
    public function aSubmittingToggleSendsItsMessageForNoOtherKey(): void
    {
        $result = Toggle::new()->withSubmit(new TestMessage('sent'))->update(UserInput::key('x'), new Rect(0, 0, 20, 1));

        self::assertNull($result->command);
    }

    #[Test]
    public function aLabelOfNothingButSpacesIsRefusedOnTheLeftToo(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Toggle::new('  ', 'No');
    }

    #[Test]
    public function theLetterOfALabelIsItsFirstAfterAnySpaces(): void
    {
        $toggle = Toggle::new(' Yes', 'No')->update(UserInput::key('y'), new Rect(0, 0, 20, 1))->model;

        self::assertInstanceOf(Toggle::class, $toggle);
        self::assertTrue($toggle->isOn());
    }

    #[Test]
    public function theFirstAndTheLastLetterOfTheAlphabetPickTheirLabels(): void
    {
        $area = new Rect(0, 0, 20, 1);

        $always = Toggle::new('Always', 'Zero')->update(UserInput::key('a'), $area)->model;
        self::assertInstanceOf(Toggle::class, $always);
        self::assertTrue($always->isOn());

        $zero = $always->update(UserInput::key('z'), $area)->model;
        self::assertInstanceOf(Toggle::class, $zero);
        self::assertFalse($zero->isOn());
    }

    #[Test]
    public function itAsksForOneRow(): void
    {
        self::assertSame(1, Toggle::new()->sizing()->rows->min);
        self::assertSame(1, Toggle::new()->sizing()->rows->max);
    }

    #[Test]
    public function anAreaNarrowerThanTheLabelsCutsThemAtItsEdge(): void
    {
        $frame = new Frame(14, 1);

        Toggle::new()->withOn(true)->render($frame, new Rect(1, 0, 7, 1), RenderContext::unfocused(Theme::dark()));

        self::assertSame(' ● Yes /      ', ScreenBuffer::fromFrame($frame)->lineAt(0));
    }

    #[Test]
    public function anAreaWithoutARowDrawsNothing(): void
    {
        $frame = new Frame(14, 1);

        Toggle::new()->render($frame, new Rect(0, 0, 14, 0), RenderContext::unfocused(Theme::dark()));

        self::assertSame('              ', ScreenBuffer::fromFrame($frame)->lineAt(0));
    }
}
