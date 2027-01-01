<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion;

use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Thehouseofel\Kalion\Core\Domain\KalionKernel;
use Thehouseofel\Kalion\Core\Infrastructure\Kalion;
use Thehouseofel\Kalion\Core\Infrastructure\Support\Console\Commands\ClearAll;
use Thehouseofel\Kalion\Core\Infrastructure\Support\Console\Commands\ConfigCheck;
use Thehouseofel\Kalion\Core\Infrastructure\Support\Console\Commands\Install;
use Thehouseofel\Kalion\Core\Infrastructure\Support\Console\Commands\JobDispatch;
use Thehouseofel\Kalion\Core\Infrastructure\Support\Console\Commands\LogsClear;
use Thehouseofel\Kalion\Core\Infrastructure\Support\Console\Commands\ProcessCheck;
use Thehouseofel\Kalion\Core\Infrastructure\Support\Facades\KalionConfig;
use Thehouseofel\Kalion\Core\Infrastructure\Support\Http\Middleware\EnsureValidCookies;
use Thehouseofel\Kalion\Core\Infrastructure\Utilities\Broadcasting\BroadcastDispatcher;
use Thehouseofel\Kalion\Core\Infrastructure\Utilities\Internal\ConfigParser;
use Thehouseofel\Kalion\Core\Infrastructure\Utilities\Config\KalionConfigManager;
use Thehouseofel\Kalion\Core\Infrastructure\Utilities\Cooldown\Contracts\CooldownStoreFactory;
use Thehouseofel\Kalion\Core\Infrastructure\Utilities\Cooldown\Contracts\Mutex;
use Thehouseofel\Kalion\Core\Infrastructure\Utilities\Cooldown\CooldownManager;
use Thehouseofel\Kalion\Core\Infrastructure\Utilities\Cooldown\Mutex\CacheMutex;
use Thehouseofel\Kalion\Core\Infrastructure\Utilities\Cooldown\Store\CacheCooldownStoreFactory;
use Thehouseofel\Kalion\Core\Infrastructure\Utilities\Filters\TabulatorFilterManager;
use Thehouseofel\Kalion\Core\Infrastructure\Utilities\Output\ConsoleOutputRelay;
use Thehouseofel\Kalion\Core\Infrastructure\Utilities\Process\SystemProcessInspector;
use Thehouseofel\Kalion\Core\Infrastructure\Utilities\Response\ResponseStreamFactory;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\AbilityCatalog;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\AuthFactory;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\Guard;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\Repositories\PermissionRepository;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\Repositories\RoleRepository;
use Thehouseofel\Kalion\Features\Auth\Domain\Support\RepositoryAbilityCatalog;
use Thehouseofel\Kalion\Features\Auth\Infrastructure\AuthManager;
use Thehouseofel\Kalion\Features\Auth\Infrastructure\EntityGuard;
use Thehouseofel\Kalion\Features\Auth\Infrastructure\Http\Middleware\CheckAbility;
use Thehouseofel\Kalion\Features\Auth\Infrastructure\Repositories\Eloquent\EloquentPermissionRepository;
use Thehouseofel\Kalion\Features\Auth\Infrastructure\Repositories\Eloquent\EloquentRoleRepository;
use Thehouseofel\Kalion\Features\AuthFlow\Infrastructure\AuthFlowServiceProvider;
use Thehouseofel\Kalion\Features\Components\Infrastructure\Menu\MenuRegistry;
use Thehouseofel\Kalion\Features\Components\Infrastructure\Support\Console\Commands\MenuCache;
use Thehouseofel\Kalion\Features\Components\Infrastructure\Support\Console\Commands\MenuClear;
use Thehouseofel\Kalion\Features\Database\Domain\Contracts\TransactionManager;
use Thehouseofel\Kalion\Features\Database\Infrastructure\LaravelTransactionManager;
use Thehouseofel\Kalion\Features\Shared\Domain\Contracts\Repositories\JobRepository;
use Thehouseofel\Kalion\Features\Shared\Domain\Contracts\Repositories\StatusRepository;
use Thehouseofel\Kalion\Features\Shared\Domain\Contracts\Repositories\TabulatorRepository;
use Thehouseofel\Kalion\Features\Shared\Infrastructure\Repositories\Eloquent\EloquentJobRepository;
use Thehouseofel\Kalion\Features\Shared\Infrastructure\Repositories\Eloquent\EloquentStatusRepository;
use Thehouseofel\Kalion\Features\Shared\Infrastructure\Repositories\Eloquent\EloquentTabulatorRepository;

class KalionServiceProvider extends ServiceProvider
{
    /**
     * All of the container singletons that should be registered.
     */
    public array $singletons = [
        'kalion.systemProcessInspector' => SystemProcessInspector::class,
        'kalion.broadcast'              => BroadcastDispatcher::class,
        'kalion.consoleOutputRelay'     => ConsoleOutputRelay::class,
        'kalion.tabulatorFilter'        => TabulatorFilterManager::class,
        'kalion.cooldown'               => CooldownManager::class,
        'kalion.responseStream'         => ResponseStreamFactory::class,
        TabulatorRepository::class      => EloquentTabulatorRepository::class,
        JobRepository::class            => EloquentJobRepository::class,
        RoleRepository::class           => EloquentRoleRepository::class,
        PermissionRepository::class     => EloquentPermissionRepository::class,
        StatusRepository::class         => EloquentStatusRepository::class,
        TransactionManager::class       => LaravelTransactionManager::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        if (! defined('KALION_PATH')) {
            define('KALION_PATH', realpath(__DIR__ . '/../'));
        }

        $this->mergeConfig();
        $this->registerSingletons();
    }

    protected function registerSingletons(): void
    {
        // Auth: scoped so the authenticated user entity never leaks between requests (Octane). The manager creates
        // each guard with "Guard::class" (by name), so the implementation can be replaced by binding another class.
        $this->app->scoped(AuthFactory::class, AuthManager::class);
        $this->app->bind(Guard::class, EntityGuard::class);
        $this->app->bind(AbilityCatalog::class, RepositoryAbilityCatalog::class);

        // Definition of the menu (KalionMenu). The menu resolved for each request is in "kalion()->menu()".
        $this->app->singleton(MenuRegistry::class, fn($app) => new MenuRegistry($app['files'], $app->bootstrapPath('cache/kalion-menu.php')));

        // Scoped to avoid state leaks across Octane requests while keeping one instance per lifecycle.
        $this->app->scoped('kalion.config', KalionConfigManager::class);

        /**
         * Request-scoped instance resolved by the kalion() helper.
         *
         * How it works: `kalion()` delegates to `KalionKernel::instance()`, which checks the container
         * for `KalionKernel::class`. Aliasing `Kalion` to `KalionKernel` ensures Laravel provides the
         * full framework-integrated instance, while plain unit tests (without this provider) seamlessly
         * fall back to a standalone `KalionKernel`.
         */
        $this->app->scoped(Kalion::class);
        $this->app->alias(Kalion::class, KalionKernel::class);

        // Register the Fortify-based authentication flow (only when the Kalion auth feature is enabled).
        // It's read while registering, so "kalion.auth.enabled" can't be changed with KalionConfig::override().
        if (config('kalion.auth.enabled')) {
            $this->app->register(AuthFlowServiceProvider::class);
        }


        // Register Cooldown classes
        $this->app->singleton(CooldownStoreFactory::class, function () {
            $store = config('kalion.cooldown.cache_store');
            return new CacheCooldownStoreFactory(Cache::store($store));
        });
        $this->app->singleton(Mutex::class, function () {
            return new CacheMutex(config('kalion.cooldown.cache_store'));
        });
    }

    /**
     * Setup the configuration for Horizon.
     */
    protected function mergeConfig(): void
    {
        // Configuración - Mergear la configuración del paquete con la configuración de la aplicación, solo hará falta publicar si queremos sobreescribir alguna configuración
        $this->mergeConfigFrom(KALION_PATH . '/config/kalion.php', 'kalion');
    }

    /**
     * Bootstrap the application services.
     */
    public function boot(): void
    {
        $this->setConfig();
        $this->registerRoutes();
        $this->registerResources();
        $this->registerPublishing();
        $this->registerCommands();
        $this->registerMigrations();
        $this->registerTranslations();
        $this->registerComponents();
        $this->registerBladeDirectives();
        $this->registerMiddlewares();
        $this->registerMacros();
    }

    protected function setConfig(): void
    {
        // Blade Icons
        config([
            'blade-icons.attributes.width'  => 24,
            'blade-icons.attributes.height' => 24,
        ]);

        $this->app->booted(function () {
            // Aplicar los overrides de configuración registrados (por paquetes o la app)
            KalionConfig::apply();

            // Logs
            config([
                'logging.channels.queues' => array_merge([
                    'driver'               => 'single',
                    'path'                 => storage_path('logs/queues.log'),
                    'level'                => config('kalion.logging.queues_level'),
                    'replace_placeholders' => true,
                ], config('logging.channels.queues', [])),

                'logging.channels.loads' => array_merge([
                    'driver'               => 'single',
                    'path'                 => storage_path('logs/loads.log'),
                    'level'                => config('kalion.logging.queues_level'),
                    'replace_placeholders' => true,
                ], config('logging.channels.loads', [])),
            ]);

            // When the Kalion auth feature is disabled, Laravel's auth config is left untouched.
            if (kalion()->config()->authEnabled()) {
                $this->syncAuthConfig();
            }

            if ($this->shouldForceArrayDrivers()) {
                config([
                    'session.driver' => 'array',
                    'cache.default'  => 'array',
                    'queue.default'  => 'sync',
                ]);
            }

            // After forcing the array drivers: in some cloud environments instantiating the configured cache takes too long
            if (kalion()->config()->authEnabled()) {
                AuthFlowServiceProvider::configureRateLimiting();
            }
        });
    }

    /**
     * Sync the Kalion auth config into Laravel's auth config.
     */
    protected function syncAuthConfig(): void
    {
        // Every Kalion guard ("kalion.auth.guards") is registered in Laravel with its provider. Kalion owns them,
        // so they replace any definition in "config/auth.php". Kalion needs Eloquent models, so the providers use the "eloquent" driver.
        foreach ((array) config('kalion.auth.guards', []) as $guard => $guardConfig) {
            $provider = $guardConfig['provider'] ?? $guard;

            config([
                "auth.guards.{$guard}" => [
                    'driver'   => $guardConfig['driver'] ?? 'session',
                    'provider' => $provider,
                ],
            ]);

            if (isset($guardConfig['model'])) {
                config([
                    "auth.providers.{$provider}" => [
                        'driver' => 'eloquent',
                        'model'  => $guardConfig['model'],
                    ],
                ]);
            }
        }
    }

    protected function shouldForceArrayDrivers(): bool
    {
        if ($this->app->runningInConsole()) {
            return false;
        }

        /** @var \Illuminate\Http\Request $request */
        $request = $this->app->make('request');

        // Path
        $paths = $this->getNormalizedListFromConfig('kalion.provider.stateless_requests.paths');
        if (! empty($paths) && $request->is($paths)) {
            return true;
        }

        // User-Agent
        $userAgent = $request->header('User-Agent', '');
        if (! empty($userAgent)) {
            $ignoredAgents = $this->getNormalizedListFromConfig('kalion.provider.stateless_requests.user_agents');

            if (! empty($ignoredAgents) && Str::contains($userAgent, $ignoredAgents, ignoreCase: true)) {
                return true;
            }
        }

        return false;
    }

    protected function getNormalizedListFromConfig(string $key): array
    {
        $value = config($key, '');
        $items = is_array($value) ? $value : explode(',', (string) $value);

        return array_values(array_filter(array_map(static fn(string $item): string => trim($item), $items)));
    }

    /**
     * Register the Package routes.
     */
    protected function registerRoutes(): void
    {
        // Loaded before the app routes (so the app can redefine them): "kalion.provider.register_routes" can't be changed with KalionConfig::override()
        if (config('kalion.provider.register_routes')) {
            Route::group([
//                'as' => 'kalion.',
//                'prefix' => 'kalion',
                'middleware' => 'web',
            ], function () {
                $this->loadRoutesFrom(KALION_PATH . '/routes/web.php');
            });
        }
    }

    /**
     * Register the Package resources.
     */
    protected function registerResources(): void
    {
        $this->loadViewsFrom(KALION_PATH . '/resources/views', 'kal');
    }

    /**
     * Register the package's publishable resources.
     */
    protected function registerPublishing(): void
    {
        if (! $this->app->runningInConsole()) return;

        /*
         * -------------------
         * --- Migraciones ---
         * -------------------
         */

        $this->publishesMigrations([
            KALION_PATH . '/database/migrations' => database_path('migrations'),
        ], 'kalion-migrations');


        /*
         * --------------
         * --- Vistas ---
         * --------------
         */

        // Todas
        $this->publishes([
            KALION_PATH . '/resources/views' => base_path('resources/views/vendor/kal'),
        ], 'kalion-views');

        // Publicar solo la vista "app.blade.php"
        $this->publishes([
            KALION_PATH . '/resources/views/components/layout/app.blade.php' => base_path('resources/views/vendor/kal/components/layout/app.blade.php'),
        ], 'kalion-view-layout');


        /*
         * -----------------------
         * --- Configuraciones ---
         * -----------------------
         */

        // kalion.php
        $this->publishes([
            KALION_PATH . '/config/kalion.php' => config_path('kalion.php'),
        ], 'kalion-config');


        /*
         * --------------------
         * --- Traducciones ---
         * --------------------
         */

        $this->publishes([
            KALION_PATH . '/lang' => $this->app->langPath('vendor/kalion'),
        ], 'kalion-lang');
    }

    /**
     * Register the Package Artisan commands.
     */
    protected function registerCommands(): void
    {
        $this->commands([
            ClearAll::class,
            ConfigCheck::class,
            Install::class,
            JobDispatch::class,
            LogsClear::class,
            MenuCache::class,
            MenuClear::class,
            ProcessCheck::class,
        ]);

        // Laravel 11.27+: run the menu cache commands with "optimize" and "optimize:clear"
        if (method_exists($this, 'optimizes')) {
            $this->optimizes(
                optimize: 'kalion:menu-cache',
                clear   : 'kalion:menu-clear',
                key     : 'kalion-menu',
            );
        }
    }

    /**
     * Register Package's migration files.
     */
    protected function registerMigrations(): void
    {
        // After applying the overrides: the migrator receives the path when it is resolved (or immediately if it already is)
        KalionConfig::afterApply(function () {
            if ($this->app->runningInConsole() && config('kalion.provider.run_migrations')) {
                $this->loadMigrationsFrom(KALION_PATH . '/database/migrations');
            }
        });
    }

    /**
     * Register Package's migration files.
     */
    protected function registerTranslations(): void
    {
        $this->loadTranslationsFrom(KALION_PATH . '/lang', 'k');
        $this->loadJsonTranslationsFrom(KALION_PATH . '/lang');
    }

    /**
     * Register Package's components files.
     */
    protected function registerComponents(): void
    {
        // Registrar componentes anónimos
        Blade::anonymousComponentPath(KALION_PATH . '/resources/views/components', 'kal');
    }

    /**
     * Register Package's Blade directives.
     */
    protected function registerBladeDirectives(): void
    {
        Blade::directive('viteAsset', function ($path) {
            return "<?php
                try {
                    echo e(\\Illuminate\\Support\\Facades\\Vite::asset(trim($path, '\'\"')));
                } catch (\\Throwable \$e) {
                    echo e(\$e->getMessage());
                }
            ?>";
        });
    }

    /**
     * Register Package's Middlewares.
     *
     * @throws BindingResolutionException
     */
    protected function registerMiddlewares(): void
    {
        /** @var Router $router */
        /** @var ConfigParser $configParser */
        $router       = $this->app->make(Router::class);
        $configParser = $this->app->make(ConfigParser::class);

        // Registrar middlewares solo para rutas específicas
        $router->aliasMiddleware('ability', CheckAbility::class);

        if ($this->app->runningInConsole()) return;

        // Añadir EnsureValidCookies a los grupos de middleware especificados en la configuración
        $this->app->booted(function () use ($configParser, $router) {
            foreach ($configParser->getEnsureValidCookiesMiddlewareGroups() as $group) {
                $router->pushMiddlewareToGroup($group, EnsureValidCookies::class);
            }
        });

        // Desactivar la encriptación de las cookies que tengan el atributo SkipCookieEncryption
        $this->app->afterResolving(EncryptCookies::class, function (EncryptCookies $middleware) use ($configParser) {
            foreach ($configParser->getCookiesToSkipEncryption() as $cookieName) {
                $middleware->disableFor($cookieName);
            }
        });
    }

    /**
     * Add Package's Macros.
     */
    protected function registerMacros(): void
    {
        JsonResponse::macro('broadcast', function (ShouldBroadcast $event) {

            $broadcastResponse = safe_broadcast($event);

            $data = $this->getData(true);

            $data['data']                 ??= [];
            $data['data']['broadcasting'] = $broadcastResponse;

            $this->setData($data);

            return $this;
        });

        Route::macro('currentMatches', function (string|array $patterns, array $parameters = []): bool {
            if (! $this->currentRouteNamed($patterns)) {
                return false;
            }

            if (empty($parameters)) {
                return true;
            }

            $currentParams = $this->current()?->parameters() ?? [];

            $normalize = fn($val) => match (true) {
                $val instanceof \BackedEnum => (string)$val->value,
                $val instanceof \UnitEnum   => $val->name,
                default                     => (string)$val,
            };

            foreach ($parameters as $key => $expected) {
                if (! array_key_exists($key, $currentParams)) {
                    return false;
                }

                if ($normalize($currentParams[$key]) !== $normalize($expected)) {
                    return false;
                }
            }

            return true;
        });
    }
}
