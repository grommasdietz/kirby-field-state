<?php

namespace GrommasDietz\StateField;

use Closure;
use GrommasDietz\StateField\Field\StateField;
use Kirby\Cms\App;
use Kirby\Cms\Language;
use Kirby\Cms\ModelWithContent;
use Kirby\Panel\Area;
use Kirby\Panel\Areas;
use Kirby\Panel\Ui\Button\ViewButton;
use Kirby\Toolkit\Str;

/**
 * Makes state fields available as view buttons under their name.
 *
 * Kirby looks up the names in `buttons` of a blueprint among the buttons
 * of all areas. The names of fields are only known once their model is
 * loaded, so this area answers with the fields created until then. Every
 * view creates its fields before it renders its buttons.
 */
final class ViewButtons extends Area
{
    private const string ID = 'state-field';

    /**
     * Names of the state fields in this request
     *
     * @var array<string, string>
     */
    private static array $names = [];

    /**
     * Makes a field available as view button
     */
    public static function announce(string $name): void
    {
        self::$names[$name] = $name;
    }

    /**
     * @return array<string, Closure>
     */
    public function buttons(): array
    {
        return array_map(
            static fn (string $name): Closure =>
                static fn (ModelWithContent|Language $model): ViewButton|null => $model instanceof ModelWithContent
                    ? StateField::viewButton($model, $name)
                    : null,
            self::$names
        );
    }

    /**
     * Whether the view of the model shows the field as a button,
     * as its blueprint or the config names it in the view buttons
     * and no other button has the same name
     */
    public static function includes(ModelWithContent $model, string $name): bool
    {
        $buttons = $model->blueprint()->buttons() ?? App::instance()->option(
            'panel.viewButtons.' . $model::CLASS_ALIAS
        );

        foreach (is_array($buttons) === true ? $buttons : [] as $key => $button) {
            // `- state` or `state: true`
            $button = $button === true ? $key : $button;

            if (is_string($button) === true && Str::lower($button) === Str::lower($name)) {
                return self::isTaken($model::CLASS_ALIAS, $button) === false;
            }
        }

        return false;
    }

    /**
     * Whether Kirby, another plugin or the config defines a button
     * of this name, e.g. `status` for pages. It shows up instead of
     * the field, which has to stay in the form then.
     */
    private static function isTaken(string $view, string $name): bool
    {
        $kirby   = App::instance();
        $config  = $kirby->option('panel.viewButtons.' . $view);
        $defined = is_array($config) === true ? $config[$name] ?? null : null;

        if (is_array($defined) === true || $defined instanceof Closure) {
            return true;
        }

        foreach ($kirby->panel()->areas() as $area) {
            if ($area instanceof self) {
                continue;
            }

            $buttons = $area->buttons();

            if (isset($buttons[$view . '.' . $name]) === true || isset($buttons[$name]) === true) {
                return true;
            }
        }

        return false;
    }

    public static function register(Areas $areas): void
    {
        if ($areas->has(self::ID) === false) {
            // the first area, so that buttons which Kirby or
            // another plugin registers under the same name win
            $areas->prepend(self::ID, new self(id: self::ID));
        }
    }
}
