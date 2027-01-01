<?php

use Illuminate\Support\Str;
use Thehouseofel\Kalion\Core\Infrastructure\Utilities\Config\KalionConfigManager;

$defaults = KalionConfigManager::getDefaults();

return [

    /*
    |--------------------------------------------------------------------------
    | ServiceProvider Configurations
    |--------------------------------------------------------------------------
    |
    | In the following options you can configure what will be registered
    | in the ServiceProvider
    |
    | - "run_migrations": Sets whether migrations should be run with
    |                     the "php artisan migrate" command.
    |
    | - "register_routes": Sets whether package routes should be registered.
    |
    | - "stateless_requests": Define which routes or User-Agents should be treated as 100% stateless.
    |                         Kalion will force in-memory drivers (arrays) to prevent unwanted
    |                         session writes (garbage in the database) and slow database connections.
    |
    */

    'provider' => [
        'run_migrations' => (bool) env('KALION_PROVIDER_RUN_MIGRATIONS', $defaults['kalion.provider.run_migrations']),

        'register_routes' => (bool) env('KALION_PROVIDER_REGISTER_ROUTES', $defaults['kalion.provider.register_routes']),

        'stateless_requests' => [
            'paths' => env('KALION_PROVIDER_STATELESS_REQUESTS_PATHS', $defaults['kalion.provider.stateless_requests.paths']),
            'user_agents' => env('KALION_PROVIDER_STATELESS_REQUESTS_USER_AGENTS', $defaults['kalion.provider.stateless_requests.user_agents']),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Mailer Configurations
    |--------------------------------------------------------------------------
    |
    | The following options are used to configure the emails. If the sending
    | of emails is active, if the tests and the test recipients are active.
    |
    */

    'mail_is_active' => (bool) env('KALION_MAIL_IS_ACTIVE', false),

    'mail_active_tests' => (bool) env('KALION_MAIL_ACTIVE_TESTS', false),

    'mail_test_recipients' => env('KALION_MAIL_TEST_RECIPIENTS'),

    /*
    |--------------------------------------------------------------------------
    | Broadcasting
    |--------------------------------------------------------------------------
    |
    | With this option you can activate or deactivate broadcasting.
    |
    */

    'broadcasting_enabled' => (bool) env('KALION_BROADCASTING_ENABLED', $defaults['kalion.broadcasting_enabled']),

    /*
    |--------------------------------------------------------------------------
    | Calculated properties of entities
    |--------------------------------------------------------------------------
    |
    | With this option you can configure how entity relationships should behave
    | by default. When you instantiate an entity with relationships, each entity
    | can be generated in a simple way with only its basic properties or in a
    | complete way by adding the calculated properties. This can be indicated every
    | time an entity is created as a third parameter and also in the relationships
    | with the flag 's' (simple) or 'f' (full).
    |
    | With this option you can indicate how entities should behave by default.
    |
    | Supported values: "f", "s"
    |
    */

    'entity_calculated_props_mode' => env('KALION_ENTITY_CALCULATED_PROPS_MODE', $defaults['kalion.entity_calculated_props_mode']),

    /*
    |--------------------------------------------------------------------------
    | Id value object
    |--------------------------------------------------------------------------
    |
    | The following option allows you to configure the minimum value allowed
    | in the Value Object "IdVo"
    |
    */

    'minimum_value_for_id' => (int) env('KALION_MINIMUM_VALUE_FOR_ID', $defaults['kalion.minimum_value_for_id']),

    /*
    |--------------------------------------------------------------------------
    | Dates
    |--------------------------------------------------------------------------
    |
    | - "local_timezone": Timezone used to present dates to the users with the
    |                     "local()" method of the date Value Objects (DateVo,
    |                     TimestampVo, TimeVo...). For example: "Europe/Madrid".
    |
    |                     It does NOT modify Laravel's "app.timezone", which is
    |                     the one used to interpret and store dates (the
    |                     recommended value for "app.timezone" is "UTC").
    |
    |                     null = Laravel's "app.timezone".
    |
    | - "serialization_format": PHP date format returned by "jsonSerialize()" of
    |                           the date Value Objects (and therefore by
    |                           "toArray()" of entities, collections and DTOs).
    |                           For example: "d/m/Y H:i:s".
    |
    |                           null = ISO-8601 like Carbon and Eloquent
    |                           ("2026-03-29T02:30:00.000000Z" in UTC or
    |                           "2026-03-29T04:30:00.000000+02:00" if
    |                           "serialize_to_local_tz" is true).
    |
    |                           "parse()" (and therefore "hydrate()")
    |                           always accepts this format, so an entity or DTO
    |                           can be rebuilt from its own "toArray()" (formats
    |                           without some fields, like "d/m/Y", lose them).
    |                           It does not affect "from()" nor
    |                           "toBuildArray()"/"toStorageArray()", which use
    |                           the canonical format of each VO.
    |
    | - "serialize_to_local_tz": Whether "jsonSerialize()" converts the date to
    |                          the "local_timezone" (true) or not (false)
    |                          before formatting it.
    |
    |                          false = ISO-8601 in UTC and custom formats in
    |                          Laravel's "app.timezone" (like the Eloquent date
    |                          casts). Formats with the Zulu designator ("\Z")
    |                          are always in UTC.
    |
    */

    'dates' => [
        'local_timezone'        => env('KALION_DATES_LOCAL_TIMEZONE', $defaults['kalion.dates.local_timezone']),
        'serialization_format'  => env('KALION_DATES_SERIALIZATION_FORMAT', $defaults['kalion.dates.serialization_format']),
        'serialize_to_local_tz' => (bool) env('KALION_DATES_SERIALIZE_TO_LOCAL_TZ', $defaults['kalion.dates.serialize_to_local_tz']),
    ],

    /*
    |--------------------------------------------------------------------------
    | Jobs
    |--------------------------------------------------------------------------
    |
    | In the next option you can define the namespaces of the jobs of other
    | packages that you want to be able to start with the command kalion:job-dispatch {job}.
    |
    | You can define an array of strings or a string with several packages
    | separated by ";"
    |
    */

    'packages_to_scan_for_jobs' => env('KALION_PACKAGES_TO_SCAN_FOR_JOBS', ''),

    /*
    |--------------------------------------------------------------------------
    | Cookies
    |--------------------------------------------------------------------------
    |
    | Here you can configure the cookies managed by Kalion.
    | Each cookie entry (for example: "user_settings") supports:
    |
    | - "active": Enables or disables that cookie flow.
    | - "name": Cookie name sent to the browser.
    | - "duration": Lifetime in minutes.
    | - "version": Version used to invalidate old payloads.
    | - "store": CookieStore class (or container alias) responsible for payload handling.
    | - "middleware_groups": Comma-separated middleware groups where EnsureValidCookies
    |   should run (for example: "web" or "web,api").
    |
    */

    'cookies' => [

        'user_settings' => [
            'active' => (bool) env('KALION_COOKIE_USER_SETTINGS_ACTIVE', $defaults['kalion.cookies.user_settings.active']),
            'name' => env('KALION_COOKIE_USER_SETTINGS_NAME', Str::slug((string) env('APP_NAME', 'laravel')).'-user-settings'),
            'duration' => (int) env('KALION_COOKIE_USER_SETTINGS_DURATION', $defaults['kalion.cookies.user_settings.duration']),
            'version' => env('KALION_COOKIE_USER_SETTINGS_VERSION', $defaults['kalion.cookies.user_settings.version']),
            'store' => env('KALION_COOKIE_USER_SETTINGS_STORE', $defaults['kalion.cookies.user_settings.store']),
            'middleware_groups' => env('KALION_COOKIE_USER_SETTINGS_MIDDLEWARE_GROUPS', $defaults['kalion.cookies.user_settings.middleware_groups']),
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Layout
    |--------------------------------------------------------------------------
    |
    | In the following options you can configure the layout options.
    |
    */

    'layout' => [
        'default_theme' => env('KALION_LAYOUT_DEFAULT_THEME', $defaults['kalion.layout.default_theme']),

        'use_elevated_shadows' => (bool) env('KALION_LAYOUT_USE_ELEVATED_SHADOWS', $defaults['kalion.layout.use_elevated_shadows']), // por si crece: 'shadow_style' => 'default', // default | elevated | none

        'navbar_density' => env('KALION_LAYOUT_NAVBAR_DENSITY', $defaults['kalion.layout.navbar_density']), // tight | compact | normal | comfortable

        'navbar_title_spacing' => env('KALION_LAYOUT_NAVBAR_TITLE_SPACING', $defaults['kalion.layout.navbar_title_spacing']), // none | xs | sm | md | lg | xl

        'main_gap' => env('KALION_LAYOUT_MAIN_GAP', $defaults['kalion.layout.main_gap']), // Space between the navbar and the content: number (px) or CSS length (1.5rem).         Per page: <x-kal::layout.app main-gap="0">

        'default_sidebar_state' => env('KALION_LAYOUT_DEFAULT_SIDEBAR_STATE', $defaults['kalion.layout.default_sidebar_state']),  // expanded | collapsed

        'sidebar_state_per_page' => (bool) env('KALION_LAYOUT_SIDEBAR_STATE_PER_PAGE', $defaults['kalion.layout.sidebar_state_per_page']),

        'sidebar_disabled' => (bool) env('KALION_LAYOUT_SIDEBAR_DISABLED', $defaults['kalion.layout.sidebar_disabled']),

        'show_footer' => (bool) env('KALION_LAYOUT_SHOW_FOOTER', $defaults['kalion.layout.show_footer']),

        'show_debug_main_border' => (bool) env('KALION_LAYOUT_SHOW_DEBUG_MAIN_BORDER', $defaults['kalion.layout.show_debug_main_border']),

        'logo_path' => env('KALION_LAYOUT_LOGO_PATH', $defaults['kalion.layout.logo_path']),

        'favicon_path' => env('KALION_LAYOUT_FAVICON_PATH', $defaults['kalion.layout.favicon_path']),
    ],


    /*
    |--------------------------------------------------------------------------
    | Authentication Settings
    |--------------------------------------------------------------------------
    |
    | These configuration options control the authentication behavior of Kalion.
    |
    | - "enabled": Enables the Kalion auth feature (Fortify flow and guards registration).
    |              Disable it if you only use other parts of the package and Laravel's auth must remain untouched.
    | - "fake": Enables fake login mode (login with the login field only, without password).
    |           Intended for local development: it is always ignored in production.
    | - "registration": Enables the registration routes ("register") of the Fortify flow.
    | - "password_reset": Enables the password reset routes ("password.request", "password.reset"...) of the Fortify flow.
    |                     These two keys are read when the routes are registered, so they can't be changed with "KalionConfig::override()".
    | - "redirect_users": Where users are redirected after login/register and from the root route "/".
    | - "redirect_guests": Where users are redirected after logout.
    | - "blades": Views used by the Fortify flow.
    | - "actions": Actions used by the Fortify flow ("authenticate_user" must implement "AuthenticatesUsers",
    |              "create_new_user" must implement Fortify's "CreatesNewUsers" and "reset_user_password" Fortify's "ResetsUserPasswords").
    | - "available_fields": Contains all available login fields and their attributes.
    | - "abilities_enabled": Enables Kalion's abilities system, including roles and permissions. Disable it when authentication only requires the users table.
    | - "display_role_in_exception": Shows required roles in exception messages.
    | - "display_permission_in_exception": Shows required permissions in exceptions.
    | - "guards": Kalion guards, keyed by the guard name. Each guard is registered in Laravel ("auth.guards.{guard}"
    |             and "auth.providers.{provider}"), replacing any definition with the same name in "config/auth.php".
    |             The default guard is still "auth.defaults.guard" ("web" in Laravel), so it must be defined here.
    |     - "driver": Laravel guard driver ("session", "token", "sanctum"...). Default: "session".
    |     - "provider": Name of the Laravel provider (default: the guard name). It always uses the "eloquent" driver.
    |     - "model": Eloquent model of the provider (must use the "HasAbilities" model trait when abilities are enabled).
    |     - "entity": Entity returned by user() / kauth()->user() (must implement "AuthenticatableEntity").
    |     - "query_ability_resolver": Class that resolves the query roles ("is_query") at runtime
    |                                 (must implement "QueryAbilityResolver"; null = no query roles).
    |     - "login_field": Key of "available_fields" used as login field.
    |     - "pivot_table": Pivot table between the users of the guard and the roles (e.g. "role_user").
    |     - "foreign_key": Column of the pivot table that references the user (e.g. "user_id").
    |
    */

    'auth' => [
        'enabled' => (bool) env('KALION_AUTH_ENABLED', $defaults['kalion.auth.enabled']),

        'fake' => (bool) env('KALION_AUTH_FAKE', $defaults['kalion.auth.fake']),

        'registration' => (bool) env('KALION_AUTH_REGISTRATION', $defaults['kalion.auth.registration']),

        'password_reset' => (bool) env('KALION_AUTH_PASSWORD_RESET', $defaults['kalion.auth.password_reset']),

        'redirect_users' => env('KALION_AUTH_REDIRECT_USERS', $defaults['kalion.auth.redirect_users']),

        'redirect_guests' => env('KALION_AUTH_REDIRECT_GUESTS', $defaults['kalion.auth.redirect_guests']),

        'blades' => [
            'fake' => env('KALION_AUTH_BLADE_FAKE', $defaults['kalion.auth.blades.fake']),
            'login' => env('KALION_AUTH_BLADE_LOGIN', $defaults['kalion.auth.blades.login']),
            'register' => env('KALION_AUTH_BLADE_REGISTER', $defaults['kalion.auth.blades.register']),
            'forgot_password' => env('KALION_AUTH_BLADE_FORGOT_PASSWORD', $defaults['kalion.auth.blades.forgot_password']),
            'reset_password' => env('KALION_AUTH_BLADE_RESET_PASSWORD', $defaults['kalion.auth.blades.reset_password']),
            'confirm_password' => env('KALION_AUTH_BLADE_CONFIRM_PASSWORD', $defaults['kalion.auth.blades.confirm_password']),
        ],

        'actions' => [
            'authenticate_user' => env('KALION_AUTH_ACTION_AUTHENTICATE_USER', $defaults['kalion.auth.actions.authenticate_user']),
            'create_new_user' => env('KALION_AUTH_ACTION_CREATE_NEW_USER', $defaults['kalion.auth.actions.create_new_user']),
            'reset_user_password' => env('KALION_AUTH_ACTION_RESET_USER_PASSWORD', $defaults['kalion.auth.actions.reset_user_password']),
        ],

        'available_fields' => [
            'id' => [
                'name' => 'id',
                'label' => 'k::text.input.id',
                'type' => 'text',
                'placeholder' => 'Id',
            ],
            'email' => [
                'name' => 'email',
                'label' => 'k::text.input.email',
                'type' => 'email',
                'placeholder' => 'name@company.com', // you@somewhere.com
            ],
            'matricula' => [
                'name' => 'matricula',
                'label' => 'k::text.input.matricula',
                'type' => 'text',
                'placeholder' => 'Matricula',
            ],
            'name' => [
                'name' => 'name',
                'label' => 'k::text.input.name',
                'type' => 'text',
                'placeholder' => 'Name',
            ],
            'custom' => [
                'name' => env('KALION_AUTH_FIELD_CUSTOM_NAME', $defaults['kalion.auth.available_fields.custom.name']),
                'label' => env('KALION_AUTH_FIELD_CUSTOM_LABEL', $defaults['kalion.auth.available_fields.custom.label']),
                'type' => env('KALION_AUTH_FIELD_CUSTOM_TYPE', $defaults['kalion.auth.available_fields.custom.type']),
                'placeholder' => env('KALION_AUTH_FIELD_CUSTOM_PLACEHOLDER', $defaults['kalion.auth.available_fields.custom.placeholder']), // you@somewhere.com
            ]
        ],

        'abilities_enabled' => (bool) env('KALION_AUTH_ABILITIES_ENABLED', $defaults['kalion.auth.abilities_enabled']),

        'display_role_in_exception' => (bool) env('KALION_AUTH_DISPLAY_ROLE_IN_EXCEPTION', $defaults['kalion.auth.display_role_in_exception']),

        'display_permission_in_exception' => (bool) env('KALION_AUTH_DISPLAY_PERMISSION_IN_EXCEPTION', $defaults['kalion.auth.display_permission_in_exception']),

        'guards' => [

            'web' => [
                'driver' => 'session',
                'provider' => 'users',
                'model' => env('KALION_AUTH_GUARD_WEB_MODEL', $defaults['kalion.auth.guards.web.model']),
                'entity' => env('KALION_AUTH_GUARD_WEB_ENTITY', $defaults['kalion.auth.guards.web.entity']),
                'query_ability_resolver' => env('KALION_AUTH_GUARD_WEB_QUERY_ABILITY_RESOLVER', $defaults['kalion.auth.guards.web.query_ability_resolver']),
                'login_field' => env('KALION_AUTH_GUARD_WEB_LOGIN_FIELD', $defaults['kalion.auth.guards.web.login_field']),
                'pivot_table' => env('KALION_AUTH_GUARD_WEB_PIVOT_TABLE', $defaults['kalion.auth.guards.web.pivot_table']),
                'foreign_key' => env('KALION_AUTH_GUARD_WEB_FOREIGN_KEY', $defaults['kalion.auth.guards.web.foreign_key']),
            ],

            'api' => [
                'driver' => 'session',
                'provider' => 'api_users',
                'model' => env('KALION_AUTH_GUARD_API_MODEL', $defaults['kalion.auth.guards.api.model']),
                'entity' => env('KALION_AUTH_GUARD_API_ENTITY', $defaults['kalion.auth.guards.api.entity']),
                'query_ability_resolver' => env('KALION_AUTH_GUARD_API_QUERY_ABILITY_RESOLVER', $defaults['kalion.auth.guards.api.query_ability_resolver']),
                'login_field' => env('KALION_AUTH_GUARD_API_LOGIN_FIELD', $defaults['kalion.auth.guards.api.login_field']),
                'pivot_table' => env('KALION_AUTH_GUARD_API_PIVOT_TABLE', $defaults['kalion.auth.guards.api.pivot_table']),
                'foreign_key' => env('KALION_AUTH_GUARD_API_FOREIGN_KEY', $defaults['kalion.auth.guards.api.foreign_key']),
            ],

        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Processes
    |--------------------------------------------------------------------------
    |
    | The following option allows you to set whether the ProcessChecker class
    | will save the results in the Laravel cache.
    |
    */

    'process' => [
        'status_should_use_cache' => (bool) env('KALION_PROCESS_STATUS_SHOULD_USE_CACHE', $defaults['kalion.process.status_should_use_cache']),
    ],

    /*
    |--------------------------------------------------------------------------
    | Commands
    |--------------------------------------------------------------------------
    |
    | The following options allow you to configure the "kalion:start" command.
    |
    */

    'command' => [
        'start' => [
            'version_node' => env('KALION_COMMAND_START_VERSION_NODE', $defaults['kalion.command.start.version_node']),
            'package_in_develop' => (bool) env('KALION_COMMAND_START_PACKAGE_IN_DEVELOP', $defaults['kalion.command.start.package_in_develop']),
            'keep_migrations_date' => (bool) env('KALION_COMMAND_START_KEEP_MIGRATIONS_DATE', $defaults['kalion.command.start.keep_migrations_date']),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Logging
    |--------------------------------------------------------------------------
    |
    | The following options allow you to configure custom logging levels
    |
    */

    'logging' => [
        'queues_level' => env('LOG_LEVEL', 'debug'),
        'loads_level' => env('LOG_LEVEL', 'debug'),
    ],


    /*
    |--------------------------------------------------------------------------
    | Exceptions
    |--------------------------------------------------------------------------
    |
    | The following options allow you to configure exception behaviors.
    |
    */

    'exceptions' => [
        'http' => [
            'show_logout_form' => (bool) env('KALION_EXCEPTIONS_HTTP_SHOW_LOGOUT_FORM', $defaults['kalion.exceptions.http.show_logout_form']),
        ],
    ],


    /*
    |--------------------------------------------------------------------------
    | Tabulator filter
    |--------------------------------------------------------------------------
    |
    | The following options allow you to configure tabulator filter.
    | For now, it only accepts "eloquent".
    |
    */

    'filters' => [
        'tabulator' => [
            'driver' => env('KALION_FILTER_TABULATOR_DRIVER', $defaults['kalion.filters.tabulator.driver']),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Cooldown
    |--------------------------------------------------------------------------
    |
    | The following options allow you to configure the Cooldown feature,
    | which ensures a process runs only once within a given time window,
    | using atomic locks to prevent concurrent executions.
    |
    | - "cache_store": The cache store used for locks and timestamps.
    |                  null = Laravel's default store.
    |                  Recommended: "redis" in multi-process environments.
    |
    */

    'cooldown' => [
        'cache_store' => env('KALION_COOLDOWN_CACHE_STORE', $defaults['kalion.cooldown.cache_store']),
    ],
];
