<?php

namespace GrommasDietz\StateField\Field;

/**
 * The registered `filelist` field with state columns.
 * Its parent is an alias, see `GrommasDietz\StateField\Lists`.
 */
class FileListField extends FileListFieldParent
{
    use HasStateColumns;
}
