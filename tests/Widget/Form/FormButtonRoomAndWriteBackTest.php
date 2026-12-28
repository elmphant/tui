<?php

declare(strict_types=1);

namespace Elmphant\Tui\Tests\Widget\Form;

use Elmphant\Tui\Core\Cmd\MessageCmd;
use Elmphant\Tui\Layout\Rect;
use Elmphant\Tui\Message\Pressed;
use Elmphant\Tui\Testing\UserInput;
use Elmphant\Tui\Testing\WidgetHarness;
use Elmphant\Tui\Tests\Support\TestMessage;
use Elmphant\Tui\Widget\Field\Button;
use Elmphant\Tui\Widget\Form\Field;
use Elmphant\Tui\Widget\Form\Form;
use Elmphant\Tui\Widget\Form\ShowErrors;
use Elmphant\Tui\Widget\Prose\Text;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class FormButtonRoomAndWriteBackTest extends TestCase
{
    #[Test]
    public function theButtonIsDrawnInAFootExactlyAsWideAsItIs(): void
    {
        $screen = WidgetHarness::for(self::signUp(), 14, 12)->screen();

        self::assertSame('│   │ Save │ │', $screen->lineAt(9));
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function sizesWithoutRoomForTheButton(): iterable
    {
        yield 'a foot one column too narrow' => [13, 12];
        yield 'a foot one row too low' => [20, 4];
    }

    #[Test]
    #[DataProvider('sizesWithoutRoomForTheButton')]
    public function aButtonWithoutRoomIsNeitherDrawnNorPlaced(int $width, int $height): void
    {
        $form = self::signUp();
        $area = new Rect(2, 1, $width, $height);
        $children = [...$form->children()];
        $button = $children[6];

        self::assertInstanceOf(Button::class, $button);
        self::assertNull(WidgetHarness::for($form, $width, $height)->screen()->find('Save'));
        self::assertNotContains($button, array_column([...$form->placedChildren($area)], 0));
        self::assertEquals(new Rect(2, 1, 0, 0), $form->viewport($area, $button));
    }

    #[Test]
    public function aSubmitEnabledAgainSendsItsMessage(): void
    {
        $form = self::signUp()->withSubmitDisabled('wait for the server')->withSubmitDisabled(null);

        $harness = WidgetHarness::for($form, 40, 16)->type('Sam')->click('Save', offset: 1);

        self::assertEquals([new MessageCmd(new TestMessage('save'))], $harness->issued(MessageCmd::class));
        self::assertNull($harness->screen()->find('wait for the server'));
    }

    #[Test]
    public function aFormDisabledBeforeItHasAButtonGetsADisabledOne(): void
    {
        $form = Form::new('Sign up')
            ->withField(Field::text('name', 'Name'))
            ->withSubmitDisabled('wait for the server')
            ->withSubmit('Save', new TestMessage('save'));

        $harness = WidgetHarness::for($form, 40, 16)->click('Save', offset: 1);

        self::assertSame([], $harness->issued(MessageCmd::class));
        self::assertNotNull($harness->screen()->find('wait for the server'));
    }

    #[Test]
    public function aValueForAFieldTheFormDoesNotHaveIsRefused(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('The form has no field named "nickname"');

        self::signUp()->withValues(['nickname' => 'Sam']);
    }

    #[Test]
    public function aStopForAFieldTheFormDoesNotHaveIsRefused(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('The form has no field named "nickname"');

        self::signUp()->stopOf('nickname', 'form');
    }

    #[Test]
    public function theMissingFieldsAreListedInOrderWhateverStandsBeforeThem(): void
    {
        $form = Form::new('Address')
            ->withField(Field::text('street', 'Street'))
            ->withField(Field::text('city', 'City')->withRequired())
            ->withField(Field::text('country', 'Country')->withRequired());

        self::assertSame(['city', 'country'], $form->missing());
    }

    #[Test]
    public function everyFieldWithAProblemIsNamedWithIt(): void
    {
        $form = Form::new('Address')
            ->withField(Field::text('city', 'City')->withRequired())
            ->withField(Field::text('country', 'Country')->withRequired());

        self::assertSame(['city' => 'City is required', 'country' => 'Country is required'], $form->problems());
    }

    #[Test]
    public function aFormWithAButtonMeasuresItsFieldsABlankTheRuleAndTheButton(): void
    {
        self::assertSame(14, self::signUp()->measureHeight(40));
    }

    #[Test]
    public function aFormWithoutAButtonMeasuresItsFieldsAndABlankBelowThem(): void
    {
        self::assertSame(7, Form::new('Notes')->withField(Field::text('title', 'Title'))->measureHeight(40));
    }

    #[Test]
    public function atTheVeryLeastAFormNeedsOneRowTheRuleAndTheButton(): void
    {
        self::assertSame(8, self::signUp()->leastHeight(40));
    }

    #[Test]
    public function enterInTheLastFieldOfAFormWithoutProblemsIsAPress(): void
    {
        $form = WidgetHarness::for(self::signUp(), 40, 16)->type('Sam')->press('tab')->widget();

        self::assertInstanceOf(Pressed::class, $form->outcomeOf(UserInput::key('enter'), Rect::fromSize(40, 16)));
    }

    #[Test]
    public function aClickWhileTheKeyboardIsInTheLastFieldIsNoPress(): void
    {
        $form = WidgetHarness::for(self::signUp(), 40, 16)->type('Sam')->press('tab')->widget();

        self::assertNull($form->outcomeOf(UserInput::press(5, 9), Rect::fromSize(40, 16)));
    }

    #[Test]
    public function enterInTheLastFieldOfAFormWithoutAButtonIsNoPress(): void
    {
        $form = Form::new('Sign up')->withField(Field::text('name', 'Name'))->withField(Field::text('city', 'City'));

        $entered = WidgetHarness::for($form, 40, 16)->press('tab')->widget();

        self::assertNull($entered->outcomeOf(UserInput::key('enter'), Rect::fromSize(40, 16)));
    }

    #[Test]
    public function enterInTheLastFieldOfAFormWithADisabledButtonIsNoPress(): void
    {
        $form = WidgetHarness::for(self::signUp()->withSubmitDisabled('wait for the server'), 40, 16)->type('Sam')->press('tab')->widget();

        self::assertNull($form->outcomeOf(UserInput::key('enter'), Rect::fromSize(40, 16)));
    }

    #[Test]
    public function onlyAPressOfTheSubmitButtonIsHeldBackForAProblem(): void
    {
        $form = self::signUp();
        $pressed = new Pressed(UserInput::key('enter'));
        $other = new TestMessage('changed');

        self::assertNull($form->answeredFor(6, $pressed)->answered);
        self::assertSame($pressed, $form->answeredFor(1, $pressed)->answered);
        self::assertSame($other, $form->answeredFor(6, $other)->answered);
    }

    #[Test]
    public function aFieldWrittenBackAsAWidgetThatHoldsNoValueIsRefused(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('A field of a form is written back as a widget holding a value, got ' . Button::class);

        self::signUp()->withChildAt(1, Button::new('Save'));
    }

    #[Test]
    public function aLabelWrittenBackLeavesTheFormAsItIs(): void
    {
        $form = self::signUp();

        self::assertSame($form, $form->withChildAt(0, Text::new('Name')));
    }

    #[Test]
    public function aFieldEmptiedWhileTheKeyboardIsStillInItShowsNoProblemYet(): void
    {
        $form = WidgetHarness::for(self::signUp()->withErrorsShown(ShowErrors::AfterLeaving), 40, 16)->type('a')->press('backspace');

        self::assertNull($form->screen()->find('Name is required'));
        self::assertNotNull($form->press('tab')->screen()->find('Name is required'));
    }

    #[Test]
    public function steppingBackFromTheFirstFieldToTheButtonBringsTheLastFieldIntoView(): void
    {
        $form = Form::new('Tall')->withSubmit('Run');
        foreach (range(1, 6) as $number) {
            $form = $form->withField(Field::text('field' . $number, 'Field ' . $number));
        }

        $screen = WidgetHarness::for($form, 50, 12)->press('shift+tab')->screen();

        self::assertNotNull($screen->find('Field 6'));
        self::assertNull($screen->find('Field 1'));
    }

    #[Test]
    public function aSubmittedFormWithoutProblemsHasAPlainRule(): void
    {
        $screen = WidgetHarness::for(self::signUp()->withValues(['name' => 'Sam'])->withSubmitAttempted(), 40, 16)->screen();

        self::assertSame('├──────────────────────────────────────┤', $screen->lineAt(11));
    }

    private static function signUp(): Form
    {
        return Form::new('Sign up')
            ->withField(Field::text('name', 'Name')->withRequired())
            ->withField(Field::text('city', 'City'))
            ->withSubmit('Save', new TestMessage('save'));
    }
}
