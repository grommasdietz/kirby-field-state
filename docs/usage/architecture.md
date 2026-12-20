# Architecture

## PHP

- `Field\StateField` extends Kirby's `SelectField`. Its API at `fields/{name}` loads the options and saves the value for buttons outside of a form
- `Dialog\StateDialogController` is the dialog at `fields/{name}/change`, with the radio field that Kirby's status dialog uses
- `ViewButtons` is a Panel area that offers the state fields of the current request as view buttons. A button that Kirby or another plugin registers under the same name wins
- `Lists` extends the registered `pagelist` and `filelist` classes once all plugins are loaded. `Field\HasStateColumns` gives their cells the button

## Panel

- `k-state-button` is the button, with its dropdown unless it opens the dialog
- `k-state-field`, `k-state-field-button` and `k-state-field-preview` use it in forms, headers and tables

---

Next: Continue with [Contributions](../contributions/index.md)
