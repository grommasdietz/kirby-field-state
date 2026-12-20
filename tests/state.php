<?php

use GrommasDietz\StateField\Field\StateField;
use GrommasDietz\StateField\Dialog\StateDialogController;
use GrommasDietz\StateField\Field\PageListField;
use Kirby\Cms\App;
use Kirby\Cms\ModelWithContent;
use Kirby\Data\Data;
use Kirby\Exception\Exception;
use Kirby\Exception\FormValidationException;
use Kirby\Exception\PermissionException;
use Kirby\Filesystem\Dir;
use Kirby\Filesystem\F;
use Kirby\Form\Form;
use Kirby\Panel\Controller\Dialog\FieldDialogController;
use Kirby\Panel\Controller\View\FileViewController;
use Kirby\Panel\Controller\View\PageViewController;
use Kirby\Panel\Controller\View\SiteViewController;
use Kirby\Panel\Controller\View\UserViewController;

// Runs the field with the plugins it is installed with for development, so plugins
// that replace the same list fields take part.
require dirname(__DIR__) . '/vendor/autoload.php';
$plugins = require __DIR__ . '/Support/plugins.php';
$root = sys_get_temp_dir() . '/state-field-' . bin2hex(random_bytes(6));

$check = static function (bool $condition, string $message): void {
    if ($condition === false) {
        throw new RuntimeException($message);
    }
};

$fails = static function (Closure $action, string $class, string $message): void {
    try {
        $action();
    } catch (Throwable $exception) {
        if ($exception instanceof $class) {
            return;
        }

        throw new RuntimeException($message . ' (' . $exception::class . ': ' . $exception->getMessage() . ')', previous: $exception);
    }

    throw new RuntimeException($message);
};

// a fresh app for each request
$boot = static function (string $path = '', array $request = [], string $user = 'admin', string|null $language = null) use ($plugins, $root): App {
    $app = new App([
        'roots' => ['index' => $root, 'plugins' => $plugins, 'runtime' => $root . '/runtime'],
        'path' => $path,
        'options' => ['languages' => true, 'api' => ['allowImpersonation' => true]],
        'languages' => [
            ['code' => 'en', 'name' => 'English', 'default' => true],
            ['code' => 'de', 'name' => 'Deutsch'],
        ],
        'users' => [
            ['id' => 'admin', 'email' => 'admin@example.test', 'role' => 'admin'],
            ['id' => 'other', 'email' => 'other@example.test', 'role' => 'admin'],
            ['id' => 'editor', 'email' => 'editor@example.test', 'role' => 'editor'],
            ['id' => 'reader', 'email' => 'reader@example.test', 'role' => 'reader'],
        ],
        'request' => $request,
    ]);
    $app->impersonate($user);

    if ($language !== null) {
        $app->setCurrentLanguage($language);
    }

    return $app;
};

$button = static function (App $app, string $id, string $name) use ($check): array|null {
    $controller = new PageViewController($app->page($id));
    // the router does this before it calls a view
    $app->trigger('panel.route:before', ['route' => null, 'path' => '', 'method' => 'GET']);
    // a view resolves its props, with the fields, before its buttons
    $controller->props();

    foreach ($controller->buttons()->render() as $item) {
        if (($item['component'] ?? null) === 'k-state-field-button' && str_ends_with($item['props']['endpoint'], '/fields/' . $name)) {
            return $item['props'];
        }
    }

    return null;
};

$api = static fn (App $app, string $path, string $method, array $body = []): mixed =>
    $app->api()->call($path, $method, ['body' => $body]);

$field = static function (ModelWithContent $model, string $name): StateField {
    $field = StateField::for($model, $name);

    return $field ?? throw new RuntimeException('The field "' . $name . '" must exist');
};

try {
    F::write($root . '/site/blueprints/users/reader.yml', "title: Reader\npermissions:\n  pages:\n    update: false\n");
    F::write($root . '/site/blueprints/pages/projects.yml', <<<YAML
        title: Projects
        fields:
          projects:
            type: pagelist
            layout: table
            columns:
              state:
                text: false
              plain:
                value: "{{ page.state }}"
              priority: true
              review: true
        YAML);
    F::write($root . '/site/blueprints/pages/project.yml', <<<YAML
        title: Project
        buttons:
          - status
          - state
          - phase
          - broken
        create:
          fields:
            - state
        columns:
          main:
            fields:
              note:
                type: text
              state:
                type: state
                label: State
                required: true
                default: planned
                translate: false
                options:
                  - value: planned
                    text: Planned
                    icon: calendar
                    theme: info-icon
                    info: P
                  - value: active
                    text: delete
                    theme: positive
              priority:
                type: state
                label: Priority
                open: dialog
                silent: true
                icon: flag
                theme: passive
                options:
                  high: High
                  title: "{{ page.title }}"
              phase:
                type: state
                when:
                  state: active
                options:
                  type: query
                  query: site.find("projects").children
                  value: "{{ page.slug }}"
                  theme: "{{ page.note }}-icon"
              broken:
                type: state
                options: site.nothing.here
              review:
                type: state
                visible: "page.slug == 'one'"
                options: [yes, no]
              rows:
                type: structure
                fields:
                  state:
                    type: state
                    options: [a, b]
        YAML);
    F::write($root . '/site/blueprints/pages/task.yml', <<<YAML
        title: Task
        buttons: [state]
        fields:
          state:
            type: state
            parent: page.parent
            required: true
          text:
            type: text
          lost:
            type: state
            parent: site
        YAML);

    F::write($root . '/site/blueprints/pages/letter.yml', <<<YAML
        title: Letter
        buttons:
          - status
          - reply
        options:
          update: false
        fields:
          reply:
            type: state
            action: changeStatus
            visible: page.isListed
            options: [yes, no]
          state:
            type: state
            required: true
            action: changeStatus
            options:
              open:
                value: open
                text: Open
                to: sent
              sent:
                value: sent
                text: Sent
                to: [paid]
              paid:
                value: paid
                text: Paid
                to: false
          other:
            type: state
            options: [a, b]
        YAML);
    Data::write($root . '/content/letter/letter.en.txt', ['title' => 'Letter'], 'txt');

    $fields = <<<YAML
        buttons:
          - currentState
          - status
        fields:
          currentState:
            type: state
            options: [a, b]
          status:
            type: state
            options: [a, b]
        YAML;
    F::write($root . '/site/blueprints/pages/names.yml', "title: Names\n" . $fields);
    F::write($root . '/site/blueprints/files/image.yml', "title: Image\n" . $fields);
    F::write($root . '/site/blueprints/users/editor.yml', "title: Editor\n" . $fields);
    F::write($root . '/site/blueprints/site.yml', "title: Site\n" . $fields);
    F::write($root . '/content/names/image.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');
    Data::write($root . '/content/names/image.svg.en.txt', ['template' => 'image', 'currentState' => 'b'], 'txt');
    Data::write($root . '/content/names/names.en.txt', ['title' => 'Names', 'currentState' => 'b'], 'txt');
    Data::write($root . '/content/site.en.txt', ['title' => 'Site', 'currentState' => 'b'], 'txt');

    Data::write($root . '/content/projects/projects.en.txt', ['title' => 'Projects'], 'txt');
    Data::write($root . '/content/projects/1_one/project.en.txt', ['title' => 'One <b>', 'state' => 'planned', 'note' => 'red'], 'txt');
    Data::write($root . '/content/projects/2_two/project.en.txt', ['title' => 'Two', 'note' => 'green'], 'txt');
    Data::write($root . '/content/projects/1_one/1_task/task.en.txt', ['title' => 'Task'], 'txt');

    $app     = $boot();
    $project = $app->page('projects/one');

    // options
    $state = $field($project, 'state');
    $check($state->options()[0] === ['disabled' => false, 'icon' => 'calendar', 'info' => 'P', 'text' => 'Planned', 'value' => 'planned', 'theme' => 'info-icon'], 'Options must keep text, icon, info and theme');
    $check($state->options()[1]['text'] === 'Delete', 'Texts must accept translation keys');
    $check(count($state->items()) === 2 && $state->items()[0]['current'] === true, 'A required field must only offer its options and mark the current one');
    $priority = $field($project, 'priority');
    $check(array_column($priority->options(), 'text') === ['High', 'One <b>'], 'Options must accept a map and templates, as plain text');
    $check($priority->items()[0]['value'] === '' && $priority->items()[1] === '-', 'An optional field must offer to empty it');
    $check(array_column($field($project, 'phase')->options(), 'theme', 'value') === ['one' => 'red-icon', 'two' => 'green-icon'], 'Query options must accept a template for the theme');

    // buttons
    $props = $state->toButton();
    $check($props['text'] === 'Planned' && $props['theme'] === 'info-icon' && $props['title'] === 'State: Planned' && $props['disabled'] === false, 'The button must show the current option');
    $check($props['endpoint'] === '/pages/projects+one/fields/state', 'The button must use the API of its field');
    $props = $priority->toButton();
    $check($props['icon'] === 'flag' && $props['theme'] === 'passive' && $props['text'] === '—', 'A button without a value must use the icon and theme of the field');

    // view buttons
    $props = $button($boot('panel/pages/projects+one'), 'projects/one', 'state');
    $check(($props['text'] ?? null) === 'Planned' && $props['theme'] === 'info-icon', 'The view must show the field named in its buttons');
    $check($button($boot('panel/pages/projects+one'), 'projects/one', 'phase') === null, 'A button must respect the conditions of its field');
    $check($button($boot('panel/pages/projects+one'), 'projects/one', 'priority') === null, 'Other fields must not become buttons');
    $check($button($boot('panel/pages/projects+one'), 'projects/one', 'broken')['theme'] === 'negative-icon', 'A broken option query must not take down the view');
    $check($button($boot('panel/pages/projects+one', user: 'reader'), 'projects/one', 'state')['disabled'] === true, 'Users without the update permission must not change the value');

    // forms
    $hidden = static fn (App $app, string $name): bool => Form::for($app->page('projects/one'))->fields()->toProps()[$name]['hidden'];
    $check($hidden($boot('panel/pages/projects+one'), 'state') === true, 'The form of the view must hide the field');
    $check($hidden($boot('panel/pages/projects+one'), 'priority') === false, 'The form must show fields without a button');
    $check($hidden($boot('panel/dialogs/pages/projects+one'), 'state') === false, 'Dialogs must show the field');
    $rows = Form::for($boot('panel/pages/projects+one')->page('projects/one'))->field('rows');
    $check($rows->form()->fields()->toProps()['state']['hidden'] === false, 'Fields of the same name in other forms must stay visible');

    // all models, with a name in camel case and one that Kirby uses for a button of pages
    $models = [
        'page' => [PageViewController::class, 'panel/pages/names', static fn (App $app): ModelWithContent => $app->page('names')],
        'file' => [FileViewController::class, 'panel/pages/names/files/image.svg', static fn (App $app): ModelWithContent => $app->page('names')->file('image.svg')],
        'site' => [SiteViewController::class, 'panel/site', static fn (App $app): ModelWithContent => $app->site()],
        'user' => [UserViewController::class, 'panel/users/editor', static fn (App $app): ModelWithContent => $app->user('editor')],
    ];

    foreach ($models as $type => [$class, $path, $find]) {
        $app        = $boot($path);
        $model      = $find($app);
        $controller = new $class($model);
        $app->trigger('panel.route:before', ['route' => null, 'path' => '', 'method' => 'GET']);
        $controller->props();

        $names = array_map(
            static fn (array $item): string => basename($item['props']['endpoint'] ?? $item['component']),
            $controller->buttons()->render()
        );
        $props  = Form::for($model)->fields()->toProps();
        $native = $type === 'page';

        $check(in_array('currentstate', $names, true) === true && $props['currentstate']['hidden'] === true, 'The view of a ' . $type . ' must show the button instead of the field: ' . implode(', ', $names));
        $check(in_array('status', $names, true) !== $native && $props['status']['hidden'] !== $native, 'A button of Kirby must win in the view of a ' . $type . ' and leave the field in the form: ' . implode(', ', $names));
    }

    // table columns
    $app  = $boot();
    $list = Form::for($app->page('projects'))->field('projects');
    $check($list instanceof PageListField, 'The pagelist field must have state columns, also with other plugins that replace it');
    $check(class_exists(GrommasDietz\Open\Field\PageListField::class) === false || method_exists($list, 'opensInDrawer'), 'The list must keep what other plugins added');
    $rows = array_column($list->data(), null, 'id');
    $check($list->columns()['state']['text'] === false, 'Columns must pass `text: false` to the Panel');
    $check($rows['projects/one']['state']['text'] === 'Planned' && $rows['projects/one']['plain'] === 'planned', 'Columns must show the button, columns with a query their value');
    $check($rows['projects/two']['state']['text'] === '—', 'Rows without a value must show a button');
    $check($rows['projects/one']['review']['text'] === '—' && $rows['projects/two']['review'] === '', 'A field that does not belong to a model must leave its cell empty');

    // changes
    $one = static fn (App $app): ModelWithContent => $app->page('projects/one');
    $app = $boot();
    $check(array_column($api($app, 'pages/projects+one/fields/state', 'GET'), 'value') === ['planned', 'active'], 'The API must return the items');
    $api($app, 'pages/projects+one/fields/state', 'PATCH', ['value' => 'active']);
    $check($one($boot())->content('en')->get('state')->value() === 'active' && $one($boot())->content('en')->get('note')->value() === 'red', 'The API must save the value and keep other fields');
    $check($button($boot('panel/pages/projects+one'), 'projects/one', 'phase') !== null, 'A met condition must show the button');

    $fails(fn () => $api($boot(), 'pages/projects+one/fields/state', 'PATCH', ['value' => 'unknown']), FormValidationException::class, 'Values without an option must be refused');
    $fails(fn () => $api($boot(), 'pages/projects+one/fields/state', 'PATCH', ['value' => '']), FormValidationException::class, 'A required field must not become empty');
    $fails(fn () => $api($boot(user: 'reader'), 'pages/projects+one/fields/state', 'PATCH', ['value' => 'planned']), PermissionException::class, 'The API must check the update permission');

    $api($boot(language: 'de'), 'pages/projects+one/fields/state', 'PATCH', ['value' => 'planned']);
    $check($one($boot())->content('en')->get('state')->value() === 'planned', 'An untranslated field must change in the default language');
    $check($one($boot())->translation('de')->exists() === false, 'An untranslated field must not create a translation');

    // unsaved changes
    $page = $one($boot());
    $page->version('changes')->save([...$page->version('latest')->read('en'), 'note' => 'Unsaved'], 'en');
    $api($boot(), 'pages/projects+one/fields/state', 'PATCH', ['value' => 'active']);
    $changes = $one($boot())->version('changes')->content('en');
    $check($changes->get('note')->value() === 'Unsaved' && $changes->get('state')->value() === 'active', 'Unsaved changes must keep other fields and take the new value');
    $check($one($boot())->content('en')->get('note')->value() === 'red', 'Unsaved changes must stay unsaved');
    $check($button($boot('panel/pages/projects+one', user: 'other'), 'projects/one', 'state')['disabled'] === true, 'A locked page must disable the button');
    $fails(fn () => $api($boot(user: 'other'), 'pages/projects+one/fields/state', 'PATCH', ['value' => 'planned']), Exception::class, 'A locked page must refuse the change');
    $one($boot())->version('changes')->delete('en');

    // the dialog
    $dialog = static fn (App $app, string $id, string $name, string $method = 'load'): mixed =>
        (new FieldDialogController($field($app->page($id), $name), 'change'))->$method();
    $load = static function (App $app, string $id, string $name) use ($dialog): array {
        $result = $dialog($app, $id, $name);

        return ($result instanceof StateDialogController ? $result->load() : $result)->props();
    };
    $submit = static fn (string $value, string $name = 'priority', string $id = 'projects/one', string $user = 'admin'): mixed =>
        $dialog($boot(request: ['method' => 'POST', 'body' => ['value' => $value]], user: $user), $id, $name, 'submit');

    $check($field($one($boot()), 'priority')->toButton()['open'] === 'dialog' && $field($one($boot()), 'state')->toButton()['open'] === 'dropdown', 'The button must know what it opens');
    $check($field($one($boot()), 'priority')->toButton()['silent'] === true && $field($one($boot()), 'state')->toButton()['silent'] === false, 'The button must know if it saves without a message');
    $props = $load($boot(), 'projects/one', 'priority');
    $check(array_column($props['fields']['value']['options'], 'value') === ['', 'high', 'title'] && $props['fields']['value']['required'] === false, 'The dialog must offer to empty an optional field');
    $check($props['fields']['value']['options'][2]['text'] === 'One &lt;b&gt;', 'The dialog must escape texts, as its radio field renders HTML');
    $props = $load($boot(), 'projects/one', 'state');
    $check($props['fields']['value']['options'][0] === ['disabled' => false, 'icon' => 'calendar', 'info' => 'P', 'text' => 'Planned', 'theme' => 'info-icon', 'value' => 'planned'], 'The dialog must show icon, info and theme');
    $check(((array)$props['value'])['value'] === 'active', 'The dialog must select the saved value');

    $submit('title');
    $check($one($boot())->content('en')->get('priority')->value() === 'title', 'The dialog must save the value');
    $submit('');
    $check($one($boot())->content('en')->get('priority')->value() === '', 'The dialog must empty an optional field');
    $fails(fn () => $submit('unknown'), FormValidationException::class, 'The dialog must refuse values without an option');
    $fails(fn () => $submit('high', user: 'reader'), PermissionException::class, 'The dialog must check the update permission');

    // the value of another model
    $task  = $boot()->page('projects/one/task');
    $props = $field($task, 'state')->toButton();
    $check($props['text'] === 'Delete' && $props['endpoint'] === '/pages/projects+one+task/fields/state', 'The button must show the value of the parent');
    $api($boot(), 'pages/projects+one+task/fields/state', 'PATCH', ['value' => 'planned']);
    $check($one($boot())->content('en')->get('state')->value() === 'planned', 'The value must be saved in the parent');
    $submit('active', 'state', 'projects/one/task');
    $check($one($boot())->content('en')->get('state')->value() === 'active', 'The dialog must save the value in the parent');
    $task = $boot()->page('projects/one/task')->update(['text' => 'Saved'], 'en', true);
    $check($task->content('en')->get('text')->value() === 'Saved' && $task->content('en')->has('state') === false, 'The field must neither store nor validate anything in its own model');
    $check($field($boot()->page('projects/one/task'), 'lost')->toButton()['disabled'] === true, 'A parent without the field must disable the button');

    // a fixed path, also while the other fields are locked
    $values = static fn (): array => array_column($field($boot()->page('letter'), 'state')->items(), 'value');
    $letter = static fn (string $value, string $name = 'state'): mixed => $api($boot(), 'pages/letter/fields/' . $name, 'PATCH', ['value' => $value]);
    $check($values() === ['open', 'sent', 'paid'], 'Without a value, all options must be offered');
    $letter('open');
    $check($values() === ['open', 'sent'], 'The field must only offer the options in `to`');
    $fails(fn () => $letter('paid'), FormValidationException::class, 'An option that is not in `to` must be refused');
    $letter('sent');
    $check($values() === ['sent', 'paid'], 'The field must go on from the new value');
    $fails(fn () => $letter('open'), FormValidationException::class, 'There must be no way back');
    $check($field($boot()->page('letter'), 'state')->toButton()['disabled'] === false && $field($boot()->page('letter'), 'other')->toButton()['disabled'] === true, 'Only a field with another `action` must work without the update permission');
    $letter('paid');
    $check($values() === ['paid'] && $field($boot()->page('letter'), 'state')->toButton()['disabled'] === true, '`to: false` must end the path');
    $fails(fn () => $letter('a', 'other'), Exception::class, 'Other fields must stay locked');

    // a field only for some models, here for listed ones
    $check($button($boot('panel/pages/letter'), 'letter', 'reply') === null && Form::for($boot()->page('letter'))->field('reply')->isHidden() === true, 'A field that does not belong to the model must have no button and no field');
    $fails(fn () => $letter('yes', 'reply'), PermissionException::class, 'A field that does not belong to the model must refuse a value');
    $boot()->page('letter')->changeStatus('listed');
    $check($button($boot('panel/pages/letter'), 'letter', 'reply')['disabled'] === false, 'Once the model meets the query, the button must appear');
    $letter('yes', 'reply');
    $check($boot()->page('letter')->content('en')->get('reply')->value() === 'yes', 'Once the model meets the query, the value must change');
} finally {
    if (isset($app)) {
        $app->session()->destroy();
    }

    Dir::remove($root);
}

echo "State field: options, themes, view buttons, forms, table columns, permissions, locks, languages, unsaved changes, dialog, parents, `to`, `action` and `visible` passed.\n";
