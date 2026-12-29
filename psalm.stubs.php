<?php

namespace GrommasDietz\StateField\Field {
    use Kirby\Form\Field\FileListField;
    use Kirby\Form\Field\PageListField;

    // Aliases that the plugin creates at runtime for the registered list fields,
    // see Lists::extend()
    class FileListFieldParent extends FileListField
    {
    }

    class PageListFieldParent extends PageListField
    {
    }
}
