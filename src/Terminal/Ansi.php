<?php

declare(strict_types=1);

namespace Elmphant\Tui\Terminal;

use Elmphant\Tui\Text\TerminalText;

/**
 * @internal
 */
final class Ansi
{
    public const HIDE_CURSOR = "\x1b[?25l";
    public const SHOW_CURSOR = "\x1b[?25h";
    public const CURSOR_HOME = "\x1b[H";
    public const CURSOR_RIGHT_ONE = "\x1b[C";
    public const CURSOR_DOWN_ONE = "\x1b[B";

    public const RESET_STYLE = "\x1b[0m";
    public const HYPERLINK_END = "\x1b]8;;\x1b\\";
    public const ERASE_TO_LINE_END = "\x1b[K";
    public const ERASE_BELOW = "\x1b[J";
    public const DEFAULT_CURSOR_SHAPE = "\x1b[0 q";

    public const ENTER_ALT_SCREEN = "\x1b[?1049h";
    public const LEAVE_ALT_SCREEN = "\x1b[?1049l";

    public const QUERY_KITTY_KEYBOARD = "\x1b[?u";

    /**
     * Flags 1 and 4: escape disambiguation and alternate keys. Flag 2 would report a release for every press.
     */
    public const ENABLE_KITTY_KEYBOARD = "\x1b[>5u";
    public const DISABLE_KITTY_KEYBOARD = "\x1b[<u";

    public const ENABLE_MODIFY_OTHER_KEYS = "\x1b[>4;2m";
    public const RESET_MODIFY_OTHER_KEYS = "\x1b[>4m";

    public const ENABLE_BRACKETED_PASTE = "\x1b[?2004h";
    public const DISABLE_BRACKETED_PASTE = "\x1b[?2004l";

    public const ENABLE_MOUSE_BASIC = "\x1b[?1000h";
    public const ENABLE_MOUSE_MOTION = "\x1b[?1002h";
    public const ENABLE_MOUSE_SGR = "\x1b[?1006h";
    public const DISABLE_MOUSE_SGR = "\x1b[?1006l";
    public const DISABLE_MOUSE_MOTION = "\x1b[?1002l";
    public const DISABLE_MOUSE_BASIC = "\x1b[?1000l";

    public const SAVE_CURSOR = "\x1b[s";
    public const RESTORE_CURSOR = "\x1b[u";
    public const REPORT_CURSOR_POSITION = "\x1b[6n";
    public const CURSOR_TO_BOTTOM_RIGHT = "\x1b[9999;9999H";

    public const QUERY_BACKGROUND_COLOR = "\x1b]11;?\x1b\\";
    public const BELL = "\x07";

    public const SYNC_START = "\x1b[?2026h";
    public const SYNC_END = "\x1b[?2026l";

    public static function cursorTo(int $row, int $column): string
    {
        return "\x1b[" . ($row + 1) . ';' . ($column + 1) . 'H';
    }

    public static function cursorUp(int $count): string
    {
        return "\x1b[{$count}A";
    }

    public static function cursorDown(int $count): string
    {
        return "\x1b[{$count}B";
    }

    public static function cursorRight(int $count): string
    {
        return "\x1b[{$count}C";
    }

    public static function cursorToRowStart(int $row): string
    {
        return "\x1b[" . ($row + 1) . ';1H';
    }

    public static function sgr(string $parameters): string
    {
        return "\x1b[{$parameters}m";
    }

    /**
     * OSC 8. A control byte in the URL would end the sequence early.
     */
    public static function hyperlink(string $url): string
    {
        return "\x1b]8;;" . TerminalText::singleLine($url) . "\x1b\\";
    }

    public static function title(string $title): string
    {
        return "\x1b]0;" . TerminalText::singleLine($title) . "\x07";
    }

    public static function cursorShape(CursorShape $shape): string
    {
        return "\x1b[" . $shape->value . ' q';
    }

    /**
     * OSC 52 sends clipboard text to the user's terminal, including through containers and SSH.
     */
    public static function clipboard(string $text): string
    {
        return "\x1b]52;c;" . base64_encode($text) . "\x07";
    }
}
