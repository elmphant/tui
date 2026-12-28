# Changelog

Until 1.0, a minor version may break the API. Each break is listed here.

## Unreleased

### Added

- `Toggle`, a yes/no choice on one row, and `Field::toggle()`.

### Changed

- A `ProgressBar` draws the percent that sits on its fill without bold, so a terminal that draws bold black as grey keeps it readable.
- A `StatusBar` starts its text one column in, where its hints start, so it lines up with a `Footer`.
- The key help names the keys of a joined hint on one row, in the words of the footer: `choose ←/→` and `move ↑/↓`, where it had `left ←`, `right →`, `down ↓` and `up ↑`.
- `Paragraph::fromMarkdown()` leaves a blank line between blocks (paragraphs, headings, lists, quotes and rules), as `fromText()` and Markdown renderers do. The items of a list stay on rows next to each other.
- `Panel` and `Box` pad their content one column from the left and right border by default, as a `Card` does, so every app with a pane shifts its content one column in. `withPadding(Spacing::none())` puts it back against the border.
- A bound `Split` publishes its panes as stops, so Tab reaches them and the runtime routes to them. `Split::withMarkedPane()` and its keybindings are gone.
- `TextInput` and `TextArea` delete a word with Ctrl+W, Alt+Backspace and Alt+D too. Most terminals send Ctrl+Backspace as a plain Backspace, so a word could not be deleted there. An app that binds one of these keys in `actions()` still gets it first.
- `DecoratesOneChild` requires the class that uses it to implement `Widget` too. From level 2, PHPStan reports a wrapper that forgot it, which no view could return.
- An id given to `bind()`, `mount()`, `Component::bind()`, `Component::named()` or `Mount::named()` may not hold a `/`, and throws. The framework writes a `/` between a container and its child, so such an id was taken for a child and addressed the wrong component. A `/` in an `at:` key is written `%2F` in the id.
- `Mount::named()` throws for a write-back that is not static or captures an object, as `Component::bind()` does. The write-back may also answer an `UpdateResult`.

### Fixed

- `StaticTable::drawnWidth(0)` answers 0 for a table without columns, where it threw a division by zero.
- A `Paragraph` or other content-sized child inside a `Container` keeps its rows in a column, where it got none.
- A `RadioRow` or `CheckboxRow` whose options wrap gets the rows they need in a column, where it was cut to one row.
- The footer and the key help name a `withAction()` key by its label inside a mount too, where they showed the action name.
- `ModelHarness` delivers the messages a model sends in the order they were sent, as `Program` does, and nothing after a `Cmd::quit()`. It delivered a message sent while handling another before the rest of the batch, and kept going after a quit.
- Ctrl+C, SIGTERM, SIGHUP and the end of stdin stop the program at once, ahead of the messages already queued. They waited for the whole backlog.
- A mouse report with coordinates past 65535 lands on cell 65535, where it gave a position near `PHP_INT_MAX`.
- `Frame::pushClip()` with a rect larger than the frame no longer lets `toggleAttribute()` or `underlay()` write past its edge.
- A key outside ASCII, such as `é`, `ü` or `€`, can be bound. `KeyPattern` refused it.
- A character three cells wide, such as a letter with a skin tone, covers all three cells, and writing over any of them clears all of it. It left a stale cell behind.
- `TextInput::new()`, `withValue()` and `withCharacterLimit()` keep the value to one line and to the limit, as typing and a paste do.
- A `Button` or other interactive widget inside an `Overlay`, `PositionedOverlay` or `Themed` gets the keyboard and the mouse, as it does inside a `Layout` or a `Box`.
- Tab walks a bound widget inside a bound `Panel` or `Split` in its place on screen. It came after the unbound fields beside it, so the keyboard could start in the wrong pane.
- A press on the border of a bound `Panel` or the divider of a bound `Split` leaves the keyboard on a bound widget inside it. It moved the keyboard to the first unbound field.
- `Cmd::exec()` no longer loses output that arrives while the error output is read. A short command could answer with an empty `stdout` on a busy machine.
- `withScrollPadding()` with a very large number no longer hangs a `ListView`, `Table` or `TreeView`. The padding is counted from the height of the view down.
- A Ctrl or Alt key on a non-Latin keyboard layout matches its Latin binding in a terminal that speaks the kitty keyboard protocol, so Ctrl+C quits on a Russian or Greek layout. It matched nothing.
- F1 to F5 on the Linux console are read as function keys. Each typed a letter into the focused field.
- `Paragraph::fromMarkdown()` shows a list item with no text as its marker. It left the item out, so a numbered list skipped a number.
- `Paragraph::fromMarkdown()` leaves out an HTML comment that stands on lines of its own, as it does one inside a line. It showed the comment as text.

## 0.1.0 (2026-11-10)

The first release.
