<?php

use GrommasDietz\ModelDialog\PageEditDialogController;
use GrommasDietz\StateField\Field\StateField;
use GrommasDietz\StateField\Lists;
use GrommasDietz\StateField\ViewButtons;
use Kirby\Cms\App;
use Kirby\Panel\Controller\Dialog\PageCreateDialogController;

load([
    'GrommasDietz\\StateField\\Dialog\\StateDialogController' => 'src/Dialog/StateDialogController.php',
    'GrommasDietz\\StateField\\Field\\FileListField'          => 'src/Field/FileListField.php',
    'GrommasDietz\\StateField\\Field\\HasStateColumns'        => 'src/Field/HasStateColumns.php',
    'GrommasDietz\\StateField\\Field\\PageListField'          => 'src/Field/PageListField.php',
    'GrommasDietz\\StateField\\Field\\StateField'             => 'src/Field/StateField.php',
    'GrommasDietz\\StateField\\Lists'                         => 'src/Lists.php',
    'GrommasDietz\\StateField\\ViewButtons'                   => 'src/ViewButtons.php',
], __DIR__);

// lets `create.fields` of a page blueprint use the field
if (in_array('state', PageCreateDialogController::$fieldTypes, true) === false) {
    PageCreateDialogController::$fieldTypes[] = 'state';
}

App::plugin(
    name: 'grommasdietz/state-field',
    extends: [
        'fields' => [
            'state' => StateField::class,
        ],
        'hooks' => [
            // `buttons: [status, state]` finds the field `state`
            'panel.route:before' => function (): void {
                ViewButtons::register(App::instance()->panel()->areas());
            },
            // extends the list fields of whichever plugin replaced them last
            'system.loadPlugins:after' => function (): void {
                Lists::extend();

                // shows the button in the dialogs of custom-model-dialog as well
                if (
                    class_exists(PageEditDialogController::class) === true &&
                    in_array('k-state-field-button', PageEditDialogController::$buttonTypes, true) === false
                ) {
                    PageEditDialogController::$buttonTypes[] = 'k-state-field-button';
                }
            },
        ],
        'translations' => [
            'de' => require __DIR__ . '/translations/de.php',
            'en' => require __DIR__ . '/translations/en.php',
        ],
    ]
);
