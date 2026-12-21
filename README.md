# Kirby State Field

A `state` field for the [Kirby CMS](https://getkirby.com) Panel that shows its value as one button with text, icon and color. The button opens a dropdown or a dialog, in a form, in the header of a view and in tables.

## Requirements

- Kirby 6.0.1 or later in the Kirby 6 series
- PHP 8.3+

## Installation

```bash
composer require grommasdietz/kirby-field-state
```

> [!TIP]
> For a manual install, download the **Source code (zip)** archive of a GitHub release and copy it to `site/plugins/kirby-field-state`.

## Quickstart

Add the field to a blueprint:

```yaml
fields:
  state:
    type: state
    default: planned
    options:
      - value: planned
        text: Planned
        icon: calendar
      - value: active
        text: Active
        icon: play
        theme: positive
```

Show the same field [in the header of a view](docs/usage/index.md#in-the-header-of-a-view) or [in a table](docs/usage/index.md#in-a-table), and add [steps](docs/usage/index.md#steps) that only allow some changes.

### Documentation

- [Usage](docs/usage/index.md): The field, its options, steps, themes and where it appears
- [Architecture](docs/usage/architecture.md): How the plugin builds on Kirby

All guides, including [contributions](docs/contributions/index.md) and [maintenance](docs/maintenance/index.md), are listed in the [documentation](docs/index.md).

---

## Project information

- [Changelog](CHANGELOG.md)
- [Security policy and reporting](SECURITY.md)
- [Contributing](CONTRIBUTING.md)

---

## License

[MIT](LICENSE.md) © 2026 Grommas Dietz
