<?php

declare(strict_types=1);

namespace Elmphant\Tui\Tests\Widget;

use Elmphant\Tui\Core\Message;
use Elmphant\Tui\Input\Presets\VimMode;
use Elmphant\Tui\Layout\Rect;
use Elmphant\Tui\Rendering\Context\RenderContext;
use Elmphant\Tui\Rendering\Frame;
use Elmphant\Tui\Rendering\Theme;
use Elmphant\Tui\Testing\ScreenBuffer;
use Elmphant\Tui\Testing\UserInput;
use Elmphant\Tui\Widget\Filter\FilterableCheckboxGroup;
use Elmphant\Tui\Widget\ValueItCannotHold;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class FilterableCheckboxGroupTicksTest extends TestCase
{
    #[Test]
    public function aQueryFromTheHostPutsTheCursorOnTheFirstMatch(): void
    {
        $group = self::after(FilterableCheckboxGroup::new(['alpha', 'beta', 'gamma']), UserInput::key('down'))->withQuery('a');

        self::assertSame(['alpha'], self::after($group, UserInput::key('enter'))->checkedValues());
    }

    #[Test]
    public function newOptionsPutTheCursorOnTheFirstOfThem(): void
    {
        $group = self::after(FilterableCheckboxGroup::new(['alpha', 'beta']), UserInput::key('down'))->withOptions(['one', 'two']);

        self::assertSame(['one'], self::after($group, UserInput::key('enter'))->checkedValues());
    }

    #[Test]
    public function newOptionsThatReadAlikeAreRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        FilterableCheckboxGroup::new(['alpha'])->withOptions(['beta', 'beta']);
    }

    #[Test]
    public function aTickLeavesWithItsOptionAndAnOptionThatComesBackStartsUnticked(): void
    {
        $group = FilterableCheckboxGroup::new(['alpha', 'beta'])
            ->withCheckedValues(['alpha', 'beta'])
            ->withOptions(['beta'])
            ->withOptions(['alpha', 'beta']);

        self::assertSame(['beta'], $group->checkedValues());
    }

    #[Test]
    public function onlyValuesThatAreOptionsAreTicked(): void
    {
        $group = FilterableCheckboxGroup::new(['alpha'])
            ->withCheckedValues(['alpha', 'beta'])
            ->withOptions(['alpha', 'beta']);

        self::assertSame(['alpha'], $group->checkedValues());
    }

    #[Test]
    public function aValueTicksItsOptionsInTheOrderTheyAreListed(): void
    {
        $group = FilterableCheckboxGroup::new(['alpha', 'beta', 'gamma'])->withValue(['gamma', 'alpha']);

        self::assertSame(['alpha', 'gamma'], $group->value());
    }

    #[Test]
    public function aValueOfNothingClearsEveryTick(): void
    {
        $group = FilterableCheckboxGroup::new(['alpha', 'beta'])->withCheckedValues(['alpha'])->withValue(null);

        self::assertSame([], $group->value());
    }

    /**
     * @return iterable<string, array{string|bool}>
     */
    public static function valuesThatAreNotAListOfOptions(): iterable
    {
        yield 'one option as a string' => ['alpha'];
        yield 'an empty string' => [''];
        yield 'true' => [true];
        yield 'false' => [false];
    }

    #[Test]
    #[DataProvider('valuesThatAreNotAListOfOptions')]
    public function aValueThatIsNotAListIsRefused(string|bool $value): void
    {
        $this->expectException(ValueItCannotHold::class);

        FilterableCheckboxGroup::new(['alpha', 'beta'])->withValue($value);
    }

    #[Test]
    public function activatingATickedOptionUnticksItAndLeavesTheOthers(): void
    {
        $group = FilterableCheckboxGroup::new(['alpha', 'beta', 'gamma'])->withCheckedValues(['alpha', 'beta', 'gamma']);

        self::assertSame(['alpha', 'gamma'], $group->activated('beta')->checkedValues());
    }

    #[Test]
    public function activatingWhatIsNotAnOptionAnswersTheSameGroup(): void
    {
        $group = FilterableCheckboxGroup::new(['alpha', 'beta']);

        self::assertSame($group, $group->activated('gamma'));
    }

    #[Test]
    public function aLetterTypedWhileTheBoxesHoldTheKeysFiltersNothing(): void
    {
        $group = FilterableCheckboxGroup::new(['alpha', 'beta'])->withGlobalKeybindings(VimMode::keybindings());

        self::assertSame('', self::after($group, UserInput::key('x'))->query());
    }

    #[Test]
    public function oneRowIsEnoughForTheField(): void
    {
        self::assertSame('Filter…             ', self::drawn(FilterableCheckboxGroup::new(['alpha']), new Rect(0, 0, 20, 1))->lineAt(0));
    }

    #[Test]
    public function oneColumnStillDrawsTheStartOfEachRow(): void
    {
        $screen = self::drawn(FilterableCheckboxGroup::new(['alpha']), new Rect(0, 0, 1, 3));

        self::assertSame(['F ', '  ', '[ '], [$screen->textAt(0, 0, 2), $screen->textAt(0, 1, 2), $screen->textAt(0, 2, 2)]);
    }

    /**
     * @return iterable<string, array{Rect}>
     */
    public static function areasWithNoRoom(): iterable
    {
        yield 'no rows' => [new Rect(0, 0, 20, 0)];
        yield 'no columns' => [new Rect(0, 0, 0, 3)];
    }

    #[Test]
    #[DataProvider('areasWithNoRoom')]
    public function anAreaWithNoRoomDrawsNothing(Rect $area): void
    {
        self::assertSame('', trim(self::drawn(FilterableCheckboxGroup::new(['alpha']), $area)->plainText()));
    }

    private static function after(FilterableCheckboxGroup $group, Message ...$messages): FilterableCheckboxGroup
    {
        foreach ($messages as $message) {
            $updated = $group->update($message, new Rect(0, 0, 30, 8))->model;
            self::assertInstanceOf(FilterableCheckboxGroup::class, $updated);
            $group = $updated;
        }

        return $group;
    }

    private static function drawn(FilterableCheckboxGroup $group, Rect $area): ScreenBuffer
    {
        $frame = new Frame(20, 3);
        $group->render($frame, $area, RenderContext::unfocused(Theme::dark()));

        return ScreenBuffer::fromFrame($frame);
    }
}
