<?php

declare(strict_types=1);

namespace Elmphant\Tui\Tests\Widget;

use Elmphant\Tui\Layout\Rect;
use Elmphant\Tui\Rendering\Context\RenderContext;
use Elmphant\Tui\Rendering\Frame;
use Elmphant\Tui\Rendering\Theme;
use Elmphant\Tui\Testing\ScreenBuffer;
use Elmphant\Tui\Widget\Table\StaticTable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class StaticTableInANarrowAreaTest extends TestCase
{
    #[Test]
    public function itAsksForOneRowAtTheVeryLeast(): void
    {
        self::assertSame(1, StaticTable::new(['Name'], [['Alice']])->sizing()->rows->min);
    }

    #[Test]
    public function inAnAreaOneCellWideTheLeftEdgeOfTheFrameIsDrawn(): void
    {
        $screen = self::screenOf(StaticTable::new(['Name'], [['Alice']]), new Rect(0, 0, 1, 3));

        self::assertSame(['┌', '│', '├'], array_map($screen->lineAt(...), range(0, 2)));
    }

    #[Test]
    public function anEmptyTableDrawsNothingIntoAnAreaWithoutWidth(): void
    {
        $screen = self::screenOf(StaticTable::new([], []), new Rect(0, 0, 0, 3), width: 4);

        self::assertSame('', trim($screen->plainText()));
    }

    #[Test]
    public function anEmptyTableDrawsNoColumnsWhereItHasNoWidth(): void
    {
        self::assertSame(0, StaticTable::new([], [])->drawnWidth(0));
    }

    private static function screenOf(StaticTable $table, Rect $area, ?int $width = null): ScreenBuffer
    {
        $frame = new Frame($width ?? $area->width, $area->height);
        $table->render($frame, $area, RenderContext::unfocused(Theme::dark()));

        return ScreenBuffer::fromFrame($frame);
    }
}
