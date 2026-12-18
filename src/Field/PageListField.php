<?php

namespace GrommasDietz\StateField\Field;

/**
 * The registered `pagelist` field with state columns.
 * Its parent is an alias, see `GrommasDietz\StateField\Lists`.
 */
class PageListField extends PageListFieldParent
{
    use HasStateColumns;
}
