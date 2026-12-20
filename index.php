<?php

use GrommasDietz\ModelDialog\PageEditDialogController;
use GrommasDietz\StateField\Field\StateField;
use GrommasDietz\StateField\Lists;
use GrommasDietz\StateField\ViewButtons;
use Kirby\Cms\App;
use Kirby\Panel\Controller\Dialog\PageCreateDialogController;

// Composer installations and the development playground already autoload the plugin and
// its dependencies. Only a manual installation loads the plugin's own vendor folder, so the development
// packages of a checkout never replace the site's.
if (!class_exists(\GrommasDietz\StateField\Dialog\StateDialogController::class)) {
    $autoload = __DIR__ . '/vendor/autoload.php';

    if (is_file($autoload)) {
        require_once $autoload;
    } else {
        spl_autoload_register(static function (string $class): void {
            $prefix = 'GrommasDietz\\StateField\\';

            if (!str_starts_with($class, $prefix)) {
                return;
            }

            $relative = substr($class, strlen($prefix));
            $file = __DIR__ . '/lib/' . str_replace('\\', '/', $relative) . '.php';

            if (is_file($file)) {
                require_once $file;
            }
        });
    }
}

// lets `create.fields` of a page blueprint use the field
if (in_array('state', PageCreateDialogController::$fieldTypes, true) === false) {
    PageCreateDialogController::$fieldTypes[] = 'state';
}

App::plugin(
    name: 'grommasdietz/field-state',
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

                // shows the button in the dialogs of kirby-model-dialog as well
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
