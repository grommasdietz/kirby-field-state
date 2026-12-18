<?php

namespace GrommasDietz\StateField;

use GrommasDietz\StateField\Field\FileListField;
use GrommasDietz\StateField\Field\PageListField;
use Kirby\Form\Field;
use ReflectionClass;

/**
 * Adds state columns to the `pagelist` and `filelist` fields.
 *
 * Kirby keeps one class per field type and other plugins replace these
 * two as well. Once all plugins are loaded, the classes of this plugin
 * extend the registered ones and so keep what those plugins added.
 */
final class Lists
{
    private const array FIELDS = [
        'filelist' => FileListField::class,
        'pagelist' => PageListField::class,
    ];

    public static function extend(): void
    {
        foreach (self::FIELDS as $type => $class) {
            $registered = Field::$types[$type] ?? null;

            // a final class keeps its columns, they show the plain value
            if (
                $registered === null ||
                $registered === $class ||
                (new ReflectionClass($registered))->isFinal() === true
            ) {
                continue;
            }

            // `PageListField` extends `PageListFieldParent`,
            // which only exists as this alias
            if (class_exists($class . 'Parent', false) === false) {
                class_alias($registered, $class . 'Parent');
            }

            Field::$types[$type] = $class;
        }
    }
}
