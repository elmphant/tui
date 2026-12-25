<?php

declare(strict_types=1);

namespace Elmphant\Tui\Tests\Widget;

use Elmphant\Tui\Testing\WidgetHarness;
use Elmphant\Tui\Widget\Field\TextArea;
use Elmphant\Tui\Widget\Field\TextInput;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ReadlineWordDeleteKeysTest extends TestCase
{
    #[Test]
    #[DataProvider('keysThatDeleteTheWordBefore')]
    public function aTextInputDeletesTheWordBeforeTheCursor(string $key): void
    {
        $input = WidgetHarness::for(TextInput::new('one two three'))->press($key)->widget();

        self::assertInstanceOf(TextInput::class, $input);
        self::assertSame('one two ', $input->value());
    }

    #[Test]
    public function altDDeletesTheWordAfterTheCursorOfATextInput(): void
    {
        $input = WidgetHarness::for(TextInput::new('one two three')->withCursor(0))->press('alt+d')->widget();

        self::assertInstanceOf(TextInput::class, $input);
        self::assertSame(' two three', $input->value());
    }

    #[Test]
    #[DataProvider('keysThatDeleteTheWordBefore')]
    public function aTextAreaDeletesTheWordBeforeTheCursor(string $key): void
    {
        $area = WidgetHarness::for(TextArea::new('one two three')->withCursor(0, 13))->press($key)->widget();

        self::assertInstanceOf(TextArea::class, $area);
        self::assertSame('one two ', $area->value());
    }

    #[Test]
    public function altDDeletesTheWordAfterTheCursorOfATextArea(): void
    {
        $area = WidgetHarness::for(TextArea::new('one two three')->withCursor(0, 0))->press('alt+d')->widget();

        self::assertInstanceOf(TextArea::class, $area);
        self::assertSame(' two three', $area->value());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function keysThatDeleteTheWordBefore(): iterable
    {
        yield 'Ctrl+Backspace' => ['ctrl+backspace'];
        yield 'Ctrl+W' => ['ctrl+w'];
        yield 'Alt+Backspace' => ['alt+backspace'];
    }
}
