<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Components\Infrastructure\Menu;

use Closure;
use Illuminate\Filesystem\Filesystem;
use InvalidArgumentException;
use LogicException;
use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\MenuDefinition;
use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\Navbar;
use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\NavbarDropdown;
use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\NavbarDropdownItem;
use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\NavbarItem;
use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\Sidebar;
use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\SidebarItem;

/**
 * Stores what is registered with KalionMenu (definition, data and visibility) and builds or loads the menu definition.
 * It is a singleton: it must not keep any per-request state (see MenuResolver).
 */
class MenuRegistry
{
    protected const CACHEABLE_CLASSES = [
        MenuDefinition::class,
        Navbar::class,
        NavbarItem::class,
        NavbarDropdown::class,
        NavbarDropdownItem::class,
        Sidebar::class,
        SidebarItem::class,
    ];

    protected ?Closure $definition = null;

    /**
     * Definition being built by build(). It is static on purpose: some Laravel commands (e.g. "config:cache" and
     * "route:cache", run by "optimize") boot a fresh application that replaces the global container instance, so
     * inside the define() callback "app(MenuRegistry::class)" may return another registry than the one building.
     */
    protected static ?MenuDefinition $building = null;

    /** @var array<string, callable> */
    protected array $data = [];

    /** @var array<string, bool|callable> */
    protected array $visibility = [];

    public function __construct(
        protected Filesystem $files,
        protected string     $cachePath,
    )
    {
    }

    public function define(Closure $callback): void
    {
        $this->definition = $callback;
    }

    public function hasDefinition(): bool
    {
        return ! is_null($this->definition);
    }

    /**
     * @param array<string, callable> $data
     */
    public function data(array $data): void
    {
        foreach ($data as $key => $callback) {
            if (! is_callable($callback)) {
                throw new InvalidArgumentException(sprintf('The menu data [%s] must be callable, %s given.', $key, get_debug_type($callback)));
            }
        }

        $this->data = array_merge($this->data, $data);
    }

    /**
     * @param array<string, bool|callable> $rules
     */
    public function visibility(array $rules): void
    {
        foreach ($rules as $code => $rule) {
            if (! is_bool($rule) && ! is_callable($rule)) {
                throw new InvalidArgumentException(sprintf('The menu visibility of [%s] must be a boolean or a callable, %s given.', $code, get_debug_type($rule)));
            }
        }

        $this->visibility = array_merge($this->visibility, $rules);
    }

    /**
     * Returns the data callback registered for the key. While the default menu of the package
     * is used (the app has not called KalionMenu::define()), its demo data is also available.
     */
    public function getData(string $key): ?callable
    {
        if (array_key_exists($key, $this->data)) {
            return $this->data[$key];
        }

        return $this->hasDefinition() ? null : (DefaultMenu::data()[$key] ?? null);
    }

    public function getVisibility(string $code): bool|callable
    {
        return $this->visibility[$code] ?? true;
    }

    public static function setNavbar(Navbar $navbar): void
    {
        static::building()->navbar = $navbar;
    }

    public static function setSidebar(Sidebar $sidebar): void
    {
        static::building()->sidebar = $sidebar;
    }

    /**
     * Returns a new instance of the menu definition (from the cache file if it exists).
     */
    public function load(): MenuDefinition
    {
        if ($this->isCached()) {
            return require $this->cachePath;
        }

        return $this->build();
    }

    /**
     * Runs the callback registered with KalionMenu::define() (or the default menu of the package).
     */
    public function build(): MenuDefinition
    {
        if (! is_null(static::$building)) {
            throw new LogicException('The menu is already being defined. KalionMenu::define() callbacks cannot be nested.');
        }

        static::$building = new MenuDefinition();

        try {
            ($this->definition ?? DefaultMenu::define(...))();

            return static::$building;
        } finally {
            static::$building = null;
        }
    }

    public function cache(): void
    {
        $this->clearCache();

        $definition = $this->build();

        $this->files->ensureDirectoryExists(dirname($this->cachePath));
        $this->files->put($this->cachePath, $this->export($definition));

        try {
            require $this->cachePath;
        } catch (\Throwable $e) {
            $this->clearCache();

            throw new LogicException('Your menu definition could not be cached.', 0, $e);
        }
    }

    public function clearCache(): void
    {
        $this->files->delete($this->cachePath);
    }

    public function isCached(): bool
    {
        return $this->files->exists($this->cachePath);
    }

    public function cachePath(): string
    {
        return $this->cachePath;
    }

    protected function export(MenuDefinition $definition): string
    {
        return sprintf(
            "<?php\n\nreturn unserialize(%s, ['allowed_classes' => %s]);\n",
            var_export(serialize($definition), true),
            var_export(static::CACHEABLE_CLASSES, true)
        );
    }

    protected static function building(): MenuDefinition
    {
        if (is_null(static::$building)) {
            throw new LogicException('KalionMenu::navbar() and KalionMenu::sidebar() can only be called inside KalionMenu::define().');
        }

        return static::$building;
    }
}
