<?php

namespace GrommasDietz\StateField\Dialog;

use GrommasDietz\StateField\Field\StateField;
use Kirby\Panel\Controller\DialogController;
use Kirby\Panel\Ui\Dialog;
use Kirby\Panel\Ui\Dialog\FormDialog;
use Kirby\Toolkit\Escape;

/**
 * Changes the value of a state field, for `open: dialog`.
 * It looks like Kirby's status dialog, with `info` below each option.
 */
final class StateDialogController extends DialogController
{
    public function __construct(
        public StateField $field
    ) {
        parent::__construct();
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function fields(): array
    {
        $source = $this->field->source();

        return [
            'value' => [
                'label'    => $this->field->label(),
                'type'     => 'radio',
                'help'     => $this->field->help(),
                'required' => $source->isRequired(),
                'options'  => $this->options($source),
            ],
        ];
    }

    public function load(): Dialog
    {
        return new FormDialog(
            fields: $this->fields(),
            submitButton: $this->i18n('change'),
            value: [
                'value' => $this->field->source()->value(),
            ]
        );
    }

    /**
     * Unlike the dropdown, the radio field renders HTML
     *
     * @return list<array<string, mixed>>
     */
    protected function options(StateField $source): array
    {
        $options = [];

        foreach ($source->items() as $item) {
            // the separator of the dropdown
            if (is_array($item) === false) {
                continue;
            }

            $options[] = [
                'disabled' => $item['disabled'] ?? false,
                'icon'     => $item['icon'] ?? null,
                'info'     => isset($item['info']) === true ? Escape::html($item['info']) : null,
                'text'     => Escape::html((string)$item['text']),
                'theme'    => $item['theme'] ?? null,
                'value'    => (string)$item['value'],
            ];
        }

        return $options;
    }

    public function submit(): true
    {
        $source = $this->field->source();
        $value  = $this->request->get('value');

        // no new version of the content without a change
        if ($value !== $source->value()) {
            $source->change($value);
        }

        return true;
    }
}
