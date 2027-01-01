<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Infrastructure\Utilities\Config;

use Illuminate\Support\Arr;
use Thehouseofel\Kalion\Core\Domain\Exceptions\InvalidValueException;
use Thehouseofel\Kalion\Core\Infrastructure\Utilities\Config\Redirect\RedirectUsers;
use Thehouseofel\Kalion\Core\Infrastructure\Utilities\Config\Redirect\RedirectGuests;
use Thehouseofel\Kalion\Core\Infrastructure\Utilities\Cookies\UserSettingsCookieStore;
use Thehouseofel\Kalion\Features\Auth\Domain\Objects\Entities\ApiUserEntity;
use Thehouseofel\Kalion\Features\Auth\Domain\Objects\Entities\UserEntity;
use Thehouseofel\Kalion\Features\Auth\Infrastructure\Models\ApiUser;
use Thehouseofel\Kalion\Features\Auth\Infrastructure\Models\User;
use Thehouseofel\Kalion\Features\AuthFlow\Infrastructure\Actions\AuthenticateUser;
use Thehouseofel\Kalion\Features\AuthFlow\Infrastructure\Actions\CreateNewUser;
use Thehouseofel\Kalion\Features\AuthFlow\Infrastructure\Actions\ResetUserPassword;

class KalionConfigManager
{
    protected static array $defaults = [
        'kalion.provider.run_migrations'                     => false,
        'kalion.provider.register_routes'                    => true,
        'kalion.provider.stateless_requests.paths'           => '',
        'kalion.provider.stateless_requests.user_agents'     => '',
        'kalion.broadcasting_enabled'                        => false,
        'kalion.entity_calculated_props_mode'                => 's',
        'kalion.minimum_value_for_id'                        => 1,
        'kalion.dates.local_timezone'                        => null,
        'kalion.dates.serialization_format'                  => null,
        'kalion.dates.serialize_to_local_tz'                 => false,
        'kalion.cookies.user_settings.active'                => true,
        'kalion.cookies.user_settings.duration'              => (60 * 24 * 364),
        'kalion.cookies.user_settings.version'               => '0',
        'kalion.cookies.user_settings.store'                 => UserSettingsCookieStore::class,
        'kalion.cookies.user_settings.middleware_groups'     => 'web',
        'kalion.layout.default_theme'                        => null,
        'kalion.layout.use_elevated_shadows'                 => false,
        'kalion.layout.navbar_density'                       => 'normal',
        'kalion.layout.navbar_title_spacing'                 => 'none',
        'kalion.layout.main_gap'                             => 20,
        'kalion.layout.default_sidebar_state'                => null,
        'kalion.layout.sidebar_state_per_page'               => false,
        'kalion.layout.sidebar_disabled'                     => false,
        'kalion.layout.show_footer'                          => true,
        'kalion.layout.show_debug_main_border'               => false,
        'kalion.layout.logo_path'                            => 'resources/images/logo.svg',
        'kalion.layout.favicon_path'                         => 'resources/images/favicon.ico',
        'kalion.auth.enabled'                                => true,
        'kalion.auth.fake'                                   => false,
        'kalion.auth.registration'                           => true,
        'kalion.auth.password_reset'                         => true,
        'kalion.auth.redirect_users'                         => null,
        'kalion.auth.redirect_guests'                        => null,
        'kalion.auth.blades.fake'                            => 'kal::pages.auth.landing',
        'kalion.auth.blades.login'                           => 'kal::pages.auth.login',
        'kalion.auth.blades.register'                        => 'kal::pages.auth.register',
        'kalion.auth.blades.forgot_password'                 => 'kal::pages.auth.forgot-password',
        'kalion.auth.blades.reset_password'                  => 'kal::pages.auth.reset-password',
        'kalion.auth.blades.confirm_password'                => 'kal::pages.auth.confirm-password',
        'kalion.auth.actions.authenticate_user'              => AuthenticateUser::class,
        'kalion.auth.actions.create_new_user'                => CreateNewUser::class,
        'kalion.auth.actions.reset_user_password'            => ResetUserPassword::class,
        'kalion.auth.available_fields.custom.name'           => 'email',
        'kalion.auth.available_fields.custom.label'          => 'k::text.input.email',
        'kalion.auth.available_fields.custom.type'           => 'email',
        'kalion.auth.available_fields.custom.placeholder'    => 'name@company.com',
        'kalion.auth.abilities_enabled'                      => true,
        'kalion.auth.display_role_in_exception'              => false,
        'kalion.auth.display_permission_in_exception'        => false,
        'kalion.auth.guards.web.model'                       => User::class,
        'kalion.auth.guards.web.entity'                      => UserEntity::class,
        'kalion.auth.guards.web.query_ability_resolver'      => null,
        'kalion.auth.guards.web.login_field'                 => 'email',
        'kalion.auth.guards.web.pivot_table'                 => 'role_user',
        'kalion.auth.guards.web.foreign_key'                 => 'user_id',
        'kalion.auth.guards.api.model'                       => ApiUser::class,
        'kalion.auth.guards.api.entity'                      => ApiUserEntity::class,
        'kalion.auth.guards.api.query_ability_resolver'      => null,
        'kalion.auth.guards.api.login_field'                 => 'name',
        'kalion.auth.guards.api.pivot_table'                 => 'api_role_user',
        'kalion.auth.guards.api.foreign_key'                 => 'api_user_id',
        'kalion.process.status_should_use_cache'             => true,
        'kalion.command.start.version_node'                  => '>=20.11.1',
        'kalion.command.start.package_in_develop'            => false,
        'kalion.command.start.keep_migrations_date'          => false,
        'kalion.exceptions.http.show_logout_form'            => false,
        'kalion.filters.tabulator.driver'                    => 'eloquent',
        'kalion.cooldown.cache_store'                        => null,
    ];

    protected array $registry     = [];
    protected array $priority     = [];
    protected array $scanPackages = [];
    protected array $afterApply   = [];
    protected bool  $applied      = false;

    /**
     * Keys read before the overrides are applied (while registering the providers or loading the routes),
     * so they can only be changed in the config file or the .env.
     */
    protected static array $notOverridable = [
        'kalion.provider.register_routes',
        'kalion.auth.enabled',
        'kalion.auth.registration',
        'kalion.auth.password_reset',
    ];

    public static function getDefaults(): array
    {
        return static::$defaults;
    }

    public static function getNotOverridable(): array
    {
        return static::$notOverridable;
    }

    public function getRegistry(): array
    {
        return $this->registry;
    }

    public function getOrderedIdentifiers(): array
    {
        $keys = array_keys($this->registry);

        // Si no hay prioridad definida, devolvemos las keys tal cual
        if (empty($this->priority)) {
            return $keys;
        }

        // Mapeamos la prioridad a índices [nombre => orden] para búsqueda O(1)
        $priorityOrder = array_flip($this->priority);

        usort($keys, function (string $a, string $b) use ($priorityOrder): int {
            // Obtenemos la posición o asignamos el final (PHP_INT_MAX)
            $posA = $priorityOrder[$a] ?? PHP_INT_MAX;
            $posB = $priorityOrder[$b] ?? PHP_INT_MAX;

            // El operador <=> devuelve -1, 0 o 1
            return $posA <=> $posB;
        });

        return $keys;
    }

    public function getScanPackages(): array
    {
        $packages = config('kalion.packages_to_scan_for_jobs');
        $merged   = array_merge(
            is_array($packages) ? $packages : explode(';', (string)$packages),
            $this->scanPackages
        );

        return array_values(array_filter($merged));
    }

    public function setPriority(array $priority): void
    {
        $this->priority = $priority;
    }

    public function override(array $overrides, string $identifier): void
    {
        $notOverridable = array_values(array_intersect(array_keys($overrides), static::$notOverridable));

        if ($notOverridable) {
            throw new InvalidValueException(sprintf(
                'The config keys [%s] (override "%s") can\'t be changed with KalionConfig::override() because they are read before the overrides are applied. Set them in the config file or the .env.',
                implode(', ', $notOverridable),
                $identifier
            ));
        }

        $this->registry[$identifier] = array_merge(
            $this->registry[$identifier] ?? [],
            $overrides
        );
    }

    public function apply(): void
    {
        $defaults = self::getDefaults();

        foreach ($this->getOrderedIdentifiers() as $id) {
            foreach ($this->registry[$id] as $key => $value) {
                if (! array_key_exists($key, $defaults)) {
                    continue;
                }

                if (config($key) === $defaults[$key]) {
                    config([$key => $value]);
                }
            }
        }

        $this->applied = true;

        foreach ($this->afterApply as $callback) {
            $callback();
        }

        // Limpiar callbacks para evitar ejecuciones duplicadas en apply() posteriores
        $this->afterApply = [];
    }

    public function afterApply(callable $callback): void
    {
        if ($this->applied) {
            $callback();
            return;
        }

        $this->afterApply[] = $callback;
    }

    public function registerPackagesToScanJobs(string|array $packages): void
    {
        $this->scanPackages = array_merge(
            $this->scanPackages,
            Arr::wrap($packages)
        );
    }

    public function redirectTo(callable|string|null $guests = null, callable|string|null $users = null): void
    {
        $guests = is_string($guests) ? fn() => $guests : $guests;
        $users  = is_string($users) ? fn() => $users : $users;

        if ($guests) {
            RedirectGuests::redirectUsing($guests);
        }

        if ($users) {
            RedirectUsers::redirectUsing($users);
        }

    }
}
