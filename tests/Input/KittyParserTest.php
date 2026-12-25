<?php

declare(strict_types=1);

namespace Elmphant\Tui\Tests\Input;

use Elmphant\Tui\Input\InputParser;
use Elmphant\Tui\Message\Key;
use Elmphant\Tui\Message\KeyEventType;
use Elmphant\Tui\Message\KeyMsg;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class KittyParserTest extends TestCase
{
    #[Test]
    public function kittyLetterA(): void
    {
        $result = InputParser::parseSequence("\x1b[97u");
        $this->assertInstanceOf(KeyMsg::class, $result);
        $this->assertSame('a', $result->key);
        $this->assertSame(KeyEventType::Press, $result->eventType);
    }

    #[Test]
    public function kittyWithCtrlShift(): void
    {
        $result = InputParser::parseSequence("\x1b[97;6u");
        $this->assertInstanceOf(KeyMsg::class, $result);
        $this->assertSame('a', $result->key);
        $this->assertTrue($result->ctrl);
        $this->assertTrue($result->shift);
        $this->assertFalse($result->alt);
    }

    #[Test]
    public function aCtrlKeyOnANonLatinLayoutIsTheLatinKeyAtItsPlace(): void
    {
        $result = InputParser::parseSequence("\x1b[1089::99;5u");

        $this->assertInstanceOf(KeyMsg::class, $result);
        $this->assertSame('c', $result->key);
        $this->assertTrue($result->ctrl);
    }

    #[Test]
    public function aNonLatinLetterWithoutCtrlOrAltStaysItself(): void
    {
        $result = InputParser::parseSequence("\x1b[1089::99;2u");

        $this->assertInstanceOf(KeyMsg::class, $result);
        $this->assertSame('с', $result->key);
    }

    #[Test]
    public function aCtrlKeyOnAnotherLatinLayoutStaysTheKeyThatLayoutTypes(): void
    {
        $result = InputParser::parseSequence("\x1b[106::99;5u");

        $this->assertInstanceOf(KeyMsg::class, $result);
        $this->assertSame('j', $result->key);
    }

    #[Test]
    public function kittyKeypadEnterMapsToEnter(): void
    {
        $result = InputParser::parseSequence("\x1b[57414u");
        $this->assertInstanceOf(KeyMsg::class, $result);
        $this->assertSame(Key::Enter, $result->key);
    }

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function kittyKeypadCharacterProvider(): iterable
    {
        yield 'KP 0' => [57399, '0'];
        yield 'KP 1' => [57400, '1'];
        yield 'KP 2' => [57401, '2'];
        yield 'KP 3' => [57402, '3'];
        yield 'KP 4' => [57403, '4'];
        yield 'KP 5' => [57404, '5'];
        yield 'KP 6' => [57405, '6'];
        yield 'KP 7' => [57406, '7'];
        yield 'KP 8' => [57407, '8'];
        yield 'KP 9' => [57408, '9'];
        yield 'KP decimal' => [57409, '.'];
        yield 'KP divide' => [57410, '/'];
        yield 'KP multiply' => [57411, '*'];
        yield 'KP minus' => [57412, '-'];
        yield 'KP plus' => [57413, '+'];
        yield 'KP equals' => [57415, '='];
    }

    #[DataProvider('kittyKeypadCharacterProvider')]
    #[Test]
    public function kittyKeypadCharacters(int $codepoint, string $expectedCharacter): void
    {
        $result = InputParser::parseSequence("\x1b[{$codepoint}u");
        $this->assertInstanceOf(KeyMsg::class, $result);
        $this->assertSame($expectedCharacter, $result->key);
    }

    #[Test]
    public function kittyRepeatEvent(): void
    {
        $result = InputParser::parseSequence("\x1b[97;1:2u");
        $this->assertInstanceOf(KeyMsg::class, $result);
        $this->assertSame(KeyEventType::Repeat, $result->eventType);
    }

    #[Test]
    public function aWindowFocusReportIsIgnoredRatherThanTyped(): void
    {
        self::assertSame([null, null], [InputParser::parseSequence("\x1b[I"), InputParser::parseSequence("\x1b[O")]);
    }

    #[Test]
    public function legacyArrowUpViaParseSequence(): void
    {
        $result = InputParser::parseSequence("\x1b[A");
        $this->assertInstanceOf(KeyMsg::class, $result);
        $this->assertSame(Key::Up, $result->key);
    }

    #[Test]
    public function legacyPlainCharacterViaParseSequence(): void
    {
        $result = InputParser::parseSequence('x');
        $this->assertInstanceOf(KeyMsg::class, $result);
        $this->assertSame('x', $result->key);
    }

    /**
     * Reject unsupported Kitty modifiers so Cmd+A cannot become plain `a`.
     */
    #[Test]
    public function superHeldDownIsNotDeliveredAsAPlainLetter(): void
    {
        self::assertNull(InputParser::parseSequence("\x1b[97;9u"), 'cmd+a is not an a');
        self::assertNull(InputParser::parseSequence("\x1b[97;17u"), 'hyper');
        self::assertNull(InputParser::parseSequence("\x1b[97;33u"), 'meta');
    }

    #[Test]
    public function anEmptyModifierFieldIsAnUnmodifiedPress(): void
    {
        self::assertEquals(new KeyMsg('a'), InputParser::parseSequence("\x1b[97;;97u"));
    }

    /**
     * Lock flags share the modifier field; rejecting unsupported modifiers must not reject Caps Lock text.
     */
    #[Test]
    public function capsLockLeavesTheLetterAlone(): void
    {
        $message = InputParser::parseSequence("\x1b[97;65u");

        self::assertInstanceOf(KeyMsg::class, $message);
        self::assertSame('a', $message->key);
    }
}
