<?php

namespace GrommasDietz\StateField\Field;

use Kirby\Cms\ModelWithContent;

/**
 * Gives the cells of state columns their button. Kirby only
 * passes the value of a field, without the text, icon and theme
 * of its option.
 */
trait HasStateColumns
{
    protected function row(ModelWithContent $model): array
    {
        $item = parent::row($model);

        foreach ($this->columns() as $name => $column) {
            // a column with its own query keeps the result
            if (($column['type'] ?? null) === 'state' && ($column['value'] ?? '') === '') {
                $item[$name] = StateField::for($model, $column['id'] ?? $name)?->toButton();
            }
        }

        return $item;
    }
}
