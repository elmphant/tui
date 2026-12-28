<?php

declare(strict_types=1);

namespace Elmphant\Tui\Tests\Widget;

use ArrayObject;
use Elmphant\Tui\Layout\Constraint;
use Elmphant\Tui\Layout\Rect;
use Elmphant\Tui\Layout\Sizing;
use Elmphant\Tui\Layout\Spacing;
use Elmphant\Tui\Rendering\BorderType;
use Elmphant\Tui\Rendering\Context\RenderContext;
use Elmphant\Tui\Rendering\Frame;
use Elmphant\Tui\Rendering\Theme;
use Elmphant\Tui\Testing\ScreenBuffer;
use Elmphant\Tui\Testing\UserInput;
use Elmphant\Tui\Widget\Prose\Paragraph;
use Elmphant\Tui\Widget\Prose\Text;
use Elmphant\Tui\Widget\Structure\Panel;
use Elmphant\Tui\Widget\Structure\PinnedRows;
use Elmphant\Tui\Widget\Widget;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PanelPinnedRowsAndPressesTest extends TestCase
{
    #[Test]
    public function followingAChildFollowsThatChildAlone(): void
    {
        $panel = self::rows(6)->withFollowChild(2);

        self::assertStringContainsString('row 2', self::drawn($panel, 20, 3)->lineAt(1));
    }

    #[Test]
    public function aPanelWithOneColumnForItsContentStillMeasuresItsRows(): void
    {
        self::assertSame(4, self::rows(2)->measureHeight(5));
    }

    #[Test]
    public function aPanelWithNoColumnForItsContentNeedsNoRows(): void
    {
        self::assertSame(0, self::rows(2)->measureHeight(4));
    }

    #[Test]
    #[DataProvider('cellsOffTheContent')]
    public function aPressOffThePanelsInsideMarksNothing(int $column, int $row): void
    {
        $pressed = self::rows(3)->update(UserInput::press($column, $row), Rect::fromSize(20, 8))->model;

        self::assertNull($pressed->marked());
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function cellsOffTheContent(): iterable
    {
        yield 'the top border' => [5, 0];
        yield 'the left border' => [0, 2];
        yield 'the right border' => [19, 2];
        yield 'the bottom border' => [5, 7];
        yield 'beside the panel' => [30, 3];
        yield 'below the panel' => [5, 12];
    }

    #[Test]
    public function verticalPaddingIsGivenUpWhenTheHeaderWouldLeaveTheRowsNone(): void
    {
        $panel = self::rows(1)
            ->withPadding(Spacing::all(1))
            ->withHeader(PinnedRows::of(Paragraph::fromText("one\ntwo")));

        self::assertEquals(new Rect(2, 3, 16, 2), $panel->contentArea(Rect::fromSize(20, 6)));
    }

    #[Test]
    public function anEmptyPanelGivesUpItsVerticalPaddingToAFooterThatNeedsTheRows(): void
    {
        $panel = Panel::new('Rows')
            ->withPadding(Spacing::all(1))
            ->withFooter(PinnedRows::of(Paragraph::fromText("one\ntwo")));

        self::assertEquals(new Rect(2, 2, 16, 2), $panel->footerArea(Rect::fromSize(20, 5)));
    }

    #[Test]
    public function anEmptyPanelGivesItsLastRowToTheRuleUnderItsHeader(): void
    {
        $panel = Panel::new('Rows')->withHeader(PinnedRows::of(Text::new('HEAD'))->withRule());

        $screen = self::drawn($panel, 20, 4);

        self::assertStringContainsString('HEAD', $screen->lineAt(1));
        self::assertSame('├' . str_repeat('─', 18) . '┤', $screen->lineAt(2));
    }

    #[Test]
    #[DataProvider('ruledBandsLeavingOneRow')]
    public function theRuleIsGivenUpBeforeTheLastRowOfContent(Panel $panel, Rect $expectedRows): void
    {
        self::assertEquals($expectedRows, $panel->contentArea(Rect::fromSize(20, 4)));
    }

    /**
     * @return iterable<string, array{Panel, Rect}>
     */
    public static function ruledBandsLeavingOneRow(): iterable
    {
        yield 'a header' => [
            self::rows(3)->withHeader(PinnedRows::of(Text::new('HEAD'))->withRule()),
            new Rect(2, 2, 16, 1),
        ];
        yield 'a footer' => [
            self::rows(3)->withFooter(PinnedRows::of(Text::new('RUN'))->withRule()),
            new Rect(2, 1, 16, 1),
        ];
    }

    #[Test]
    #[DataProvider('ruledBandsTakingEveryRow')]
    public function aBandThatTakesEveryRowLeavesNoneForTheRowsOrItsRule(Panel $panel, Rect $expectedRows): void
    {
        $screen = self::drawn($panel, 20, 4);

        self::assertEquals($expectedRows, $panel->contentArea(Rect::fromSize(20, 4)));
        self::assertStringContainsString('one', $screen->lineAt(1));
        self::assertStringContainsString('two', $screen->lineAt(2));
    }

    /**
     * @return iterable<string, array{Panel, Rect}>
     */
    public static function ruledBandsTakingEveryRow(): iterable
    {
        yield 'a header' => [
            self::rows(3)->withHeader(PinnedRows::of(Paragraph::fromText("one\ntwo"))->withRule()),
            new Rect(2, 3, 16, 0),
        ];
        yield 'a footer' => [
            self::rows(3)->withFooter(PinnedRows::of(Paragraph::fromText("one\ntwo"))->withRule()),
            new Rect(2, 1, 16, 0),
        ];
    }

    #[Test]
    public function aGapIsKeptWhenTheRowsFitWithNoneToSpare(): void
    {
        $panel = self::rows(3)->withFooter(PinnedRows::of(Text::new('RUN'))->withRule()->withGap(1));

        self::assertEquals(new Rect(2, 1, 16, 3), $panel->contentArea(Rect::fromSize(20, 8)));
    }

    /**
     * @param list<string> $expectedDraws
     */
    #[Test]
    #[DataProvider('heightsWithAndWithoutARowForTheFooter')]
    public function aFooterIsAskedToDrawOnlyWhileItHasARow(int $height, array $expectedDraws): void
    {
        /** @var ArrayObject<int, string> $drawn */
        $drawn = new ArrayObject();
        $panel = self::rows(1)
            ->withHeader(PinnedRows::of(Text::new('HEAD')))
            ->withFooter(PinnedRows::of(self::recording('footer', $drawn)));

        self::drawn($panel, 20, $height);

        self::assertSame($expectedDraws, $drawn->getArrayCopy());
    }

    /**
     * @return iterable<string, array{int, list<string>}>
     */
    public static function heightsWithAndWithoutARowForTheFooter(): iterable
    {
        yield 'rows to spare' => [8, ['footer']];
        yield 'the header takes the only row' => [3, []];
    }

    #[Test]
    public function theLineOfTheRuleTakesAnOverriddenBorderStyle(): void
    {
        $theme = Theme::dark();
        $panel = self::ruled()->withBorderStyle($theme->warning);

        self::assertNotEquals($theme->warning->foreground, $theme->borderStyle->foreground);
        self::assertEquals($theme->warning->foreground, self::drawn($panel, 20, 8)->styleAt(5, 5)->foreground);
    }

    #[Test]
    public function theRuleJoinsAProminentBorderInItsOverriddenStyle(): void
    {
        $theme = Theme::dark();
        $panel = self::ruled()->withFocusedBorderStyle($theme->warning)->withEmphasizedBorder();

        $screen = self::drawn($panel, 20, 8);

        self::assertNotEquals($theme->warning->foreground, $theme->focusedBorderStyle->foreground);
        self::assertEquals($theme->warning->foreground, $screen->styleAt(0, 5)->foreground);
        self::assertEquals($theme->warning->foreground, $screen->styleAt(19, 5)->foreground);
    }

    #[Test]
    #[DataProvider('bordersInAThemeWithAThickFocusedBorder')]
    public function theRuleIsDrawnWithTheGlyphsOfTheBorderItJoins(bool $emphasized, string $expectedRule): void
    {
        $frame = new Frame(20, 8);
        $theme = Theme::dark()->withFocusedBorderType(BorderType::Thick);

        self::ruled()->withEmphasizedBorder($emphasized)->render($frame, Rect::fromSize(20, 8), RenderContext::unfocused($theme));

        self::assertSame($expectedRule, ScreenBuffer::fromFrame($frame)->lineAt(5));
    }

    /**
     * @return iterable<string, array{bool, string}>
     */
    public static function bordersInAThemeWithAThickFocusedBorder(): iterable
    {
        yield 'a quiet border' => [false, '├──────────────────┤'];
        yield 'a prominent border' => [true, '┣━━━━━━━━━━━━━━━━━━┫'];
    }

    private static function ruled(): Panel
    {
        return self::rows(10)->withFooter(PinnedRows::of(Text::new('RUN'))->withRule());
    }

    private static function rows(int $count): Panel
    {
        return Panel::new('Rows')->withChildren(array_map(
            static fn (int $row): Text => Text::new('row ' . $row),
            range(0, $count - 1),
        ));
    }

    private static function drawn(Panel $panel, int $width, int $height): ScreenBuffer
    {
        $frame = new Frame($width, $height);
        $panel->render($frame, Rect::fromSize($width, $height), RenderContext::unfocused(Theme::dark()));

        return ScreenBuffer::fromFrame($frame);
    }

    /**
     * @param ArrayObject<int, string> $drawn
     */
    private static function recording(string $name, ArrayObject $drawn): Widget
    {
        return new class($name, $drawn) implements Widget {
            /**
             * @param ArrayObject<int, string> $drawn
             */
            public function __construct(
                private readonly string $name,
                private readonly ArrayObject $drawn,
            ) {
            }

            public function sizing(): Sizing
            {
                return Sizing::of(Constraint::flex(), Constraint::exact(1));
            }

            public function render(Frame $frame, Rect $area, RenderContext $context): void
            {
                $this->drawn->append($this->name);
            }
        };
    }
}
