<?php

declare(strict_types=1);

namespace Elmphant\Tui\Tests\Widget;

use Elmphant\Tui\Layout\Rect;
use Elmphant\Tui\Rendering\Context\RenderContext;
use Elmphant\Tui\Rendering\Frame;
use Elmphant\Tui\Rendering\Theme;
use Elmphant\Tui\Testing\ScreenBuffer;
use Elmphant\Tui\Testing\WidgetHarness;
use Elmphant\Tui\Widget\Prose\Text;
use Elmphant\Tui\Widget\Structure\TabBar;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class TabBarOneRowStripAndFrameTest extends TestCase
{
    #[Test]
    public function aBorderedBarJoinsItsActiveTabToThePageAndStaysInsideItsArea(): void
    {
        $screen = self::drawn(self::pages()->withActiveTab(1), new Rect(2, 1, 30, 7), 36, 9, RenderContext::unfocused(Theme::dark()));

        self::assertSame(
            implode("\n", [
                '',
                '         ╭─────╮',
                '    One  │ Two │  Three',
                '  ╭──────╯     ╰───────────────╮',
                '  │second page                 │',
                '  │                            │',
                '  │                            │',
                '  ╰────────────────────────────╯',
                '',
            ]),
            $screen->plainText(),
        );
    }

    #[Test]
    public function aFocusedOneRowStripPadsItsActiveTabInTheCursorStyleAndNamesItsKeys(): void
    {
        $theme = Theme::dark();

        $screen = self::drawn(self::pages()->withBorder(false), new Rect(0, 0, 40, 3), 40, 3, RenderContext::focused($theme));

        self::assertSame('  One    Two    Three    ← → to switch', rtrim($screen->lineAt(0)));
        self::assertEquals($theme->cursorStyle, $screen->styleAt(1, 0));
        self::assertEquals($theme->cursorStyle, $screen->styleAt(5, 0));
        self::assertEquals($theme->dim, $screen->styleAt(9, 0));
    }

    #[Test]
    public function anUnfocusedOneRowStripDrawsItsActiveTabInTheSelectedStyle(): void
    {
        $theme = Theme::dark();

        $screen = self::drawn(self::pages()->withBorder(false)->withActiveTab(1), new Rect(0, 0, 40, 3), 40, 3, RenderContext::unfocused($theme));

        self::assertSame('  One    Two    Three', rtrim($screen->lineAt(0)));
        self::assertEquals($theme->selectedStyle, $screen->styleAt(9, 0));
        self::assertEquals($theme->dim, $screen->styleAt(2, 0));
    }

    #[Test]
    public function aOneRowStripMarksTheTabsItHasNoRoomForAfterTheLastItDraws(): void
    {
        $screen = self::drawn(self::pages()->withBorder(false), new Rect(0, 0, 20, 2), 20, 2, RenderContext::unfocused(Theme::dark()));

        self::assertSame('  One    Two  ›', rtrim($screen->lineAt(0)));
    }

    #[Test]
    public function aOneRowStripMarksTheTabsItHasNoRoomForBeforeTheFirstItDraws(): void
    {
        $screen = self::drawn(self::pages()->withBorder(false)->withActiveTab(2), new Rect(0, 0, 20, 2), 20, 2, RenderContext::unfocused(Theme::dark()));

        self::assertSame('‹  Two    Three', rtrim($screen->lineAt(0)));
    }

    #[Test]
    public function aClickOnThePageRightBelowAOneRowStripSwitchesNoTab(): void
    {
        $harness = WidgetHarness::for(self::pages()->withBorder(false), width: 30, height: 4);

        self::assertSame(0, $harness->clickAt(9, 1)->widget()->activeTab());
        self::assertSame(1, $harness->clickAt(9, 0)->widget()->activeTab());
    }

    #[Test]
    public function aBarWithoutABorderShowsItsTabsInASingleRow(): void
    {
        $screen = self::drawn(self::pages()->withBorder(false), new Rect(0, 0, 30, 1), 30, 1, RenderContext::unfocused(Theme::dark()));

        self::assertSame('  One    Two    Three', rtrim($screen->lineAt(0)));
    }

    #[Test]
    public function aBarWithoutABorderDrawsNothingInAnAreaWithoutRows(): void
    {
        $screen = self::drawn(self::pages()->withBorder(false), new Rect(0, 1, 30, 0), 30, 3, RenderContext::unfocused(Theme::dark()));

        self::assertSame("\n\n", $screen->plainText());
    }

    #[Test]
    public function aBarWithoutABorderStillDrawsItsPageInOneColumn(): void
    {
        $screen = self::drawn(self::pages()->withBorder(false), new Rect(0, 0, 1, 2), 1, 2, RenderContext::unfocused(Theme::dark()));

        self::assertSame('f', $screen->lineAt(1));
    }

    #[Test]
    public function aBorderAskedForWithoutSayingWhichIsDrawn(): void
    {
        $screen = WidgetHarness::for(self::pages()->withBorder(false)->withBorder(), width: 30, height: 7)->screen();

        self::assertSame(1, $screen->rowOf('One'));
        self::assertSame(3, $screen->rowOf('first page'));
    }

    #[Test]
    public function aBarWithoutTabsKeepsToItsFirstPlace(): void
    {
        self::assertSame(0, TabBar::new()->withActiveTab(2)->activeTab());
    }

    private static function pages(): TabBar
    {
        return TabBar::new()
            ->add('One', Text::new('first page'))
            ->add('Two', Text::new('second page'))
            ->add('Three', Text::new('third page'));
    }

    private static function drawn(TabBar $bar, Rect $area, int $width, int $height, RenderContext $context): ScreenBuffer
    {
        $frame = new Frame($width, $height);
        $bar->render($frame, $area, $context);

        return ScreenBuffer::fromFrame($frame);
    }
}
