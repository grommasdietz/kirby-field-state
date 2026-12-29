<?php

namespace GrommasDietz\StateField\Field;

use GrommasDietz\StateField\Dialog\StateDialogController;
use GrommasDietz\StateField\ViewButtons;
use Kirby\Cms\Api;
use Kirby\Cms\App;
use Kirby\Cms\Language;
use Kirby\Cms\ModelWithContent;
use Kirby\Exception\Exception;
use Kirby\Exception\FormValidationException;
use Kirby\Exception\InvalidArgumentException;
use Kirby\Exception\PermissionException;
use Kirby\Form\Field\SelectField;
use Kirby\Form\FieldOptions;
use Kirby\Form\Fields;
use Kirby\Form\Form;
use Kirby\Form\Mixin;
use Kirby\Panel\Ui\Button\ViewButton;
use Kirby\Reflection\Attributes\Prop;
use Kirby\Toolkit\I18n;
use Throwable;

/**
 * A select field that shows its value as a button
 * which opens a dropdown or a dialog
 *
 * ```yaml
 * state:
 *   type: state
 *   open: dialog
 *   options:
 *     - value: active
 *       text: Active
 *       icon: play
 *       theme: positive-icon
 *       info: Work in progress
 * ```
 *
 * In a form, it is a field like any other. As a view button and in a
 * table, it stands on its own and saves a new value right away, through
 * the API of the field.
 */
class StateField extends SelectField
{
    use Mixin\Theme;

    /**
     * Action of the model that a user must be able to do to change the
     * value outside of a form. With another action than `update`, such
     * as `changeStatus`, the value can change while the fields are locked.
     */
    #[Prop(export: false)]
    protected string $action = 'update';

    /**
     * What the button opens in the header of a view and in tables:
     * `dropdown` saves with one click, `dialog` asks for the new
     * value like Kirby's status dialog. Forms keep the dropdown.
     */
    #[Prop]
    protected string $open = 'dropdown';

    /**
     * Query for the model that holds the value, the field's
     * own model by default. The blueprint of that model has to
     * define the field under the same name.
     */
    #[Prop(export: false)]
    protected string|null $parent = null;

    /**
     * Saves without a message, like Kirby's status button.
     * Only for buttons outside of a form.
     */
    #[Prop]
    protected bool $silent = false;

    /**
     * Query whether the field belongs to its model right now, such as
     * `page.isListed` for sent documents only. Unlike `when`, it reads
     * the model instead of other fields. Otherwise, there is no button,
     * no cell in a table and no field in a form.
     */
    #[Prop(export: false)]
    protected bool|string $visible = true;

    public function __construct(
        ModelWithContent|null $model = null,
        Fields|null $siblings = null,
        mixed ...$args
    ) {
        parent::__construct($model, $siblings, ...$args);

        ViewButtons::announce((string)($args['name'] ?? $this->name()));
    }

    /**
     * The saved value and those in the `to` of its option,
     * or `null` if it can change to every value
     *
     * @return list<string>|null
     */
    protected function allowed(): array|null
    {
        $source = $this->optionsSource();

        if ($source['type'] !== 'array' || array_column($source['options'], 'to') === []) {
            return null;
        }

        $language = Language::ensure($this->translate() === true ? 'current' : 'default');
        $saved    = (string)$this->model()->content($language->code())->get($this->name())->value();

        foreach ($source['options'] as $option) {
            if ((string)$option['value'] === $saved && isset($option['to']) === true) {
                $to = $option['to'] === false ? [] : (array)$option['to'];

                return array_map(strval(...), [$saved, ...$to]);
            }
        }

        return null;
    }

    /**
     * Loads the options and changes the value, for the buttons
     * that stand outside of a form
     */
    public function api(): array
    {
        $field = $this;

        return [
            [
                'pattern' => '',
                'method'  => 'GET',
                'action'  => fn (): array => $field->source()->items()
            ],
            [
                'pattern' => '',
                'method'  => 'PATCH',
                'action'  => function () use ($field): array {
                    /** @var Api $api */
                    $api = $this;

                    $field->source()->change($api->requestBody('value'));

                    return ['status' => 'ok'];
                }
            ]
        ];
    }

    /**
     * Saves a new value in the model of the field. Unsaved changes
     * keep their other fields and take the new value, so publishing
     * them later does not undo it.
     *
     * A field with `translate: false` has one value for all languages,
     * so it changes in the default language from every language.
     */
    public function change(mixed $value): ModelWithContent
    {
        $model    = $this->model();
        $name     = $this->name();
        $input    = [$name => is_scalar($value) === true ? (string)$value : ''];
        $language = Language::ensure($this->translate() === true ? 'current' : 'default');

        if ($this->isDisabled() === true || $this->isVisible() === false) {
            throw new PermissionException(
                key: 'grommasdietz.field-state.disabled',
                data: ['label' => $this->label()]
            );
        }

        match ($this->action) {
            'update' => $model->guards()->ensureExecutable('update', $input),
            default  => $model->guards()->ensureAvailable($this->action)
        };

        if ($model->version('changes')->isLocked('*') === true) {
            throw new Exception(
                key: 'grommasdietz.field-state.locked',
                data: ['user' => $model->version('changes')->lock('*')->user()?->email() ?? '-']
            );
        }

        // with all fields of the model for `when` conditions
        $field  = Form::for($model, $language)->submit($input)->field($name);
        $errors = $field->errors();

        if ($errors !== []) {
            throw new FormValidationException(
                details: [$name => ['label' => $this->label(), 'message' => $errors]]
            );
        }

        $update = static fn (): ModelWithContent => $model->update($input, $language->code());
        $model  = $this->action === 'update' ? $update() : $model->kirby()->impersonate('kirby', $update);

        $this->updateChanges($model, $language);

        return $model;
    }

    /**
     * The dialog for `open: dialog`
     */
    public function dialogs(): array
    {
        return [
            ...parent::dialogs(),
            'change' => [
                'action' => fn (): StateDialogController => new StateDialogController($this),
            ],
        ];
    }

    /**
     * A field of another model neither stores
     * nor validates anything in its own model
     */
    public function errors(): array
    {
        return $this->parent === null ? parent::errors() : [];
    }

    /**
     * Kirby's options have no `theme` and `to` and would fail with them.
     * Texts can also be translation keys.
     */
    protected function fieldOptions(): FieldOptions
    {
        $source = $this->optionsSource();

        if ($source['type'] === 'array') {
            $source['options'] = array_map(
                static function (array $option): array {
                    unset($option['theme'], $option['to']);

                    foreach (['info', 'text'] as $key) {
                        if (is_string($option[$key] ?? null) === true) {
                            $option[$key] = self::translateText($option[$key]);
                        }
                    }

                    return $option;
                },
                $source['options']
            );
        }

        // as in the select field, the Panel escapes the texts
        return FieldOptions::factory($source, safeMode: false);
    }

    /**
     * The state field of a model with its saved value,
     * or `null` if the blueprint has no such field
     *
     * @param $siblings Whether to load all fields of the model, for `when` conditions
     */
    public static function for(ModelWithContent $model, string $name, bool $siblings = false): self|null
    {
        $definition = $model->blueprint()->field($name);

        if (($definition['type'] ?? null) !== 'state') {
            return null;
        }

        if ($siblings === true) {
            $form = Form::for($model);
        } else {
            $form = new Form(fields: [$definition], model: $model);
            $form->fill(input: $model->content($form->language()->code())->toArray());
        }

        $field = $form->field($name);

        // an error field, if the definition is invalid
        return $field instanceof self ? $field : null;
    }

    /**
     * A field that does not belong to its model right now
     * is inactive, like one with an unmet `when` condition
     */
    public function isActive(): bool
    {
        return $this->isVisible() === true && parent::isActive() === true;
    }

    /**
     * The view shows the field as a button instead. Dialogs and forms
     * of other fields have no view buttons, so they keep the field.
     */
    public function isHidden(): bool
    {
        $kirby  = App::instance();
        $dialog = $kirby->option('panel.slug', 'panel') . '/dialogs/';
        $fields = $this->model()->blueprint()->fields();

        if ($this->isVisible() === false) {
            return true;
        }

        return
            str_starts_with($kirby->path(), $dialog) === false &&
            $this->siblings()->count() === count($fields) &&
            ViewButtons::includes($this->model(), $this->name()) === true;
    }

    /**
     * Whether the field belongs to its model right now, see `visible`
     */
    public function isVisible(): bool
    {
        if (is_bool($this->visible) === true) {
            return $this->visible;
        }

        return (bool)$this->model()->query($this->visible);
    }

    public function isStorable(Language $language): bool
    {
        return $this->parent === null && parent::isStorable($language);
    }

    public function isSubmittable(Language $language): bool
    {
        return $this->parent === null && parent::isSubmittable($language);
    }

    /**
     * Whether the current user cannot change the value right now
     */
    protected function isUnavailable(): bool
    {
        return
            $this->isDisabled() === true ||
            $this->isVisible() === false ||
            // the last step, only the saved value is left
            count($this->allowed() ?? []) === 1 ||
            $this->model()->guards()->isAvailable($this->action) === false ||
            $this->model()->version('changes')->isLocked('*') === true;
    }

    /**
     * The items of the dropdown outside of a form
     *
     * @return list<array<string, mixed>|string>
     */
    public function items(): array
    {
        $items = array_map(
            fn (array $option): array => [
                ...$option,
                'current' => (string)$option['value'] === $this->value,
            ],
            $this->options()
        );

        if ($this->isRequired() === true) {
            return $items;
        }

        return [
            ['value' => '', 'text' => $this->placeholder(), 'current' => $this->value === ''],
            '-',
            ...$items
        ];
    }

    public function open(): string
    {
        return $this->open === 'dialog' ? 'dialog' : 'dropdown';
    }

    /**
     * The options that the saved value can change to. Kirby
     * validates a new value against them.
     *
     * @return list<array<string, mixed>>
     */
    public function options(): array
    {
        $allowed = $this->allowed();
        $themes  = $this->optionThemes();
        $options = [];

        foreach (parent::options() as $option) {
            $value = (string)$option['value'];

            if ($allowed === null || in_array($value, $allowed, true) === true) {
                $options[] = [...$option, 'theme' => $themes[$value] ?? null];
            }
        }

        return $options;
    }

    /**
     * The source of the options in one notation: `type`
     * with the query or API, or `array` with a list of options
     *
     * @return array<string, mixed>
     */
    protected function optionsSource(): array
    {
        $source = FieldOptions::polyfill(['options' => $this->options ?? []])['options'];

        if ($source['type'] !== 'array') {
            return $source;
        }

        $options = [];

        foreach ($source['options'] as $key => $option) {
            $options[] = match (true) {
                is_array($option) === true && array_key_exists('value', $option) => $option,
                // `active: Active`, also with a text for each language
                is_string($key) === true                                         => ['value' => $key, 'text' => $option],
                default                                                          => ['value' => $option]
            };
        }

        return ['type' => 'array', 'options' => $options];
    }

    /**
     * @return array<string, string> Themes by the value of their option
     */
    protected function optionThemes(): array
    {
        $source = $this->optionsSource();

        if ($source['type'] === 'array') {
            return array_filter(array_column($source['options'], 'theme', 'value'));
        }

        if (is_string($source['theme'] ?? null) === false) {
            return [];
        }

        // the theme is a template for each item of the query or API,
        // which Kirby resolves for the text of an option
        $themes = FieldOptions::factory(
            [...$source, 'text' => $source['theme'], 'info' => null],
            safeMode: false
        );

        return array_filter(array_column($themes->render($this->model()), 'text', 'value'));
    }

    public function props(): array
    {
        return [
            ...parent::props(),
            // the value of another model is not part of the form
            'button' => $this->parent !== null ? $this->toButton() : null,
        ];
    }

    /**
     * The field that holds the value, from the model of `parent`
     *
     * @throws InvalidArgumentException If the query returns no model with this field
     */
    public function source(): self
    {
        if ($this->parent === null) {
            return $this;
        }

        $parent = $this->model()->query($this->parent);
        $field  = $parent instanceof ModelWithContent ? self::for($parent, $this->name()) : null;

        if ($field === null || $field->parent !== null) {
            throw new InvalidArgumentException(
                key: 'grommasdietz.field-state.parent',
                data: ['name' => $this->name(), 'query' => $this->parent]
            );
        }

        return $field;
    }

    /**
     * The button with the saved value, which changes it
     * through the API of the field
     *
     * @return array{disabled: bool, endpoint: string, icon: string|null, text: string, theme: string|null, open: string, silent: bool, title: string, value: string}
     */
    public function toButton(): array
    {
        $label    = (string)$this->label();
        $endpoint = $this->model()->panel()->url(true) . '/fields/' . $this->name();

        // a broken query or parent must not take down the view or table
        try {
            $field    = $this->source();
            $value    = $field->value;
            $options  = array_column($field->options(), null, 'value');
            $option   = $options[$value] ?? [];
            $disabled = $field->isUnavailable();
        } catch (Throwable $exception) {
            return [
                'disabled' => true,
                'endpoint' => $endpoint,
                'icon'     => 'alert',
                'open'     => $this->open(),
                'silent'   => $this->silent,
                'text'     => $label,
                'theme'    => 'negative-icon',
                'title'    => $exception->getMessage(),
                'value'    => '',
            ];
        }

        // values without an option show as they are
        $text  = (string)($option['text'] ?? ($value !== '' ? $value : $field->placeholder()));
        $title = $label . ': ' . $text;

        return [
            'disabled' => $disabled,
            'endpoint' => $endpoint,
            'icon'     => $option['icon'] ?? $field->icon(),
            'open'     => $this->open(),
            'silent'   => $this->silent,
            'text'     => $text,
            'theme'    => $option['theme'] ?? $field->theme(),
            'title'    => $disabled === true ? $title . ' (' . $this->i18n('disabled') . ')' : $title,
            'value'    => $value,
        ];
    }

    /**
     * Translates a key. Any other text stays as it is.
     */
    private static function translateText(string $text): string
    {
        $translation = I18n::translate($text, $text);

        return is_string($translation) === true ? $translation : $text;
    }

    /**
     * Writes the saved value into unsaved changes. As in Kirby,
     * changes that equal the latest version are removed.
     */
    protected function updateChanges(ModelWithContent $model, Language $language): void
    {
        $changes = $model->version('changes');

        if ($changes->exists($language) === false) {
            return;
        }

        $latest = $model->version('latest')->read($language) ?? [];

        $changes->update([$this->name() => $latest[$this->name()] ?? null], $language);

        if ($changes->isIdentical('latest', $language) === true) {
            $changes->delete($language);
        }
    }

    /**
     * The field as a button in the header of its model's view, or
     * `null` without such a field or with an unmet `when` condition
     */
    public static function viewButton(ModelWithContent $model, string $name): ViewButton|null
    {
        $field = self::for($model, $name, siblings: true);

        if ($field === null || $field->isActive() === false) {
            return null;
        }

        $button = $field->toButton();

        // without the model, as Kirby would run the texts
        // of the options as string templates again
        return new ViewButton(
            component: 'k-state-field-button',
            class: 'k-state-field-button',
            disabled: $button['disabled'],
            icon: $button['icon'],
            // there is no label next to the button
            text: $button['value'] === '' ? $field->label() : $button['text'],
            theme: $button['theme'],
            title: $button['title'],
            endpoint: $button['endpoint'],
            open: $button['open'],
            silent: $button['silent'],
        );
    }
}
