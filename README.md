# Kirby State Field

A select field that shows its value as one button with text, icon and color, such as the state of a project. The button opens a dropdown, like Kirby's language dropdown, or a dialog, like Kirby's status dialog. The same field works in a form, in the header of a view and in table columns.

## Requirements

- Kirby 6.0.1 or later, below 7. Checked against Kirby 6.0.2
- PHP 8.3 or later

## Installation

The repository is private for now. Add it to the `composer.json` of the site and require the plugin:

```bash
composer config repositories.kirby-state-field vcs https://github.com/grommasdietz/kirby-state-field
composer require grommasdietz/kirby-state-field:dev-main
```

Composer suggests these plugins, which work together with this one:

- [kirby-model-dialog](https://github.com/grommasdietz/kirby-model-dialog#readme): Opens a page in a dialog from the steps of a state

---

## Usage

```yaml
fields:
  state:
    label: State
    type: state
    required: true
    default: planned
    options:
      - value: planned
        text: Planned
        icon: calendar
        theme: info-icon
      - value: active
        text: Active
        icon: play
        theme: positive
```

### Dropdown or dialog

`open` sets what the button opens in the header of a view and in tables:

```yaml
state:
  type: state
  open: dialog
  options:
    - value: paused
      text: Paused
      info: On hold for now
      icon: pause
      theme: notice
```

| `open`     | Use it for                                         | `info`                            | Saves                     |
| ---------- | -------------------------------------------------- | --------------------------------- | ------------------------- |
| `dropdown` | Quick changes, such as a priority. The default     | Short text at the end of the item | With the click on an item |
| `dialog`   | Deliberate changes, such as the state of a project | Description below the option      | With the button “Change”  |

Forms always show the dropdown, as they have their own save button. With `open: dialog`, they leave out `info`.

### In the header of a view

Name the field in `buttons`, next to Kirby's own buttons:

```yaml
buttons:
  - status
  - state

columns:
  main:
    fields:
      state:
        type: state
        options: …
```

The field moves from the form to the header and keeps its place in the blueprint. `buttons` sets the order. As `buttons` replaces Kirby's default buttons, list those to keep as well.

> [!IMPORTANT]
> The field must be part of the layout, in `fields`, a section, a column or a tab. Kirby drops fields that are only defined.

This works for pages, files, users and the site. In the dialog that creates a page, `create.fields` shows the field in the form.

### In a table

Name the field in `columns` of a `pagelist` or `filelist` field. The options come from the blueprint of each entry:

```yaml
projects:
  type: pagelist
  layout: table
  columns:
    state:
      label: State
```

A column with its own `value` keeps the result of its query.

`text: false` only shows the icon, with the text as its title. Set the width of the other icon columns and give each option its own icon:

```yaml
columns:
  state:
    label: " "
    text: false
    width: var(--table-row-height)
    align: center
```

---

## Options

The field takes the options of Kirby's `select` field, and these:

| Option    | Value                                                                                           | Default           |
| --------- | ----------------------------------------------------------------------------------------------- | ----------------- |
| `open`    | `dropdown` or `dialog`, see [above](#dropdown-or-dialog)                                        | `dropdown`        |
| `theme`   | Color of the button for options without their own `theme`                                       | none              |
| `icon`    | Icon of the button for options without their own `icon`                                         | as in `select`    |
| `action`  | Action that a user must be allowed to do, see [Steps](#steps)                                   | `update`          |
| `parent`  | Query for the model that holds the value, see [below](#another-model)                           | the field's model |
| `silent`  | `true` saves without a message, see [Messages](#messages)                                       | `false`           |
| `visible` | Query whether the field belongs to the model, see [Only for some models](#only-for-some-models) | `true`            |

Each option of `options` takes these keys:

| Key     | Value                                                         |
| ------- | ------------------------------------------------------------- |
| `value` | The saved value                                               |
| `text`  | Translation key, texts by language or plain text              |
| `icon`  | Optional icon                                                 |
| `theme` | Optional color                                                |
| `info`  | Optional text, see [Dropdown or dialog](#dropdown-or-dialog)  |
| `to`    | Optional values that can follow this one, see [Steps](#steps) |

Short forms such as `options: [a, b]` or `active: Active` work as in the `select` field.

### Messages

In a header or a table, the button saves right away and the Panel confirms it with “Saved”. With `silent: true`, only the button changes, as Kirby's status button does:

```yaml
state:
  type: state
  silent: true
```

There is no error message either. If the server refuses the value, the button shows the saved one again. Two messages remain: the dialog of `open: dialog` says why it cannot save, and input in other fields that could not be saved before is still reported.

### Steps

With `to`, a value can only change to certain others, such as the phase of a document that only moves forward:

```yaml
phase:
  type: state
  open: dialog
  required: true
  default: open
  action: changeStatus
  options:
    open:
      value: open
      text: In progress
      to: sent
    sent:
      value: sent
      text: Sent
      to: paid
    paid:
      value: paid
      text: Paid
      to: false
```

`to` is a value, a list of values or `false` for the last step, whose button is disabled. An option without `to` can change to every value. The field only offers these options and refuses all others. Use it with `required: true`, as the field could be emptied otherwise. It needs the options in the blueprint and does not work in the rows of a `structure` field.

`action` is the action of the model whose permission the buttons check. With another one than `update`, e.g. `changeStatus`, the value can still change while the fields of the model are read-only.

With names as keys, as above, a blueprint can extend another one and change or add single options.

### Only for some models

`visible` is a query on the model, such as its status. Where it is not true, the field does not exist for the model: no button in the header, an empty cell in tables, no field in forms and dialogs, and the API refuses a value. `when` does the same by the values of other fields.

```yaml
reply:
  type: state
  action: changeStatus
  visible: page.isListed
  options:
    open: Waiting
    accepted: Accepted
```

### Theme

The name alone colors the whole button. With `-icon` at the end, only the icon takes the color, as on Kirby's status button. In the open dropdown, the dialog and columns with `text: false`, only the icons are colored.

| Theme                 | Color  |
| --------------------- | ------ |
| `negative` or `error` | Red    |
| `notice`              | Orange |
| `warning`             | Yellow |
| `positive`            | Green  |
| `info`                | Blue   |
| `love`                | Pink   |
| `passive`             | Gray   |

### Options from a query

`theme` is a template, like `text` and `value`:

```yaml
options:
  type: query
  query: site.find("phases").children
  text: "{{ page.title }}"
  value: "{{ page.slug }}"
  theme: "{{ page.color }}-icon"
```

### Another model

By default, the value belongs to the model of the field. `parent` is a query for another page, file, user or the site. The blueprint of that model defines a `state` field of the same name with the options:

```yaml
# pages/task.yml shows and changes the state of its project
buttons:
  - status
  - state

fields:
  state:
    type: state
    parent: page.parent
```

The value is not part of the form then. In a form, the button also saves right away and follows `open`.

---

## Behavior

- In a form, the value is part of the unsaved changes, as in any field
- In a header or a table, a new value is saved right away, without the save button of the view
- Unsaved changes of the model keep their other fields and take the new value, so publishing them later does not undo it
- With `translate: false`, the value is saved in the default language from every language
- `required`, `when` and the `update` permission apply. As in Kirby, `when` compares the values of other fields, not the status of the page. The button is disabled without the permission and while another user edits the model
- Without `required`, the dropdown and the dialog start with an option that empties the field. `placeholder` sets its text
- In a narrow window, a button in the header with an icon only shows the icon, as Kirby's buttons do

### With other plugins

- [kirby-model-drawer](https://github.com/grommasdietz/kirby-model-drawer#readme) shows the button in its drawer, and the lists behind it update
- [kirby-model-dialog](https://github.com/grommasdietz/kirby-model-dialog#readme) shows the button in the header of its dialog. It always opens the dropdown there, as a second dialog would take the place of the first
- [kirby-open](https://github.com/grommasdietz/kirby-open#readme) and [kirby-batch-actions](https://github.com/grommasdietz/kirby-batch-actions#readme) replace the list fields as well. This plugin extends the classes that are registered last, so all features combine
- [Kirby Blueprint Areas](https://github.com/grommasdietz/kirby-blueprint-areas) shows the tables in its areas

---

## How it works

### PHP

- `Field\StateField` extends Kirby's `SelectField`. Its API at `fields/{name}` loads the options and saves the value for buttons outside of a form
- `Dialog\StateDialogController` is the dialog at `fields/{name}/change`, with the radio field that Kirby's status dialog uses
- `ViewButtons` is a Panel area that offers the state fields of the current request as view buttons. A button that Kirby or another plugin registers under the same name wins
- `Lists` extends the registered `pagelist` and `filelist` classes once all plugins are loaded. `Field\HasStateColumns` gives their cells the button

### Panel

- `k-state-button` is the button, with its dropdown unless it opens the dialog
- `k-state-field`, `k-state-field-button` and `k-state-field-preview` use it in forms, headers and tables

---

## Tests

`composer test:checks` runs [tests/state.php](tests/state.php), which is part of `composer verify`. It creates a temporary site with the plugins of this project and checks options, themes, view buttons, forms, table columns, permissions, locks, languages, unsaved changes, the dialog, `parent`, `silent`, `to`, `action` and `visible`.

---

## Limitations

> [!IMPORTANT]
> The plugin relies on internals of Kirby's view buttons and replaces the classes of the `pagelist` and `filelist` fields. Test it again after every Kirby update.

- A list class that another plugin declares `final` cannot be extended. Its columns show the plain value
- Tables of `structure` fields show the button for options listed in the blueprint. Options from a query show the plain value. The rows belong to the form, so they keep the dropdown with `open: dialog`
- A field named like a button of Kirby or another plugin, e.g. `status` or `preview` for pages, stays in the form. The button of that name shows up in the header

## License

[GD Commercial Plugin License](LICENSE.md) © 2026 Grommas Dietz
