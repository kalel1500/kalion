# Release Notes

## [Unreleased](https://github.com/kalel1500/kalion/compare/v0.76.0-beta.0...master)

## [v0.76.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.75.0-beta.0...v0.76.0-beta.0) - 2026-12-01

### Migration notes

#### 1. AuthFlow: configuración de registro y recuperación de contraseña

Las claves `kalion.auth.show_register_link` y `kalion.auth.show_password_reset_link` se sustituyen por `kalion.auth.registration` y `kalion.auth.password_reset`. Ahora no solo ocultan el enlace: activan o desactivan la funcionalidad de Fortify (y sus rutas).

* `KALION_AUTH_SHOW_REGISTER_LINK` → `KALION_AUTH_REGISTRATION`
* `KALION_AUTH_SHOW_PASSWORD_RESET_LINK` → `KALION_AUTH_PASSWORD_RESET`

Si tienes publicada la configuración de Kalion, renombra las claves en `config/kalion.php`. Estas dos claves se leen al registrar las rutas, por lo que solo se pueden cambiar en la configuración o el `.env` (no con `KalionConfig::override()`, ver Migration note 5).

#### 2. AuthFlow: clases renombradas o movidas

Solo afecta si referencias estas clases en tu aplicación (namespace base `Thehouseofel\Kalion\Features\AuthFlow\Infrastructure`):

* `FortifyServiceProvider` → `AuthFlowServiceProvider`
* `Responses\KalionLoginResponse` → `Http\Responses\LoginResponse` (igual para `Logout` y `Register`)
* `Traits\PasswordValidationRules` → `Actions\Concerns\PasswordValidationRules`

#### 3. AuthFlow: acciones personalizadas

* La acción configurada en `kalion.auth.actions.authenticate_user` debe implementar el contrato `Contracts\AuthenticatesUsers` (`authenticate(Request $request): ?Authenticatable`).
* Si tienes una acción `reset_user_password` propia que extienda la de Kalion, `reset()` recibe ahora `Model&Authenticatable $user` (antes `Illuminate\Foundation\Auth\User`).

#### 4. AuthFlow: funcionalidades de Fortify

Kalion configura `fortify.features` y solo activa el registro y la recuperación de contraseña (las únicas con vistas y acciones en Kalion). Si necesitas otras funcionalidades de Fortify (verificación de email, 2FA, etc.), añádelas en el `register()` de un service provider de tu aplicación y define sus vistas y acciones.

#### 5. Claves que no se pueden sobrescribir con `KalionConfig::override()`

`KalionConfig::override()` lanza una `InvalidValueException` si recibe `kalion.auth.enabled`, `kalion.provider.register_routes`, `kalion.auth.registration` o `kalion.auth.password_reset`. Antes se ignoraban sin avisar. Si las sobrescribes, quítalas del override y defínelas en `config/kalion.php` o en el `.env`.

### Added

* AuthFlow: vista de confirmación de contraseña (`kal::pages.auth.confirm-password`, configurable en `kalion.auth.blades.confirm_password`). Antes la ruta `password.confirm` de Fortify devolvía un error 500 al no tener vista.
* AuthFlow: contrato `Contracts\AuthenticatesUsers` para la acción `authenticate_user`.
* AuthFlow: clase `FakeLogin` (`FakeLogin::enabled()`) que centraliza si el login *fake* está activo.
* AuthFlow: la página de login muestra el mensaje de estado de la sesión (por ejemplo, tras restablecer la contraseña).
* AuthFlow: tests de la funcionalidad (`tests/Feature/Features/AuthFlow`).

### Changed

* (breaking) AuthFlow: `kalion.auth.registration` y `kalion.auth.password_reset` activan o desactivan las funcionalidades (y las rutas) de Fortify en lugar de ocultar solo los enlaces (ver Migration notes). Los enlaces de la vista de login se muestran según la ruta exista (`Route::has()`).
* (breaking) AuthFlow: reorganización de clases (ver Migration notes). El service provider registra el de Fortify, configura Fortify (`features`, `limiters.login`, `username`) y enlaza las respuestas y la `LoginRequest`.
* (breaking) AuthFlow: el login *fake* se ignora en producción (`kalion.auth.fake` solo funciona fuera de `production`).
* (breaking) AuthFlow: las respuestas JSON coinciden con las de Fortify: logout devuelve `204` y registro `201`.
* AuthFlow: `AuthenticateUser` usa el *user provider* del guard de Fortify (`retrieveByCredentials()`, `validateCredentials()` y `rehashPasswordIfRequired()`), por lo que respeta la columna de contraseña del modelo y re-hashea las contraseñas si es necesario.
* AuthFlow: `CreateNewUser` usa el modelo del guard de Fortify (`kauth()->modelClass()`) en lugar de una clase fija y valida `terms` con `accepted`.
* AuthFlow: `fortify.username` se sincroniza con el `login_field` del guard de Fortify después de aplicar la configuración de Kalion.
* AuthFlow: la configuración de Kalion que usa Fortify (vistas, acciones y campo de login) se lee después de aplicar los overrides (`KalionConfig::afterApply()`), por lo que se respetan los overrides de `KalionConfig` (salvo `registration` y `password_reset`, ver Migration notes).
* (breaking) Config: `KalionConfig::override()` lanza una `InvalidValueException` con las claves que se leen antes de aplicar los overrides y, por tanto, no se pueden sobrescribir: `kalion.auth.enabled`, `kalion.provider.register_routes`, `kalion.auth.registration` y `kalion.auth.password_reset` (ver Migration notes). La lista se obtiene con `KalionConfigManager::getNotOverridable()`.
* `kalion()->redirectGuestsTo()`, `kalion()->redirectUsersTo()` y `Redirector::redirectTo()` devuelven `string` en lugar de `?string` (nunca devolvían `null`). Los callbacks de `KalionConfig::redirectTo()` deben devolver un `string`.

### Removed

* (breaking) Configuración `kalion.auth.show_register_link` y `kalion.auth.show_password_reset_link` (sustituidas por `kalion.auth.registration` y `kalion.auth.password_reset`).
* (breaking) Clases `FortifyServiceProvider`, `Responses\Kalion*Response` y `Traits\PasswordValidationRules` de AuthFlow (ver Migration notes).
* AuthFlow: los rate limiters `two-factor` y `passkeys`, que no se usaban.
* Traducción `auth.user_not_found`, que no se usaba.

### Fixed

* Config: `kalion.provider.run_migrations` no respetaba `KalionConfig::override()`. Las migraciones del paquete se cargan ahora dentro de `KalionConfig::afterApply()`.
* Config: los nombres de los parámetros de `KalionConfig::redirectTo()` en el docblock de la fachada (`$guests` y `$users`).
* AuthFlow: en modo *fake* la contraseña es opcional. Antes se podía usar cualquier contraseña, pero había que enviarla, por lo que la vista *fake* por defecto (`landing`), que no tiene campo de contraseña, no permitía iniciar sesión.
* AuthFlow: el rate limiter `login` no se aplicaba (`fortify.limiters.login` era `null`).
* AuthFlow: el rate limiter `login` lanzaba un `TypeError` (error 500) si la petición no tenía el campo de usuario.
* AuthFlow: se exponían rutas de Fortify sin vistas ni acciones en Kalion (verificación de email, perfil, 2FA, passkeys…), que devolvían errores 500.
* AuthFlow: la ruta de registro seguía accesible aunque se ocultase el enlace.
* AuthFlow: `AuthenticateUser` usaba siempre la columna `password` y `ResetUserPassword` solo aceptaba `Illuminate\Foundation\Auth\User`.

## [v0.75.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.74.0-beta.0...v0.75.0-beta.0) - 2026-12-31

### Migration notes

#### 1. Configuración de Auth: `kalion.auth.providers` pasa a `kalion.auth.guards`

Ahora los guards se configuran por completo en Kalion. Cada guard se registra en Laravel (`auth.guards.{guard}` y su provider en `auth.providers.{provider}`), por lo que ya no hace falta definirlos en `config/auth.php`.

Si tienes publicada la configuración de Kalion:

Antes:

```php
'providers' => [
    'users' => [
        'model' => ...,
        'entity' => ...,
        'ability_repository' => ...,
        'field' => 'email',
    ],
    'api_users' => [...],
],
```

Ahora:

```php
'guards' => [
    'web' => [
        'driver' => 'session',
        'provider' => 'users',
        'model' => ...,
        'entity' => ...,
        'query_ability_resolver' => ...,
        'login_field' => 'email',
        'pivot_table' => 'role_user',
        'foreign_key' => 'user_id',
    ],
    'api' => [
        'driver' => 'session',
        'provider' => 'api_users',
        ...
        'pivot_table' => 'api_role_user',
        'foreign_key' => 'api_user_id',
    ],
],
```

Las claves `pivot_table` y `foreign_key` (nuevas) indican la tabla pivote entre los usuarios del guard y los roles. Las usan las relaciones del trait `HasAbilities` de los modelos y las migraciones de Kalion; la tabla pivote apunta a la clave primaria del `model` del guard. Con los valores por defecto las tablas son las mismas que antes.

Variables de entorno renombradas:

* `KALION_AUTH_PROVIDER_USERS_MODEL` -> `KALION_AUTH_GUARD_WEB_MODEL`
* `KALION_AUTH_PROVIDER_USERS_ENTITY` -> `KALION_AUTH_GUARD_WEB_ENTITY`
* `KALION_AUTH_PROVIDER_USERS_ABILITY_REPOSITORY` -> `KALION_AUTH_GUARD_WEB_QUERY_ABILITY_RESOLVER`
* `KALION_AUTH_PROVIDER_USERS_FIELD` -> `KALION_AUTH_GUARD_WEB_LOGIN_FIELD`
* Lo mismo para `api_users`: `KALION_AUTH_PROVIDER_API_USERS_*` -> `KALION_AUTH_GUARD_API_*`.
* Nuevas: `KALION_AUTH_GUARD_{WEB|API}_PIVOT_TABLE` y `KALION_AUTH_GUARD_{WEB|API}_FOREIGN_KEY`.

Si habías añadido guards propios en `config/auth.php` que usaban los providers de Kalion, defínelos ahora en `kalion.auth.guards` (los que tengan el mismo nombre que uno de Kalion se sobrescriben). El guard por defecto de Laravel (`auth.defaults.guard`) tiene que estar definido en `kalion.auth.guards`.

#### 2. El repositorio de roles *query* pasa a ser un `QueryAbilityResolver`

La clase configurada en `ability_repository` ahora se configura en `query_ability_resolver` y debe implementar `Features\Auth\Domain\Contracts\QueryAbilityResolver`. Lo más sencillo es extender `AbstractQueryAbilityResolver`, que sigue llamando al método con el nombre del rol (o permiso) con el usuario y los parámetros, así que los métodos existentes no cambian:

Antes:

```php
class UserAbilityRepository
{
    public function is_important_group(UserEntity $user, int $groupId): bool { ... }
}
```

Ahora:

```php
use Thehouseofel\Kalion\Features\Auth\Domain\Support\AbstractQueryAbilityResolver;

class UserAbilityRepository extends AbstractQueryAbilityResolver
{
    public function is_important_group(UserEntity $user, int $groupId): bool { ... }
    // también vale en camelCase: isImportantGroup(...)
}
```

Basta con que la clase extienda `AbstractQueryAbilityResolver` y haga las consultas en sus métodos (como hacía el repositorio). Opcionalmente puede recibir dependencias (por ejemplo repositorios) por constructor, porque se resuelve con el contenedor.

#### 3. Roles y permisos estáticos del usuario

Las entidades de usuario ya no guardan los arrays `is`/`can` ni se rellenan al resolver el usuario (se calculan solo cuando se piden).

Antes:

```php
user()->toArray(true, true); // ['id' => ..., 'is' => [...], 'can' => [...]]
```

Ahora:

```php
user()->toArrayWithAbilities(); // ['id' => ..., 'is' => [...], 'can' => [...]]
```

#### 4. Métodos renombrados o eliminados

* `kauth()->getLoginFieldData()` -> `kauth()->loginField()`
* `kauth()->getClassUserModel()` -> `kauth()->modelClass()`
* `kauth()->getClassUserEntity()` -> `kauth()->entityClass()`
* `kauth()->getClassAbilityRepository()`: eliminado.
* `$user->all_permissions()` -> `$user->hasAllPermissions()`
* `$role->getIsQuery()` -> `$role->isQuery()` (en `PermissionEntity` se elimina).
* `$user->getGuard()`/`setGuard()` (trait `HasGuard`): eliminados.

#### 5. Entidades de usuario propias

Si tu entidad no usa el trait `HasAbilities` del dominio, debe implementar los nuevos métodos de `AuthenticatableEntity`. Si construyes la entidad a mano (fuera de `user()`), ahora necesita la relación `roles.permissions` en lugar de `roles` y `permissions.roles` (y `setQueryAbilityResolver()`/`setAbilityCatalog()` si usas roles *query* o `toArrayWithAbilities()`):

Antes:

```php
UserEntity::from($model->load('roles', 'permissions.roles')->toArray())->with(['roles', 'permissions.roles']);
```

Ahora:

```php
UserEntity::from($model->load('roles.permissions')->toArray())->with(['roles.permissions']);
```

#### 6. Relación `permissions()` de los modelos de usuario

El trait `HasAbilities` de los modelos ya no define la relación `permissions()` y Kalion ya no depende de `staudenmeir/eloquent-has-many-deep`. Si la usabas (por ejemplo en `whereHas('permissions', ...)`), usa la relación de los roles:

Antes:

```php
User::whereHas('permissions', fn($query) => $query->where('name', 'edit_posts'));
```

Ahora:

```php
User::whereHas('roles.permissions', fn($query) => $query->where('name', 'edit_posts'));
```

O instala el paquete en tu aplicación y define la relación en tu modelo:

```php
use Staudenmeir\EloquentHasManyDeep\HasRelationships;

public function permissions(): \Staudenmeir\EloquentHasManyDeep\HasManyDeep
{
    return $this->hasManyDeepFromRelations($this->roles(), (new Role)->permissions());
}
```

#### 7. Columna `all_permissions` de `roles` renombrada a `has_all_permissions`

La columna de la tabla `roles` (y la propiedad de `RoleEntity`) pasa a llamarse `has_all_permissions`, coherente con `hasAllPermissions()`. Crea una migración en tu aplicación:

```php
Schema::table('roles', function (Blueprint $table) {
    $table->renameColumn('all_permissions', 'has_all_permissions');
});
```

Y actualiza los seeders o consultas que usen la columna (`Role::query()->create(['name' => 'admin', 'has_all_permissions' => true])`) y los accesos a `$role->all_permissions` (`$role->has_all_permissions` o `$role->hasAllPermissions()`).

#### 8. Nueva columna `has_all_roles` en `permissions`

`PermissionEntity` necesita la nueva columna `has_all_roles`. Crea una migración en tu aplicación:

```php
Schema::table('permissions', function (Blueprint $table) {
    $table->boolean('has_all_roles')->default(false);
});
```

### Added

* Nuevo contrato de dominio `QueryAbilityResolver` (y la clase base `Domain\Support\AbstractQueryAbilityResolver`) para resolver los roles y permisos *query*. El `EntityGuard` lo inyecta en la entidad, por lo que el trait `HasAbilities` del dominio ya no depende de la infraestructura (`app()`, `kauth()`, repositorios).
* Nuevos métodos en `AuthenticatableEntity`: `roles()`, `permissions()`, `hasAllPermissions()`, `toArrayWithAbilities()`, `setQueryAbilityResolver()` y `setAbilityCatalog()`. `permissions()` y `hasAllPermissions()` son propiedades computadas (`#[Computed]`).
* Nuevo contrato de dominio `AbilityCatalog` (todos los roles y permisos), usado por `toArrayWithAbilities()`, con la implementación `Domain\Support\RepositoryAbilityCatalog` (lee los repositorios una sola vez y solo cuando se necesita). El guard lo inyecta en la entidad.
* Nuevos métodos en el contrato `Guard` (`kauth()` / `kauth($guard)`): `name()`, `check()`, `guest()`, `id()`, `loginField()`, `modelClass()` y `entityClass()`. `AuthFactory` añade `getDefaultGuard()`.
* Nuevos métodos en `RoleEntity`: `isQuery()`, `hasAllPermissions()` y `hasPermission(string $permission)` (también es `true` si el rol tiene `has_all_permissions`).
* Nuevas claves `pivot_table` y `foreign_key` en cada guard de `kalion.auth.guards` (ver Migration notes). El trait `HasAbilities` de los modelos las lee del guard cuyo `model` es el modelo, y se pueden sobrescribir con `getRolePivotTable()` y `getRolePivotForeignKey()`. La relación `roles()` usa la clave primaria del modelo (para usar uuid/ulid, publica las migraciones y usa los traits nativos `HasUuids`/`HasUlids` en tu modelo).
* Los métodos de `AbstractQueryAbilityResolver` pueden tener el nombre exacto de la habilidad (`is_important_group`) o su versión camelCase (`isImportantGroup`).
* Nueva columna `has_all_roles` en la tabla `permissions` (ver Migration notes) y método `PermissionEntity::hasAllRoles()`. Un permiso con `has_all_roles` lo otorgan todos los roles sin enlazarlo en `permission_role` (por ejemplo `see_logs` para cualquier usuario con algún rol). El trait `HasAbilities` lo tiene en cuenta en `can()`/`canAny()` (si solo lo otorgan roles *query* se resuelve con el permiso) y en `toArrayWithAbilities()`. Si el permiso no está asignado a los roles del usuario se busca en el `AbilityCatalog` (sin catálogo no se tiene en cuenta).
* Nuevo campo `name` en `kalion.auth.available_fields` (usado por el guard `api`).
* El middleware `ability` acepta ahora `isAny` y `canAny` y un tercer parámetro opcional con el guard (`ability:canAny,edit_posts|delete_posts,api`).
* Tests de la feature Auth (guards, contenedor, roles, permisos, roles *query* con parámetros simples y listas, `toArrayWithAbilities()`, tablas pivote, `ApiUser` y middleware).

### Changed

* (breaking) Se ha rediseñado la configuración de Auth en `kalion.auth.guards` (ver Migration notes). Las claves `driver` y `provider` son opcionales (por defecto `session` y el nombre del guard). El `EntityGuard` lee la configuración en cada llamada, por lo que los cambios en tiempo de ejecución (tests, `KalionConfig`) se respetan.
* (breaking) Lógica de las habilidades del trait `HasAbilities` del dominio:
    * Los permisos se comprueban a través de los roles del usuario (relación `roles.permissions`). Un permiso solo se resuelve con el `QueryAbilityResolver` si el usuario lo tiene únicamente a través de roles *query*; antes bastaba con que el permiso perteneciera a cualquier rol *query* (aunque no fuera del usuario).
    * `hasAllPermissions()` solo tiene en cuenta los roles estáticos con `has_all_permissions`. Un rol *query* con `has_all_permissions` se resuelve en cada comprobación (`can()`) con el rol y los parámetros de la comprobación.
    * Si hace falta resolver una habilidad *query* y el guard no tiene resolver se lanza una `RequiredDefinitionException` que indica la clave a configurar.
* (breaking) El middleware `ability` lanza `AuthenticationException` de Laravel si el usuario no está autenticado (redirige al login o devuelve 401) en lugar de `UnauthorizedException` (403), y usa el guard indicado en vez del guard por defecto de `auth()`.
* (breaking) `kauth()` devuelve los contratos `AuthFactory|Guard` y `user()` acepta el guard tipado (`?string`). `AuthFactory` se registra como *scoped* (una instancia del `AuthManager` por petición) y el manager crea cada guard con el contenedor (`Guard::class` con el parámetro `name`, enlazado a `EntityGuard`), por lo que la implementación se puede sustituir con `bind(Guard::class, MyGuard::class)`.
* (breaking) Las migraciones crean las tablas pivote `role_user` y `api_role_user` con la configuración del guard (`pivot_table` y `foreign_key`), y la clave foránea apunta a la tabla y la clave primaria del `model` del guard.
* (breaking) `RoleRepository` y `PermissionRepository` solo tienen `all()` y `findByName()` (el parámetro de `PermissionRepository::findByName()` se renombra a `$name`).
* (breaking) La columna `all_permissions` de la tabla `roles` y la propiedad `RoleEntity::$all_permissions` se renombran a `has_all_permissions` (ver Migration notes).
* Si `login_field` no existe en `kalion.auth.available_fields` se lanza una `RequiredDefinitionException` en lugar de usar `email` sin avisar.

### Removed

* (breaking) Configuración `kalion.auth.providers` (sustituida por `kalion.auth.guards`).
* (breaking) Trait `Features\Auth\Domain\Objects\Entities\Concerns\HasGuard`.
* (breaking) Del trait `HasAbilities` del dominio: `fillStaticAbilities()`, `all_permissions()` (y la propiedad computada `all_permissions`), las propiedades `$is`/`$can` y la sobrescritura de `toArray($addPermissions, $addRoles)`.
* (breaking) `getIsQuery()` de `AbilityEntity`, `RoleEntity` (y la propiedad computada que añadía a `toArray()`) y `PermissionEntity`.
* (breaking) `searchStatic()` de `RoleRepository`, `PermissionRepository` y sus implementaciones Eloquent.
* (breaking) Relación `permissions()` del trait `HasAbilities` de los modelos y la dependencia `staudenmeir/eloquent-has-many-deep` (solo se usaba para esa relación; los permisos del usuario se obtienen a través de `roles.permissions`). Ver Migration notes.
* (breaking) `kauth()->staticAbilities()` (sustituido por `user()->toArrayWithAbilities()`).
* (breaking) Métodos del guard `getLoginFieldData()`, `getClassUserModel()`, `getClassUserEntity()` y `getClassAbilityRepository()` (ver Migration notes).
* (breaking) `UnauthorizedException::missingTraitHasAbilities()` y `UnauthorizedException::notLoggedIn()`, y las traducciones `k::auth.missing_trait_has_abilities` y `k::auth.not_logged_in`.

### Fixed

* El usuario autenticado se cacheaba para siempre en un `AuthManager` *singleton*: con Octane podía devolverse el usuario de otra petición y tras un logout, un login o `actingAs()` se seguía devolviendo el usuario anterior. Ahora el manager es *scoped* y la entidad se reconstruye cuando cambia el usuario de Laravel.
* Los roles y permisos de `ApiUser` no funcionaban: la relación `roles()` buscaba la tabla `api_user_role` (la migración crea `api_role_user`) y `permissions()` usaba siempre `role_user`.
* Al resolver el usuario se hacían dos consultas extra en cada petición (`searchStatic()` de roles y permisos) para rellenar los arrays `is`/`can`, aunque no se usaran. Además, el criterio de permiso estático de `PermissionRepository::searchStatic()` no coincidía con el de `getIsQuery()`.
* El middleware `ability` comprobaba la autenticación con el guard por defecto de `auth()` aunque el usuario se resolviera con otro.

## [v0.74.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.73.0-beta.0...v0.74.0-beta.0) - 2026-12-31

### Migration notes

#### 1. Las excepciones ya no guardan un `ExceptionContextDto`

Las excepciones de Kalion ahora solo guardan sus datos (`statusCode`, `data`, `success` y `debugData`) y la respuesta (título, mensaje traducido, trace, etc.) se construye al renderizar, en la capa de infraestructura. Por ello se eliminan `ExceptionContextDto` y el método `getExceptionContext()` de `KalionExceptionInterface`.

Si solo lanzas las excepciones y llamas a `ExceptionHandler::handle()` no tienes que cambiar nada.

Si leías los datos de la excepción a través del contexto:

Antes:

```php
$e->getExceptionContext()->data;
$e->getExceptionContext()->success;
$e->getExceptionContext()->debugData;
$e->getExceptionContext()->toArray();
```

Ahora:

```php
$e->getData();
$e->isSuccess();
$e->getDebugData();
response_json_error($e)->getData(true);
```

Si tenías clases propias que implementaban `KalionExceptionInterface` sin el trait `KalionExceptionBehavior`, sustituye `getExceptionContext()` por `getData()`, `isSuccess()` y `getDebugData()`.

#### 2. `response_json_error()`: `$throwInDebugMode` se renombra a `$includeDebugInfo`

Solo afecta si lo pasabas como argumento con nombre. El comportamiento no cambia: la información de debug se añade cuando es `true` y el modo debug está activo.

Antes:

```php
response_json_error($e, throwInDebugMode: false);
```

Ahora:

```php
response_json_error($e, includeDebugInfo: false);
```

#### 3. `$debugData` solo se recoge en modo debug

Como nunca se muestra fuera del modo debug, ahora `getDebugData()` y `context()` devuelven `[]` cuando `app.debug` está desactivado (antes se normalizaba igualmente con `VarDumper` en cada excepción lanzada).

### Added

* `KalionExceptionInterface` (y `KalionExceptionBehavior`) incorpora los métodos `getData()`, `isSuccess()` y `getDebugData()`.
* Nuevo parámetro `$headers` en el constructor de `KalionHttpException`. `getHeaders()` los devuelve y se añaden a todas las respuestas (JSON, página de error y trace de debug). Ejemplo: `new KalionHttpException(429, 'Too many attempts', headers: ['Retry-After' => '60'])`.
* Nuevas clases internas en `Infrastructure\Utilities\Exceptions`:
    * `ExceptionContext`: modelo de lectura con lo necesario para presentar cualquier `Throwable` (código de estado, título, mensaje, `data`, `headers`, `debugData`, etc.). Se construye al renderizar con `ExceptionContext::fromThrowable($e)`.
    * `ExceptionRenderer`: construye las respuestas de las excepciones (`json()`, `errorPage()` y `debugPage()`). Sustituye a la lógica que había en `ExceptionHandler`, `ExceptionContextDto` y `Debug`.

### Changed

* (breaking) Las excepciones ya no crean un `ExceptionContextDto` al instanciarse: el contexto se construye al renderizar. Así lanzar una excepción ya no traduce textos, ni lee la configuración, ni copia el trace, y los textos se traducen con el idioma de la respuesta (ver Migration notes).
* (breaking) `response_json_error()`: el parámetro `$throwInDebugMode` se renombra a `$includeDebugInfo` (ver Migration notes). Además, ahora usa `ExceptionRenderer::json()`, por lo que incluye las cabeceras de la excepción y devuelve una respuesta de error segura si `data` no se puede serializar (igual que el `ExceptionHandler`).
* (breaking) `$debugData` solo se normaliza y se guarda en modo debug (ver Migration notes).
* (breaking) `ExceptionHandler` es ahora `final`.
* `ExceptionHandler` simplificado: delega el renderizado en `ExceptionRenderer` y detecta las URLs `ajax`/`fetch` con `$request->is()` en lugar de `URL::current()`.
* El título de la respuesta se obtiene de los textos de estado de Symfony (`Response::$statusTexts`), salvo `419` (`Page Expired`) y `500` (`Server Error`), igual que las páginas de error de Laravel.
* `Domain\Support\Random\WeightedGenerator` se mueve a `Domain\Support\Internal\WeightedGenerator` (es un detalle interno de `Random::weighted()`). Se elimina la carpeta `Support\Random`.
* `Domain\Support\KalionConfigReader` se mueve a `Domain\KalionConfigReader` (junto a `KalionKernel`, que es quien la usa). Si la importabas (por ejemplo, como type-hint del resultado de `kalion()->config()`), actualiza el `use`.

### Removed

* (breaking) Clase `Domain\Objects\DataObjects\ExceptionContextDto` (sustituida por la clase interna `Infrastructure\Utilities\Exceptions\ExceptionContext`).
* (breaking) Método `getExceptionContext()` de `KalionExceptionInterface` y `KalionExceptionBehavior`.
* Clase interna `Infrastructure\Utilities\Internal\Debug` (su lógica está en `ExceptionRenderer::debugPage()`).

### Fixed

* El trace de debug renderizado por el `ExceptionHandler` (excepciones de Kalion, `HttpException` y `ModelNotFoundException`) se devolvía siempre con el código de estado `200`. Ahora usa el de la excepción (`404` en el caso de `ModelNotFoundException`).
* El callback `respond()` del `ExceptionHandler` creaba una nueva respuesta JSON y perdía sus cabeceras (por ejemplo, `Retry-After` en un `429`). Ahora modifica la respuesta original. Tampoco falla ya si el contenido JSON no es un array.
* Las `HttpException` sin mensaje (por ejemplo, `abort(404)`) devolvían un `message` vacío. Ahora devuelven el título del código de estado (`Not Found`).
* Obtener el título de un código de estado que no existe en `Response::$statusTexts` provocaba un warning. Ahora devuelve `Unknown Error`.
* `getExceptionContext()` estaba declarado como nullable pero el `ExceptionHandler` lo usaba sin comprobarlo, lo que podía provocar un `TypeError`.
* `TabulatorFilterManager` leía la clave `kalion.tabulator_filter.driver`, que no existe, por lo que ignoraba el driver configurado y siempre usaba `eloquent`. Ahora lee `kalion.filters.tabulator.driver`.
* La configuración `kalion.filters.tabulator.driver` no tomaba su valor por defecto de `KalionConfigManager::$defaults` (estaba escrito a mano en `config/kalion.php`), por lo que no se podía sobrescribir con `KalionConfig::override()`. Se añade a `$defaults`.

## [v0.73.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.72.0-beta.1...v0.73.0-beta.0) - 2026-12-28

### Migration notes

#### 1. `toMakeArray()` se sustituye por `toBuildArray()`

`toMakeArray()` venía de cuando `from()` no aceptaba propiedades que no estuvieran en el constructor. Como `from()` ya las ignora, su única función real era devolver las fechas en el formato que acepta `from()`. Se elimina (junto con la interfaz `MakeArrayable`) y su lugar lo ocupa `toBuildArray()`, que ahora existe en entidades, DTOs y colecciones (interfaz `BuildArrayable`).

Antes:

```php
ScheduleDto::from($dto->toMakeArray());
$dtos->toMakeArray();
```

Ahora:

```php
ScheduleDto::from($dto->toBuildArray());
$dtos->toBuildArray();
```

Si solo usabas `toMakeArray()` para leer los datos del DTO (y no para reconstruirlo con `from()`), usa `toArray()`.

Si tenías DTOs con `#[DisableReflection]` que sobrescribían `toMakeArray()`, renombra ese método a `toBuildArray()`.

#### 2. `toStorageValue()` se renombra a `toCanonicalString()`

El formato no tiene que ver con el almacenamiento (un DTO no se guarda): es el primero de los `$formats` del VO, el que acepta `from()`.

Antes:

```php
$vo->toStorageValue();
```

Ahora:

```php
$vo->toCanonicalString();
```

El comportamiento no cambia.

### Added

* Nueva interfaz `Domain\Contracts\BuildArrayable` con el método `toBuildArray()`, implementada por `AbstractEntity`, `AbstractDataTransferObject` y `AbstractCollectionBase`. Devuelve los datos para reconstruir el objeto con `from()`, con las fechas en su formato canónico (`toCanonicalString()`) independientemente de la configuración de serialización (`kalion.dates.serialization_*`):
    * No incluye los métodos `#[Computed]`.
    * Es recursivo: los objetos `BuildArrayable` anidados (y los items `BuildArrayable` de las colecciones) usan también su `toBuildArray()`.
    * En las entidades incluye las relaciones cargadas con `with()`, para poder volver a cargarlas tras `from()`: `PostEntity::from($post->toBuildArray())->with('comments')`.
    * `toArray()` no cambia: sigue siendo la serialización (pareja de `hydrate()`).

### Changed

* (breaking) `AbstractDateTimeVo::toStorageValue()` renombrado a `toCanonicalString()` (ver Migration notes).
* El método protegido `storageProps()` de entidades y DTOs se renombra a `buildProps()`. Lo usan `toBuildArray()` y `AbstractEntity::toStorageArray()` (cuyo resultado no cambia).
* `toCollection()` (y por tanto `pluckTo()`) construye la nueva colección con `toBuildArray()` en lugar de con `toMakeArray()`/`toArray()`.

### Removed

* (breaking) `AbstractDataTransferObject::toMakeArray()` y `AbstractCollectionDto::toMakeArray()` (usar `toBuildArray()`).
* (breaking) Interfaz `Domain\Contracts\MakeArrayable`.

### Fixed

* `toCollection()` sobre una colección de entidades fallaba si alguna fecha no estaba en un formato aceptado por su `from()` (por ejemplo, con un `kalion.dates.serialization_format` personalizado o con `DateVo`/`TimeVo`), ya que usaba `toArray()`.
* Las fechas de los DTOs y colecciones anidados dentro de un DTO no se convertían al formato de `from()` (solo las del primer nivel), por lo que el DTO no se podía reconstruir con `from()` a partir de sus propios datos.

## [v0.72.0-beta.1](https://github.com/kalel1500/kalion/compare/v0.72.0-beta.0...v0.72.0-beta.1) - 2026-12-22

### Fixed

* Corregida la firma de `AbstractCollectionBase::dot()`: ahora acepta el parámetro `$depth` (`dot($depth = INF)`) y lo reenvía a Laravel. Desde Laravel v12.55.0 `Collection::dot()` recibe `$depth`, por lo que la firma anterior (`dot()`) provocaba un error de compatibilidad al declarar la clase.

## [v0.72.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.71.0-beta.0...v0.72.0-beta.0) - 2026-12-21

> [!WARNING]
> ⚠️ ATENCIÓN: Esta versión es incompatible con Laravel v12.55.0 o superior: la firma de `AbstractCollectionBase::dot()` no coincide con la de `Illuminate\Support\Collection::dot($depth = INF)` y provoca un error fatal. Corrección disponible en la versión v0.72.0-beta.1.

### Migration notes

#### 1. `ArrayVo` es inmutable y de solo lectura

`AbstractArrayVo` (y por tanto `ArrayVo`, `ArrayNullVo` y los VOs propios que lo extiendan) ya no permite modificar su valor, ya que esas modificaciones no pasaban por la validación del VO (`validateValue()`). Ya no implementa `ArrayAccess` y se eliminan `put()`, `push()`, `forget()`, `forgetLike()` y `offsetUnsetLike()`.

Para leer se usan `get()`/`has()` (o directamente `$vo->value`) y para manipular los datos, una colección:

Antes:

```php
$vo['key'];
isset($vo['key']);
$vo->put('key', 'value')->forget('other');
```

Ahora:

```php
$vo->get('key');
$vo->has('key');
$newVo = ArrayVo::from(collect($vo->value)->put('key', 'value')->forget('other')->all());
```

También se elimina `toJson()`. Como el resto de VOs, se serializa con `json_encode()` (`JsonSerializable`) o convirtiéndolo a string:

Antes:

```php
$vo->toJson();
```

Ahora:

```php
json_encode($vo);
(string)$vo; // '' si el valor es null
```

Además:

* `count()` devuelve `0` (en lugar de `null`) si el valor es `null`.
* `has()` solo recibe una clave (antes aceptaba varias).

#### 2. Se elimina `ArrayTabulatorFiltersVo`

Se elimina la clase `ArrayTabulatorFiltersVo`, que estaba deprecada. Hay que usar `TabulatorFilterCollection` en su lugar.

#### 3. Los métodos de almacenamiento ya no mencionan la base de datos

Los datos que devuelven no son exclusivos de una base de datos (son los datos para persistir el objeto en cualquier almacenamiento), así que se renombran siguiendo el nombre de `storageProps()`:

| Antes                                                            | Ahora                                                            |
|------------------------------------------------------------------|------------------------------------------------------------------|
| `AbstractEntity::toArrayDb($keepId)`                             | `AbstractEntity::toStorageArray($keepId)`                        |
| `AbstractCollectionEntity::toArrayDb()`                          | `AbstractCollectionEntity::toStorageArray()`                     |
| `AbstractDateTimeVo::toDb()`                                     | `AbstractDateTimeVo::toStorageValue()`                           |
| `toArrayWith($fields, fromArrayDb: true)` (y `toArrayWithout()`) | `toArrayWith($fields, fromStorage: true)` (y `toArrayWithout()`) |

Antes:

```php
$this->model::query()->create($post->toArrayDb());
```

Ahora:

```php
$this->model::query()->create($post->toStorageArray());
```

El comportamiento no cambia.

### Added

* `AbstractArrayVo` implementa `Countable`.
* `AbstractEntity` implementa `Jsonable` y `Stringable` (como los DTOs y las colecciones): nuevos métodos `toJson()` y `__toString()`, que usan `jsonSerialize()`.

### Changed

* (breaking) `AbstractArrayVo` es inmutable y de solo lectura: ya no implementa `ArrayAccess`.
* (breaking) `AbstractArrayVo::count()` devuelve `int` (`0` si el valor es `null`).
* (breaking) `AbstractArrayVo::has()` solo recibe una clave (`int|string`), y `get()` acepta claves `int`.
* `AbstractValueObject::__toString()` convierte a JSON los valores serializados que son arrays u objetos (lanza `JsonException` si no se pueden codificar).
* `AbstractDataTransferObject::toJson()` usa `jsonSerialize()` en lugar de `toArray()`, por lo que sobrescribir `jsonSerialize()` también afecta a `toJson()` y a `__toString()`. Además, deja de declarar el tipo de retorno, igual que la interfaz `Jsonable`.
* (breaking) Se renombran los métodos de almacenamiento para no mencionar la base de datos (ver Migration notes):
    * `AbstractEntity::toArrayDb()` y `AbstractCollectionEntity::toArrayDb()` => `toStorageArray()`.
    * `AbstractDateTimeVo::toDb()` => `toStorageValue()`.
    * Parámetro `$fromArrayDb` de `AbstractEntity::toArrayWith()`/`toArrayWithout()` => `$fromStorage`.

### Removed

* (breaking) `AbstractArrayVo`: `put()`, `push()`, `forget()`, `forgetLike()`, `offsetUnsetLike()`, `toJson()` y los métodos de `ArrayAccess` (`offsetExists()`, `offsetGet()`, `offsetSet()`, `offsetUnset()`).
* (breaking) Clase deprecada `ArrayTabulatorFiltersVo` (usar `TabulatorFilterCollection`).

### Fixed

* `ArrayNullVo` con valor `null` lanzaba un `TypeError` al iterarlo o al llamar a `has()`/`get()`.
* `(string)` de un `ArrayVo` devolvía `"Array"` (con un warning de conversión) en lugar del JSON.
* `(string)` de un DTO lanzaba un `TypeError` si `json_encode()` fallaba (devolvía `false`). Ahora devuelve `''`.

## [v0.71.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.70.0-beta.0...v0.71.0-beta.0) - 2026-12-20

> [!WARNING]
> ⚠️ ATENCIÓN: Esta versión es incompatible con Laravel v12.55.0 o superior: la firma de `AbstractCollectionBase::dot()` no coincide con la de `Illuminate\Support\Collection::dot($depth = INF)` y provoca un error fatal. Corrección disponible en la versión v0.72.0-beta.1.

### Migration notes

#### 1. Los Value Objects definen el tipo con `TYPE` y validan con hooks

El constructor ahora está en `AbstractValueObject` y es común a todos los VOs (excepto los de fechas y JSON, que lo extienden llamando al padre). Valida en este orden: `null` (según `$nullable`), el tipo (`TYPE`), las reglas propias del VO (`validateValue()`) y, por último, transforma el valor (`normalizeValue()`). Se eliminan `checkNullable()` y el `ensureIsValidValue()` de cada clase, y el de `AbstractValueObject` pasa a ser privado.

Si tenías VOs propios que sobrescribían el constructor o `ensureIsValidValue()` solo para validar, hay que pasar la validación a `validateValue()` (que ya no recibe `null` ni valores de otro tipo, por lo que no hace falta llamar a `checkNullable()` ni comprobar `is_null()`).

Antes:

```php
class AgeVo extends AbstractIntVo
{
    protected function ensureIsValidValue(?int $value): void
    {
        $this->checkNullable($value);

        if (! is_null($value) && $value > 150) {
            throw new InvalidValueException('...');
        }
    }
}
```

Ahora:

```php
class AgeVo extends AbstractIntVo
{
    protected function validateValue(mixed $value): void
    {
        if ($value > 150) {
            throw new InvalidValueException('...');
        }
    }
}
```

Y si un VO extiende directamente `AbstractValueObject`, en lugar de definir el constructor con el tipo se define la constante `TYPE`:

Antes:

```php
class EmailVo extends AbstractValueObject
{
    public function __construct(?string $value)
    {
        $this->checkNullable($value);
        $this->value = strtolower($value);
    }
}
```

Ahora:

```php
class EmailVo extends AbstractValueObject
{
    protected const TYPE = 'string';

    protected function normalizeValue(mixed $value): string
    {
        return strtolower($value);
    }
}
```

#### 2. Cambios en la validación de algunos VOs

* `ArrayVo` (y los VOs no nulables que extienden `AbstractArrayVo`) ahora lanza `InvalidValueException` si recibe `null`.
* `new BoolVo()`/`new BoolNullVo()` solo aceptan `bool` (o `null` si es nulable) y lanzan `TypeError` con cualquier otro valor. `BoolVo::from()` acepta además `0`, `1`, `'0'` y `'1'` (los valores con los que las bases de datos devuelven los booleanos) y lanza `InvalidValueException` con cualquier otro `int` o `string`. Antes, tanto el constructor como `from()` aceptaban cualquier valor que fuera `== 0` o `== 1` (por ejemplo, `1.0` o `'1.0'`). Para datos sin tipar se sigue usando `parse()`/`hydrate()`.

  Antes:

  ```php
  new BoolVo(1);
  ```

  Ahora:

  ```php
  new BoolVo(true);
  BoolVo::from(1); // por ejemplo, con el valor leído de la BD
  ```
* `JsonVo`/`JsonNullVo` lanzan `TypeError` si el valor no es `array`, `object`, `string` (o `null` si es nulable). Antes los valores "vacíos" de otro tipo (`0`, `false`) se aceptaban y se guardaban como `null`, y el resto lanzaba `InvalidValueException`.
* Los VOs ya no dependen de `strict_types` del archivo que los crea: `new IntVo('5')` lanza `TypeError` aunque se llame desde un archivo sin `declare(strict_types=1)`.

#### 3. `Type::throwTypeError()` y las colecciones

`Type::ensureArrayOrNull()`, `Type::ensureArrayOrStringOrNull()` y `Type::throwTypeError()` reciben un nuevo parámetro opcional `$scope`. El mensaje del `TypeError` tiene ahora el formato `Class::method(): Argument #1 ($value) must be of type X, Y given, called in /file.php on line N`. Si comparabas el mensaje exacto del error, revísalo.

#### 4. Los métodos de transformación de strings se renombran, pasan a `AbstractStringVo` y son inmutables

Los métodos `toUppercase()`, `toLowercase()`, `toSlugCamel()`, `toNoSpaces()` y `toCleanString()` ya no están en `AbstractValueObject` (solo tenían sentido en los VOs de tipo `string`). Ahora están en `AbstractStringVo` con otro nombre y **no modifican el VO**: devuelven una nueva instancia (o la misma si el valor es `null`). Hay que usar el valor devuelto.

| Antes             | Ahora                |
|-------------------|----------------------|
| `toUppercase()`   | `upper()`            |
| `toLowercase()`   | `lower()`            |
| `toSlugCamel()`   | `slugCamel()`        |
| `toNoSpaces()`    | `removeWhitespace()` |
| `toCleanString()` | `onlyAlphanumeric()` |

Antes:

```php
$name = StringVo::from('Hola Mundo');
$name->toLowercase()->toNoSpaces(); // modificaba $name
echo $name->value; // 'holamundo'
```

Ahora:

```php
$name  = StringVo::from('Hola Mundo');
$clean = $name->lower()->removeWhitespace();
echo $name->value;  // 'Hola Mundo'
echo $clean->value; // 'holamundo'
```

#### 5. Cambios de nombre en `JsonVo`/`JsonNullVo`

| Antes                        | Ahora                                |
|------------------------------|--------------------------------------|
| `JsonVo::tryFromJson($json)` | `JsonVo::fromAllowingInvalid($json)` |
| `new JsonVo($json, try: true)` | `new JsonVo($json, allowInvalid: true)` |
| `->decodeAssoc()`            | `->toArray()`                        |
| `->decodeObj()`              | `->toObject()`                       |
| `->invalidJson()`            | `->isInvalid()`                      |

`tryFromJson()` no se comportaba como `tryFrom()` (no devuelve `null`, crea el VO aunque el JSON sea inválido), por lo que el nuevo nombre evita confundirlos: `tryFrom()` devuelve `null` si no se puede crear el VO y `fromAllowingInvalid()` lo crea igualmente y marca el JSON como inválido.

Además, un JSON válido que no representa un objeto o una lista (`'5'`, `'true'`, `'null'`) se considera inválido (antes, `'"a"'` ya lo era y el resto provocaba un `TypeError` interno).

### Added

* `Type::is($value, $type)` y `Type::ensure($value, $type, ...)` para validar un valor contra un tipo escrito con la sintaxis de los tipos nativos de PHP (`int`, `?array`, `array|string|null`, nombres de clase...). Como en el modo estricto de PHP, `float` también acepta `int`.
* Constante `TYPE` y hooks `validateValue()` y `normalizeValue()` en `AbstractValueObject`.

### Changed

* (breaking) Se centraliza el constructor de los Value Objects en `AbstractValueObject`:
    * Se eliminan los constructores de `AbstractStringVo`, `AbstractIntVo`, `AbstractFloatVo`, `AbstractBoolVo`, `AbstractArrayVo` y `AbstractId`. Cada uno define solo su `TYPE`. `AbstractBoolVo` define `from()` para convertir los booleanos de la BD (`0`, `1`, `'0'`, `'1'`), igual que `AbstractDateTimeVo::from()` convierte los strings de fecha.
    * El tipo se valida en tiempo de ejecución y, si no se cumple, se lanza un `TypeError` con el formato nativo de PHP que apunta al método llamado desde fuera (`IntVo::from()`, `IntVo::__construct()`...) y al archivo y la línea desde los que se llamó. En los VOs nulables se muestra el tipo con `null` (`?int`, `array|object|string|null`).
    * `AbstractDateTimeVo` y `AbstractJsonVo` mantienen su constructor (con `$tz` y `$try`), pero llaman al del padre.
    * `AbstractFloatVo` acepta `int` y lo guarda como `float`.
    * `AbstractId` lee `minimumValueForId` de la configuración en la validación (si la propiedad es `null`) en lugar de sobrescribir el constructor.
* (breaking) La lógica para lanzar el `TypeError` con el formato nativo de PHP está ahora solo en `Type`:
    * `HasItemType` (colecciones) usa `Type::throwTypeError()` en lugar de su propio método privado `itemTypeError()`.
    * Con `$scope` (normalmente `static::class`), el error indica el método de esa clase que se llamó desde fuera en lugar del método interno que hizo la validación. `from()`/`hydrate()` de colecciones, entidades y DTOs lo usan, por lo que el error indica, por ejemplo, `PostEntity::from()` en lugar de `PostEntity::build()`.
    * El mensaje incluye siempre `called in ... on line ...`.
* (breaking) Métodos de transformación de strings (`upper()`, `lower()`, `slugCamel()`, `removeWhitespace()`, `onlyAlphanumeric()`) en `AbstractStringVo`:
    * Son inmutables: devuelven una nueva instancia creada con el constructor, por lo que el nuevo valor también se valida (por ejemplo, con el `validateValue()` del VO).
    * Se añade el método `transform()` (protegido) para que los VOs propios puedan definir sus transformaciones de la misma forma.
    * `upper()` y `lower()` soportan UTF-8 (`'ñandú'` → `'ÑANDÚ'`). Antes se usaba `strtoupper()`/`strtolower()`, que no convertían los caracteres multibyte.
    * `removeWhitespace()` elimina cualquier espacio en blanco (tabulaciones, saltos de línea...), no solo los espacios.
    * `onlyAlphanumeric()` translitera con `Str::ascii()` de Laravel en lugar de `iconv()`, cuyo resultado dependía del sistema y del locale.
* (breaking) Se renombran métodos de `AbstractJsonVo` para que su uso sea más claro: `tryFromJson()` → `fromAllowingInvalid()`, `decodeAssoc()` → `toArray()`, `decodeObj()` → `toObject()`, `invalidJson()` → `isInvalid()` y el parámetro `$try` del constructor → `$allowInvalid`. También se reescribe la decodificación (el método protegido `setValues()` pasa a ser el privado `decode()` y se elimina la propiedad `$valueString`, ya que siempre era igual a `$value`).

### Removed

* (breaking) `AbstractValueObject::checkNullable()` y los métodos `ensureIsValidValue()` de `AbstractStringVo`, `AbstractIntVo`, `AbstractFloatVo`, `AbstractBoolVo`, `AbstractJsonVo`, `AbstractUnsignedIntVo` y `AbstractId` (sustituidos por `validateValue()`).
* Método privado `HasItemType::itemTypeError()`.
* (breaking) `toUppercase()`, `toLowercase()`, `toSlugCamel()`, `toNoSpaces()` y `toCleanString()` de `AbstractValueObject` (sustituidos por los nuevos métodos de `AbstractStringVo`).

### Fixed

* `ArrayVo` aceptaba `null` aunque no es nulable, porque `AbstractArrayVo` no validaba la nulabilidad.
* `Str::slugCamel()` guardaba en caché el resultado solo por el valor, por lo que ignoraba `$language` y `$dictionary` si el mismo valor se había convertido antes con otros.
* `JsonVo` con un JSON escalar válido (`'5'`, `'true'`) lanzaba un `TypeError` interno al asignarlo a la propiedad del array decodificado. Ahora lanza `InvalidValueException` (o se marca como inválido con `fromAllowingInvalid()`).
* `JsonVo::toObject()` (antes `decodeObj()`) devolvía `null` para las listas creadas a partir de un array (`[1, 2]`) y un `array` si se creaban a partir del string (`'[1,2]'`). Ahora devuelve lo mismo en ambos casos.

## [v0.70.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.69.0-beta.0...v0.70.0-beta.0) - 2026-12-16

> [!WARNING]
> ⚠️ ATENCIÓN: Esta versión es incompatible con Laravel v12.55.0 o superior: la firma de `AbstractCollectionBase::dot()` no coincide con la de `Illuminate\Support\Collection::dot($depth = INF)` y provoca un error fatal. Corrección disponible en la versión v0.72.0-beta.1.

### Migration notes

#### 1. No se puede repetir una relación en el mismo nivel de `with()`

`with()` de entidades y colecciones de entidades lanza `EntityRelationException` si una relación aparece más de una vez en el mismo nivel (en cualquier profundidad). Antes la última pisaba a las anteriores sin avisar, por lo que se perdían sub-relaciones. Hay que agrupar las sub-relaciones de una misma relación.

Antes (solo se cargaba `tags.posts`):

```php
$posts->with(['tags:f.tagType:f', 'tags.posts', 'comments'], true);
```

Ahora:

```php
$posts->with(['tags:f' => ['tagType:f', 'posts'], 'comments'], true);
```

### Added

* `EntityRelationException::duplicatedRelationInWith()` y el método `assertUniqueRelations()` en el trait `ParsesRelationDefinitions`, que valida todos los niveles de `with`.

### Changed

* (breaking) `AbstractEntity::with()` y `AbstractCollectionEntity::with()` lanzan `EntityRelationException` si una relación se repite en el mismo nivel. La validación se hace sobre `with` completo, por lo que también falla en colecciones vacías.
* `pluck()` propaga las relaciones (`with`) y el flag (`isFull`) también en rutas anidadas (`pluck('posts.comments')` o `pluck('posts.*.comments')`), tanto con `with` agrupado (`['posts:f' => ['comments' => ['user']]]`) como con puntos (`'posts:f.comments.user'`), y admite la ruta en `snake_case`.
* Se actualiza el comentario de `GetPostDataUseCase` de los tests que mostraba la sintaxis con relaciones repetidas.
* (breaking) Se renombra el trait `ParsesRelationFlags` a `ParsesRelationDefinitions`, ya que además de interpretar los flags (`:f`, `:s`) ahora valida la definición de `with`.

## [v0.69.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.68.0-beta.0...v0.69.0-beta.0) - 2026-12-15

> [!WARNING]
> ⚠️ ATENCIÓN: Esta versión es incompatible con Laravel v12.55.0 o superior: la firma de `AbstractCollectionBase::dot()` no coincide con la de `Illuminate\Support\Collection::dot($depth = INF)` y provoca un error fatal. Corrección disponible en la versión v0.72.0-beta.1.

### Migration notes

#### 1. Las colecciones ahora extienden la colección de Laravel

`AbstractCollectionBase` ahora extiende `Illuminate\Support\Collection`, por lo que todas las colecciones del paquete (`Collection`, `AbstractCollectionEntity`, `AbstractCollectionDto`, `AbstractCollectionVo`) tienen todos los métodos de Laravel. Se mantiene lo que ya hacían:

* Los callbacks reciben los items originales (entidades, DTOs, Value Objects).
* Los campos (`where('name', ...)`, `pluck('tagType.slug')`, `sortBy('slug')`...) y los valores (`contains('a')`, `unique()`, `diff()`, `sum()`...) se leen y comparan sobre la representación de los items (`toArray()`, con propiedades computadas, relaciones en `snake_case` y campos en `camelCase`, o el valor de los Value Objects).

Si tenías código que dependía de que la colección **no** fuera una colección de Laravel (por ejemplo, `$value instanceof Illuminate\Support\Collection` para distinguirlas), revísalo.

#### 2. El constructor es el de Laravel

El constructor ya no es variádico. Recibe un array (o cualquier `Arrayable`/iterable), igual que Laravel. Se sigue aceptando un único item del tipo de la colección.

Antes:

```php
$posts = new PostCollection($post1, $post2);
$posts = new PostCollection(...$items);
```

Ahora:

```php
$posts = new PostCollection([$post1, $post2]);
$posts = new PostCollection($items);
$posts = new PostCollection($post1); // un solo item sigue funcionando
```

Además, `new Collection(null)` (y `make(null)`) crea una colección vacía, igual que Laravel (antes `[null]`).

#### 3. Cambios en los tipos devueltos

* Si la operación conserva los items, se devuelve `static` con el mismo estado (`with`/`isFull`). La paginación solo se conserva en los métodos que reordenan (`values`, `reverse`, `shuffle`, `sort*`).
* `map`, `mapWithKeys`, `merge`, `concat`, `union`, `replace`, `pad`... devuelven `static` si todos los valores resultantes son del tipo de la colección, y una `Collection` si no (antes siempre `Collection`).
* `groupBy`, `chunk`, `chunkWhile`, `split`, `splitIn`, `sliding`, `partition` y `mapToGroups` devuelven una `Collection` cuyos grupos son `static`.
* `partition()` devuelve una `Collection` (`[$passed, $failed] = ...` sigue funcionando) y admite los mismos argumentos que Laravel (`partition('id', '>', 2)`).
* `toBase()` devuelve una `Illuminate\Support\Collection` con los items originales (antes, `collect($this->toArray())`).

Antes:

```php
$array = $posts->toBase()->first(); // array
```

Ahora:

```php
$post  = $posts->toBase()->first();                // PostEntity
$array = collect($posts->toArray())->first();      // array
```

#### 4. `diff()` e `intersect()` ya no reciben `$field`

Tienen la misma firma que en Laravel y comparan items completos (su representación). Para comparar por un campo usa `whereNotIn`/`whereIn` con `pluck`.

Antes:

```php
$posts->diff($otherPosts, 'slug');
$posts->intersect($otherPosts, 'slug');
```

Ahora:

```php
$posts->whereNotIn('slug', $otherPosts->pluck('slug'));
$posts->whereIn('slug', $otherPosts->pluck('slug'));
```

#### 5. `toJson()` incluye la paginación

`toJson()` ahora usa `jsonSerialize()` (como Laravel), por lo que en las colecciones de entidades paginadas devuelve `{"data": [...], "pagination": {...}}`, igual que ya hacía `json_encode()` o una respuesta HTTP. Si solo quieres los items usa `json_encode($collection->toArray())`.

#### 6. Otros cambios

* `TabulatorFilterCollection::except(...$fields)` ahora se llama `exceptFields(...$fields)`, ya que `except()` es el método de Laravel (excluye por clave).
* `assertItemType($item, $expectedType)` y `assertItemTypeResolved($item)` se sustituyen por `assertItemType($item)`.
* `fromJson()` construye los items con `from()`, y `times()` exige que el callback devuelva items del tipo de la colección.

### Added

* Las colecciones tienen ahora todos los métodos de la colección de Laravel, incluidos los que no estaban implementados:
    * Agrupación y troceado: `chunk`, `chunkWhile`, `sliding`, `split`, `splitIn`, `mapToGroups`, `mapToDictionary`, `countBy`, `keyBy`.
    * Búsqueda y acceso: `sole`, `firstOrFail`, `firstWhere`, `search`, `value`, `nth`, `random`, `getOrPut`, `containsStrict`, `doesntContain`.
    * Conjuntos y comparación: `diffAssoc`, `diffKeys`, `diff*Using`, `intersectAssoc`, `intersectByKeys`, `intersect*Using`, `duplicates`, `crossJoin`, `zip`, `combine`.
    * Agregados: `sum`, `avg`, `median`, `mode`, `min`, `max` (sobre el valor en las colecciones de Value Objects).
    * Filtros: `whereBetween`, `whereNotBetween`, `whereInstanceOf`, `skipUntil`, `skipWhile`, `takeUntil`, `takeWhile`.
    * Otros: `macro`, proxies de orden superior (`$posts->map->title`), `lazy`, `getIterator`, `pipe`, `when`/`unless`, `dot`/`undot`, `select`, `multiply`, `pad`, `splice`, `transform`, `sortKeysUsing`.
* Nuevos traits en `Collections\Concerns` con los internos de la colección: `HasItemType`, `BuildsFromData`, `ResolvesItemData`, `DerivesCollections` y `HasConversions`.
* Se valida el tipo de los items en todos los métodos que añaden items a la colección (`add`, `push`, `prepend`, `unshift`, `offsetSet`, `getOrPut`, `splice`, `transform`...).
* `where`, `whereIn`, `contains`, `firstWhere`... aceptan Value Objects como valor a comparar (se comparan por su valor).
* Nuevo test `CollectionLaravelParityTest` con la paridad con los métodos de Laravel.

### Changed

* (breaking) `AbstractCollectionBase` extiende `Illuminate\Support\Collection`. Los métodos que Laravel ya resuelve igual se heredan, y solo se sobrescriben los que deben devolver la colección tipada o leer los campos de la representación de los items.
* (breaking) El constructor de las colecciones es el de Laravel (`__construct($items = [])`).
* (breaking) Nuevas reglas de los tipos devueltos: `static` si se conservan los items, `Collection` si se generan valores nuevos y `Collection` de `static` en las agrupaciones.
* (breaking) `toBase()` devuelve los items originales.
* (breaking) `partition()` devuelve una `Collection` y tiene la firma de Laravel.
* (breaking) `toJson()` usa `jsonSerialize()`.
* (breaking) `TabulatorFilterCollection::except()` => `exceptFields()`.
* (breaking) `assertItemType()` solo recibe el item.
* `fromJson()` construye los items con `from()`.
* `AbstractCollectionEntity::jsonSerialize()` y `createFake()` se adaptan a la colección de Laravel.
* Se actualiza la estructura de `Collections\Concerns` en los contextos de documentación.

### Removed

* (breaking) Constructor variádico de las colecciones (`new PostCollection($post1, $post2)`).
* (breaking) Parámetro `$field` de `diff()` e `intersect()`.
* (breaking) `assertItemTypeResolved()` y las propiedades `$resolvedItemType` y `$shouldSkipValidation`.
* (breaking) Override de `except()` en `TabulatorFilterCollection`.
* Implementaciones propias que ahora se heredan de Laravel (`count`, `isEmpty`, `first`, `last`, `each`, `jsonSerialize`, `toJson`, `offsetGet`, `getIterator`...) y la implementación duplicada de `Arr::partition` en `partition()`.

### Fixed

* `where('field', $valueObject)`, `contains`, `unique`, `diff`... no encontraban coincidencias al comparar con Value Objects, ya que se comparaba el objeto con el valor escalar.
* `toJson()` no incluía la paginación en las colecciones paginadas, mientras que `jsonSerialize()` sí.
* `new Collection(null)` devolvía una colección con un `null` en lugar de una colección vacía.

## [v0.68.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.67.0-beta.0...v0.68.0-beta.0) - 2026-12-15

### Migration notes

#### 1. Crear objetos: `fromArray()` => `from()` y `resolveFromArray()` => `hydrate()`

Los métodos `fromArray()`, `resolveFromArray()`, `fromJson()`, `tryFromArray()` y `tryFromJson()` de entidades, DTOs y colecciones ya no existen:

| Antes                                   | Ahora                                  |
|-----------------------------------------|----------------------------------------|
| `PostDto::fromArray($data)`             | `PostDto::from($data)`                 |
| `PostDto::resolveFromArray($data)`      | `PostDto::hydrate($data)`              |
| `PostDto::fromJson($json)`              | `PostDto::from($json)`                 |
| `PostDto::tryFromArray($data)`          | `PostDto::tryFrom($data)`              |
| `PostDto::tryFromJson($json)`           | `PostDto::tryFrom($json)`              |

Además, ya no se pueden pasar datos vacíos esperando un `null`: `from([])` ahora crea el objeto con valores vacíos. Solo `from(null)` devuelve `null` (en las colecciones devuelve una colección vacía). Si pasas un valor que no es `array`/`string`/`null`, se lanza un `TypeError`.

#### 2. Relaciones: ya no se pasan a `from()`, se establecen con `->with()`

```php
    // Antes
    $post  = PostEntity::fromArray($data, ['comments'], true);
    $posts = PostCollection::fromArray($data, ['comments', 'tags:f']);
    $post->updateRelations(['tags' => $tags], ['comments', 'tags']);

    // Ahora
    $post  = PostEntity::from($data)->with(['comments'], true);
    $posts = PostCollection::from($data)->with(['comments', 'tags:f']);
    $post->mergeRawData(['tags' => $tags])->with(['comments', 'tags']); // mergeRawData() ya no llama a with()
```

* Sustituye `setWith($with)` y `setIsFull($isFull)` de las colecciones por `->with($with, $isFull)`.
* Si en una entidad accedías a la propiedad protegida `$originalArray`, ahora se llama `$rawData`.
* Para que un DTO cree entidades/colecciones con relaciones, ahora se puede usar el atributo `#[With]` en el parámetro del constructor.

#### 3. Colecciones

```php
    // Antes
    CollectionAny::fromArray([1, 2, 3]);
    new CollectionAny([1, 2, 3]);
    class PostCollection extends AbstractCollectionEntity { protected const ITEM_TYPE = PostEntity::class; }
    $ints = CollectionInts::fromArray(['1', '2'], valueModifierCallback: fn($v) => (int) $v); // Lo mismo con CollectionStrings y CollectionIds
    $col->firstValue();
    $col->toCollect();

    // Ahora
    Collection::from([1, 2, 3]);
    new Collection([1, 2, 3]); // OJO: ya no tiene constructor propio y no convierte null en []
    #[CollectionOf(PostEntity::class)]
    class PostCollection extends AbstractCollectionEntity {}
    $ints = CollectionInts::from(array_map(fn($v) => (int) $v, ['1', '2'])); // o CollectionInts::hydrate(['1', '2'])
    $col->first()?->value;
    $col->toBase();
```

* Si extendías `AbstractCollectionAny`, extiende de `AbstractCollectionBase` (o usa `Collection` directamente).
* `CollectionInts::from(['1'])` ahora lanza `TypeError` porque `from()` es estricto. Usa `hydrate()` si los valores vienen sin tipar (por ejemplo, de la BD o del front).
* `new Collection(null)` ahora devuelve `[null]`. Para obtener una colección vacía usa `Collection::from(null)`.
* Ya no existe el parametro `valueModifierCallback` al crear las colecciones que exteinden de `AbstractCollectionVo`. Para castear los valores, usa `hydrate()` en lugar de `from()`.
* **OJO (efecto secundario de `ArrayConvertible` => `Arrayable`):** como las colecciones del paquete ahora implementan `Arrayable` (de Laravel), el helper `collect()` de Laravel detecta ese `Arrayable` y llama a `toArray()`, por lo que los items **se convierten en arrays** en lugar de mantenerse como objetos (entidades, DTOs...). Antes se mantenían como objetos.

```php
    $posts = PostCollection::from($query->toArray()); // colección de PostEntity

    // Antes: $item era PostEntity
    // Ahora (v0.68.0-beta.0): $item es un array y falla
    collect($posts)->map(fn(PostEntity $item) => $item->name);

    // Solución: usar los métodos de la propia colección (o `->all()` para obtener los items sin convertirlos)
    $posts->map(fn(PostEntity $item) => $item->name);
    collect($posts->all())->map(fn(PostEntity $item) => $item->name);
```

* Este comportamiento se corrige en la `v0.69.0-beta.0`, donde las colecciones pasan a extender la colección de Laravel y `collect()` ya no convierte los items.

#### 4. Interfaces, traits y atributos renombrados o movidos

| Antes                                                                             | Ahora                                                                    |
|-----------------------------------------------------------------------------------|--------------------------------------------------------------------------|
| `...\Domain\Contracts\ArrayConvertible`                                           | `...\Domain\Contracts\Constructable` (y `Arrayable` para `toArray()`)    |
| `...\Domain\Contracts\ArrayResolvable`                                            | `...\Domain\Contracts\Hydratable`                                        |
| `...\Domain\Objects\Collections\Contracts\Relatable`                              | `...\Domain\Contracts\Relatable`                                         |
| `...\Domain\Objects\DataObjects\Contracts\MakeArrayable`                          | `...\Domain\Contracts\MakeArrayable`                                     |
| `...\Domain\Exceptions\Contracts\KalionExceptionInterface`                        | `...\Domain\Contracts\Exceptions\KalionExceptionInterface`               |
| `...\Domain\Concerns\Relations\ParsesRelationFlags`                               | `...\Domain\Objects\Entities\ParsesRelationFlags`                        |
| `...\Domain\Support\Reflection\ReflectionResolvable`                              | `...\Domain\Support\Reflection\UsesReflection`                           |
| `...\Domain\Objects\Attributes\WithParams`                                        | `...\Domain\Objects\Attributes\BuildParams`                              |
| `...\Domain\Objects\Collections\CollectionAny`                                    | `...\Domain\Objects\Collections\Collection`                              |
| `...\Domain\Concerns\KalionAssertions`                                            | Eliminado del paquete (ahora solo existe en los tests del paquete).      |

* En `UsesReflection` el método estático `make()` pasa a ser `build()` (privado) y el parámetro `$resolve` pasa a llamarse `$hydrate` (por ejemplo, en `updateProps($data, hydrate: true)`).
* Si tus clases implementaban `ArrayConvertible`, ahora implementa `Constructable` (`from()` y `tryFrom()`; puedes usar el trait `HasTryFrom`) y, si procede, `Arrayable`.

#### 5. Otros

* `ExceptionContextDto::from($e)` => `ExceptionContextDto::fromException($e)` (`from()` ahora es el método genérico que recibe un `array` o `string` JSON).
* `AbstractValueObject::tryFrom()` ya no se define en la clase, ahora viene del trait `HasTryFrom` (el uso es el mismo).

---

### Added

* Nuevo atributo `#[With]` (`Domain\Objects\Attributes\With`) para indicar las relaciones y el `isFull` con los que se debe crear una entidad o colección de entidades al reconstruir un DTO o una entidad desde un array. Si se usa sobre un tipo que no es `Relatable`, se lanza `KalionReflectionException::withAttributeNotSupported()`.
* Los DTOs, las entidades y las colecciones ahora tienen `tryFrom()` (que devuelve `null` si falla) gracias al nuevo trait `HasTryFrom`.
* Nueva clase `Type` (`Domain\Support\Type`) con métodos `ensure...()` para validar tipos y lanzar `TypeError` indicando la clase y método llamantes.
* Nuevo método `Serialization::jsonStringToArrayOrFail()`.

### Changed

* (breaking) Se rehace la forma de crear entidades, DTOs y colecciones:
    * Los métodos `fromArray()` y `resolveFromArray()` pasan a llamarse `from()` y `hydrate()` respectivamente:
        * `from()` crea el objeto de forma estricta y `hydrate()` castea los valores (usando `parse()` en los ValueObjects).
        * Ambos aceptan un `array` o un `string` JSON (los DTOs y entidades ya no necesitan `fromJson()`).
        * Se ha quitado el tipado `?array` de sus firmas y se valida con la nueva clase `Type`, lanzando `TypeError` si el valor no es válido.
        * `from([])` en DTOs y entidades ya no devuelve `null`; solo devuelve `null` si se pasa `null`.
    * La lógica común de `from()`/`hydrate()` de DTOs y entidades se mueve al trait `UsesReflection`, con el nuevo hook `afterBuild(array $data)` para las diferencias (la entidad lo usa para guardar `$rawData`).
    * `AbstractCollectionBase` implementa `from()` y `hydrate()` para todas las colecciones (Entity, Dto, Vo y genéricas) eliminando el código duplicado de cada tipo:
        * Los items que ya son instancias del tipo se mantienen tal cual.
        * Los items de las colecciones de ValueObjects se crean con `from()` (o `parse()` en `hydrate()`) en lugar de `new $valueClass($value)`.
* (breaking) Se rehace la forma de definir las relaciones de entidades y colecciones:
    * `from()` ya no recibe `$with` ni `$isFull`; ahora se llama a `->with($relations, $isFull)` después.
    * La interfaz `Relatable` solo tiene el método `with(string|array|null $relations = null, bool|string|null $isFull = null)`, que sustituye a `setWith()`, `setIsFull()` y al seteo manual de `$isFull`. Aplica las relaciones a todos los items de la colección.
    * `AbstractEntity::updateRelations()` pasa a `mergeRawData()` y ya no llama a `with()`. La propiedad `$originalArray` pasa a `$rawData`.
    * `AbstractEntity` ahora implementa la interfaz `Relatable`.
* (breaking) Se reorganizan las interfaces del dominio (todas en `Domain\Contracts`):
    * `ArrayConvertible` se divide en `Arrayable` (`toArray()`, extiende la de Illuminate) y `Constructable` (`from()` y `tryFrom()`).
    * `ArrayResolvable` => `Hydratable`.
    * Nuevas interfaces `Parsable` (`parse()`) y `Resolvable` (`resolve()`): `AbstractValueObject` implementa `Constructable` y `Parsable`, y `AbstractId` implementa `Resolvable`. Con ellas el trait `UsesReflection` elige el método de creación de cada parámetro por interfaz en lugar de por clase.
    * Se mueven a `Domain\Contracts`: `Relatable`, `MakeArrayable` y `KalionExceptionInterface` (en `Contracts\Exceptions`).
* (breaking) Se renombra la clase `CollectionAny` a `Collection` y se elimina `AbstractCollectionAny`. Los métodos de las colecciones que devolvían `CollectionAny` (`map`, `flatMap`, `keys`, `pluck`, `groupBy`, `merge`...) y el helper `kcollect()` ahora devuelven `Collection`.
* (breaking) Las colecciones tipadas deben definir siempre el atributo `#[CollectionOf]`. Si no lo tienen se lanza `RequiredDefinitionException`.
* (breaking) Se renombra el método `AbstractCollectionBase::toCollect()` a `toBase()`.
* (breaking) En el trait `UsesReflection` (antes `ReflectionResolvable`) y en el atributo `BuildParams` (antes `WithParams`) se renombra todo lo relacionado con `resolve`/`make` a `hydrate`/`build`.
* (breaking) Se renombra `ExceptionContextDto::from()` a `ExceptionContextDto::fromException()`.
* (breaking) Se mueve el trait `ParsesRelationFlags` a `Domain\Objects\Entities`.
* Se actualizan los ejemplos de los stubs, los repositorios del paquete, los tests, los comentarios de `config/kalion.php` y los contextos de documentación para usar la nueva API.

### Removed

* (breaking) `fromArray()`, `resolveFromArray()`, `fromJson()`, `tryFromArray()` y `tryFromJson()` de DTOs, entidades y colecciones (sustituidos por `from()`, `hydrate()` y `tryFrom()`).
* (breaking) `AbstractCollectionBase::ITEM_TYPE`: hay que usar `#[CollectionOf]`.
* (breaking) `AbstractCollectionVo::firstValue()`.
* (breaking) Parámetro `$valueModifierCallback` de `from()` en las colecciones de ValueObjects. Ahora se debe usar el método `hydrate()` si los valores vienen sin tipar (por ejemplo, de la BD o del front).
* (breaking) `setWith()`, `setIsFull()` y `AbstractEntity::updateRelations()`.
* (breaking) Interfaces `ArrayConvertible`, `ArrayResolvable` y `Collections\Contracts\Relatable`.
* (breaking) Clases `AbstractCollectionAny` y `CollectionAny`.
* (breaking) Trait `KalionAssertions` del paquete (se mueve a los tests del propio paquete).

### Fixed

* Corregido el bug de `AbstractCollectionBase::resolveItemType()`: en las colecciones genéricas la cache guardaba `null` y el `isset` devolvía `false`, por lo que nunca se leía de la cache.
* Corregido el constructor de `Collection`: al usar `new Collection(1, 2, 3)` se perdían los valores. Se elimina el constructor propio, por lo que `new Collection(null)` devuelve `[null]` y para una colección vacía hay que usar `Collection::from(null)`.

## [v0.67.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.66.1-beta.0...v0.67.0-beta.0) - 2026-12-11

### Added

* Nuevos ValueObjects de fecha `DateVo` y `DateNullVo` (con su clase abstracta `AbstractDateVo`) que solo aceptan el formato `Y-m-d` (`DateFormat::date_YMD`).

### Changed

* (breaking) Se renombra la interfaz `Translatable` a `Labelable` y el trait `HasTranslations` a `HasLabels`.
* (breaking) Se renombra los ValueObjects de fecha y hora:
  * `AbstractDateVo` (`Primitives\Abstracts\Base`) => `AbstractDateTimeVo`.
  * `DateVo` => `DateTimeVo` y `DateNullVo` => `DateTimeNullVo` (los nombres `DateVo` y `DateNullVo` los usan ahora los nuevos VOs de solo fecha).
* (breaking) Se renombra el helper `collect_any()` a `kcollect()`.
* (breaking) Se elimina la clase deprecada `AbstractBaseEnumVo` y con ella `AbstractEnumVo` y `AbstractEnumNullVo`. Hay que usar los enums nativos de PHP.
* (breaking) Se elimina el método deprecado `ExceptionHandler::getUsingCallback()`. Hay que usar directamente el método estático `ExceptionHandler::handle()`.

### Migration notes

* Si usabas `DateVo` o `DateNullVo` para fechas con hora, sustitúyelos por `DateTimeVo` y `DateTimeNullVo` (y `AbstractDateVo` por `AbstractDateTimeVo`). Los nuevos `DateVo` y `DateNullVo` solo admiten `Y-m-d`.
* Sustituye `Translatable` por `Labelable` y `HasTranslations` por `HasLabels`. Cambia las llamadas al metodo `translate()` por `label()`.
* Sustituye `collect_any()` por `kcollect()`.
* Sustituye `AbstractEnumVo`, `AbstractEnumNullVo` y `AbstractBaseEnumVo` por enums nativos de PHP.
* Sustituye `ExceptionHandler::getUsingCallback()` por `ExceptionHandler::handle()`.

## [v0.66.1-beta.0](https://github.com/kalel1500/kalion/compare/v0.66.0-beta.0...v0.66.1-beta.0) - 2026-12-10

### Added

* Nuevo método `now` en la clase `AbstractDateVo` para poder crear una nueva instancia con la fecha actual.

## [v0.66.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.65.0-beta.0...v0.66.0-beta.0) - 2026-12-02

### Added

* **Nuevo sistema de menú `KalionMenu`** (`Thehouseofel\Kalion\Features\Components\Infrastructure\KalionMenu`): los enlaces del navbar y del sidebar se definen en el `boot()` de un service provider con métodos estáticos en lugar de arrays de configuración, por lo que el IDE autocompleta y valida los parámetros:
  * `KalionMenu::define(fn() => ...)`: define el menú llamando dentro a `KalionMenu::navbar(...)` y `KalionMenu::sidebar(...)`. Mientras la aplicación no defina su menú, el paquete muestra un menú de ejemplo.
  * Métodos para crear los elementos:
    * Navbar: `navbarItem()`, `navbarItemThemeToggle()`, `navbarItemUser()`, `navbarDropdown()`, `navbarDropdownItem()`, `navbarDropdownSeparator()` y `navbarDropdownFooter()`.
    * Sidebar: `sidebarItem()` (se usa tanto para los elementos como para los de sus dropdowns y los del footer) y `sidebarSeparator()`.
    * `userInfo(id, name, email)`: datos del usuario del dropdown del navbar.
  * `KalionMenu::data([...])`: registra los callbacks de los datos dinámicos (reciben el elemento del menú). Los elementos los referencian por su key con `counterFrom` (contador del sidebar), `itemsFrom` (elementos del dropdown del navbar, que se añaden a los estáticos y pueden ser objetos `navbarDropdownItem()` o arrays) y `userInfoFrom` (datos del usuario; si no se indica, se usa el usuario autenticado de Kalion).
  * `KalionMenu::visibility([...])`: indica, por el `code` de cada elemento, si se muestra (`bool` o callback que recibe el elemento y devuelve un `bool`). Si un elemento no tiene `code`, se usa el slug de su `text`. Los datos y la visibilidad se definen aparte de la estructura para que, en un futuro, el menú se pueda guardar en la base de datos solo con los códigos y los nombres de los callbacks.
  * Los enlaces pueden apuntar a una ruta con nombre (`route` y `routeParams`) o a una URL (`url`, por ejemplo, externa), y pueden usar cualquier método HTTP con `method` (`GET`, `POST`, `PUT`, `PATCH` o `DELETE`). Los que no son `GET` se pintan como un formulario con el token CSRF   (y `@method` si hace falta). Con `newTab: true` se abren en una nueva pestaña (`target="_blank"`, añadiendo `rel="noopener noreferrer"` en los enlaces).
  * Los textos (`text`, `shortText`, `tooltip` y `header`) se traducen con `__()` al pintar el menú, por lo que la caché no depende del idioma.
  * Los separadores que quedan al principio, al final o duplicados (por ejemplo, al ocultar los elementos que había entre ellos) se eliminan, y los dropdowns del sidebar sin ningún elemento visible se ocultan.
  * Se puede añadir un enlace (`route` o `url`) a los elementos del navbar que no tienen dropdown.
* **Caché del menú:** nuevos comandos `kalion:menu-cache` y `kalion:menu-clear`, que también se ejecutan con `optimize` y `optimize:clear` de Laravel (a partir de Laravel 11.27). Solo se cachea la definición (`define()`), nunca los callbacks de `data()` y `visibility()`.
* Nuevo método `kalion()->menu()` con el menú ya resuelto para la petición actual (`kalion()->menu()->navbar()` y `kalion()->menu()->sidebar()`). Es lo que usan los componentes `<x-kal::navbar.full/>` y `<x-kal::sidebar.full/>`, así que se pueden publicar y modificar sin importar ninguna clase.
* Nuevos props `method` en los componentes `sidebar.item`, `sidebar.footer.item` y `sidebar.footer.subitem`, `newTab` en `navbar.item`, `navbar.dropdown.link`, `sidebar.item`, `sidebar.footer.item` y `sidebar.footer.subitem` y nuevos props `href` en `navbar.item` y `sidebar.footer.subitem` y `action` en `navbar.search-form`.
* (stubs) Nuevo `App\Providers\MenuServiceProvider` con el menú de los ejemplos. El comando `kalion:start` lo copia y lo añade a `bootstrap/providers.php`.
* **Layout unificado en `kalion()->layout()`** (`Thehouseofel\Kalion\Features\Components\Infrastructure\Layout\LayoutResolver`): reúne lo que antes estaba repartido entre `LayoutMetrics` y `LayoutAppAssembler` y resuelve los valores del layout para la petición actual (a partir de la configuración `kalion.layout`, la cookie de preferencias del usuario y el menú), para que los componentes no tengan lógica y se puedan publicar sin importar ninguna clase:
  * Página: `headTitle(?string $title)` (el nombre de la aplicación por defecto).
  * Tema: `theme()` (el `ThemeVo` elegido por el usuario o el de `kalion.layout.default_theme`).
  * Sidebar: `sidebarEnabled()` y `sidebarCollapsed()` (según el `collapseSidebar` del elemento activo del menú si `sidebar_state_per_page` está activo o, si no, según el estado guardado por el usuario).
  * Espaciado: `navbarHeight()`, `mainGap()` y `navbarTitleSpacingClass()`.
  * Secciones y assets: `showFooter()`, `showDebugMainBorder()`, `logoPath()` y `faviconPath()`.
  * Estilos: `getShadowClasses()` y `getRoundedClass()`.
* Nueva configuración `kalion.layout.main_gap` (`KALION_LAYOUT_MAIN_GAP`, por defecto `20`) con el espacio entre el navbar y el contenido. Acepta un número (píxeles) o una longitud CSS (por ejemplo, `1.5rem`) y se puede sobrescribir en cada página con el nuevo prop `mainGap` del componente `layout.app` (`<x-kal::layout.app :main-gap="0">`).

### Changed

* **Nuevo sistema de menú `KalionMenu`:**
  * (breaking) Se ha eliminado la configuración `config/kalion_links.php` (y su tag de publicación `kalion-config-links`).
  * (breaking) Se han eliminado la clase `BaseLayoutData`, su interfaz `LayoutData` y la configuración `kalion.layout.data_provider` (`KALION_LAYOUT_DATA_PROVIDER`). Los datos dinámicos se registran ahora con `KalionMenu::data()`.
  * (breaking) Se han sustituido los DTO y colecciones de `DataObjects\Navbar`, `DataObjects\Sidebar` y `DataObjects\Layout\UserInfoDto` por las clases de `Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu` (`Navbar`, `NavbarItem`, `NavbarDropdown`, `NavbarDropdownItem`, `Sidebar`, `SidebarItem` y `UserInfo`).
  * (breaking) Se han eliminado los assemblers `NavbarFullAssembler` y `SidebarFullAssembler` (y los métodos `kalion()->component()->navbarFull()` y `kalion()->component()->sidebarFull()`). Se sustituyen por `kalion()->menu()`.
  * (breaking) Cambios en las keys de los enlaces (ahora son parámetros con nombre en `camelCase`):
    * `route_name` => `route` y `route_params` => `routeParams`.
    * `short_text` => `shortText`.
    * `is_post` => `method` (`'POST'`). Ahora se puede usar en todos los enlaces, no solo en los del dropdown del navbar.
    * `is_theme_toggle`, `is_user` e `is_separator` => métodos `navbarItemThemeToggle()`, `navbarItemUser()`, `navbarDropdownSeparator()` y `sidebarSeparator()`.
    * `is_list` e `is_square` => `style` (`KalionMenu::DROPDOWN_STYLE_NORMAL`, `KalionMenu::DROPDOWN_STYLE_LIST` o `KalionMenu::DROPDOWN_STYLE_SQUARE`).
    * `search.show` y `search.route` => `search` y `searchRoute`.
    * Sidebar: `dropdown` => `dropdownItems`, `counter_action` => `counterFrom` y `collapsed` => `collapseSidebar`.
    * Navbar: `get_data_action` => `itemsFrom` en los dropdowns y `userInfoFrom` en el elemento del usuario (antes era el `getUserInfo` del dropdown).
  * (breaking) El prop `is_post` del componente `navbar.dropdown.link` pasa a ser `method`.
  * (breaking) (stubs) Se ha eliminado `Src\Shared\Domain\Support\AppLayoutData` y la copia de `config/kalion_links.php` del comando `kalion:start`. Los pasos de la instalación se han renumerado.
* La página activa (para el colapso del sidebar con `sidebar_state_per_page` y la apertura de los dropdowns) se calcula de forma recursiva en todos los niveles del sidebar. Antes solo se miraba el primer nivel de los dropdowns.
* **Layout unificado en `kalion()->layout()`:**
  * (breaking) Se han eliminado `ComponentAssemblerResolver` (y con él `kalion()->component()`), `LayoutAppAssembler` y `LayoutAppDto`.
  * (breaking) `kalion()->layout()` devuelve ahora un `LayoutResolver` en lugar de `LayoutMetrics` (`Thehouseofel\Kalion\Core\Infrastructure\Utilities\Internal\LayoutMetrics`, eliminada). Sus métodos y constantes (`NAVBAR_HEIGHT`, `NAVBAR_TITLE_SPACING` y `ROUNDED_VARIANTS`) se mantienen.
  * (breaking) El prop `flush` del componente `layout.app` se sustituye por `mainGap` (`:flush="true"` equivale a `:main-gap="0"`).
  * Los componentes (`layout.app`, `layout.guest`, `navbar.full`, `navbar.brand` y `navbar.theme-toggle`) ya no leen directamente `config('kalion.layout.*')` ni `kalion()->userSettings()`, sino `kalion()->layout()`.

### Fixed

* El buscador del navbar no usaba la ruta configurada (siempre enviaba a `#`).
* Los elementos de los dropdowns del footer del sidebar no tenían enlace (siempre era `#`).
* Con el sidebar colapsado, los elementos sin `shortText` se quedaban sin texto. Ahora se usa el `text`.
* El componente `render-icon` fallaba si no recibía ningún icono. Ahora no pinta nada.
* Con el sidebar desactivado (`kalion.layout.sidebar_disabled`), el `<html>` recibía la clase `sc` (sidebar colapsado) si el usuario lo tenía colapsado.

### Migration notes

* **Menú:** pasa el contenido de `config/kalion_links.php` a un service provider (por ejemplo, `App\Providers\MenuServiceProvider`, registrado en `bootstrap/providers.php`) y elimina el archivo de configuración. Ejemplo:
  ```php
  use Thehouseofel\Kalion\Features\Components\Infrastructure\KalionMenu;

  public function boot(): void
  {
      KalionMenu::define(function () {
          KalionMenu::navbar(items: [
              KalionMenu::navbarItemThemeToggle(),
              KalionMenu::navbarItemUser(dropdown: KalionMenu::navbarDropdown(items: [
                  KalionMenu::navbarDropdownItem(icon: 'heroicon-s-arrow-left-end-on-rectangle', text: 'Log Out', route: 'logout', method: 'POST'),
              ])),
          ]);

          KalionMenu::sidebar(items: [
              KalionMenu::sidebarItem(icon: 'heroicon-s-home', text: 'Home', route: 'home'),
              KalionMenu::sidebarItem(icon: 'heroicon-s-inbox', text: 'Messages', route: 'messages', counterFrom: 'getMessageCounter'),
              KalionMenu::sidebarSeparator(),
          ]);
      });

      KalionMenu::data([
          'getMessageCounter' => fn() => 5,
      ]);
  }
  ```
* **Datos dinámicos:** pasa los métodos de tu `AppLayoutData` a `KalionMenu::data()` (con la misma key que usas en `counterFrom`, `itemsFrom` o `userInfoFrom`), elimina la clase y quita `kalion.layout.data_provider` de tu `config/kalion.php` (y `KALION_LAYOUT_DATA_PROVIDER` del `.env`).
  * Los callbacks de `itemsFrom` devuelven un array de `KalionMenu::navbarDropdownItem(...)` (o de arrays con sus parámetros) en lugar de una `NavbarItemCollection`.
  * Los callbacks de `userInfoFrom` devuelven `KalionMenu::userInfo(...)`, un array (`id`, `name`, `email`) o `null`. Si usabas el `getUserInfo` por defecto, no hace falta indicar nada.
* **Componentes publicados:** si tienes publicados `navbar/full`, `sidebar/full` o `sidebar/item-auto`, vuelve a publicarlos o cambia `kalion()->component()->navbarFull()->fromProps(...)`/`sidebarFull()` por `kalion()->menu()->navbar()`/`sidebar()` y adapta las propiedades a las nuevas clases. Si usas `<x-kal::navbar.dropdown.link :is_post="true">`, cámbialo por `method="POST"`.
* **Caché:** si ejecutas `php artisan optimize` en el despliegue, el menú se cachea automáticamente. No llames a `__()` dentro de `define()`, ya que los textos se traducen al pintar el menú.
* **Layout:**
  * Cambia `:flush="true"` por `:main-gap="0"` en tus páginas. Si quieres otro espacio por defecto en todas las páginas, usa `kalion.layout.main_gap` (`KALION_LAYOUT_MAIN_GAP`).
  * Si tienes publicado `layout/app`, vuelve a publicarlo o sustituye `$data = kalion()->component()->layoutApp()->fromProps(...)` por `$layout = kalion()->layout()`:
    * `$data->headTitle` => `$layout->headTitle($headTitle)` y `$data->flush` => `$layout->mainGap($mainGap)`.
    * `$data->darkMode`, `$data->dataTheme` y `$data->colorTheme` => `$layout->theme()->isDark()`, `$layout->theme()->getDataTheme()` y `$layout->theme()->value`.
    * `$data->sidebarEnabled` y `$data->sidebarCollapsed` => `$layout->sidebarEnabled()` y `$layout->sidebarCollapsed()`.
    * `$data->isFromPackage`, `$data->navbarTitle` y `$data->pageData` => los props `$package`, `$navbarTitle` y `$pageData`.
  * Si tipabas el resultado de `kalion()->layout()` como `LayoutMetrics`, cámbialo por `LayoutResolver`.

## [v0.65.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.64.0-beta.0...v0.65.0-beta.0) - 2026-11-23

### Added

* Value Objects de fecha (`AbstractDateVo`):
  * `toDb()`: devuelve la fecha en su formato de almacenamiento (el primero de `static::$formats`) y en la zona horaria con la que `from()` la vuelve a leer (la de la aplicación, o `UTC` si el formato contiene `\Z`). No depende de la configuración de serialización. Por ejemplo, `TimestampVo` => `2026-03-29 04:30:00.000000` y `TimeVo` => `04:30:00`.
  * `serializationFormat()` y `serializationTimezone()` (estáticos): devuelven el formato y la zona horaria que usa `jsonSerialize()` según `kalion.dates.serialization_format` y `kalion.dates.serialize_to_local_tz`.
  * Se puede acceder a las propiedades de Carbon directamente sobre el VO gracias a `__get()` (`$post->date->year`, `$post->date->timestamp`...). Devuelven `null` si el valor es `null`.
* Nuevo método protegido `storageProps()` en `ReflectionResolvable` (entidades y DTO): igual que `props()`, pero con las fechas en su formato de almacenamiento (`toDb()`). Es lo que usan `toArrayDb()` y `toMakeArray()`.
* Nuevo caso `DateFormat::datetime_iso_offset` (`Y-m-d\TH:i:s.uP`): ISO-8601 con offset. Es el formato por defecto de `jsonSerialize()` cuando `kalion.dates.serialize_to_local_tz` es `true`.

### Changed

* (breaking) Configuraciones renombradas, porque no solo afectan al JSON sino también a `toArray()` de las entidades, colecciones y DTO:
  * `kalion.dates.json_format` => `kalion.dates.serialization_format` (env: `KALION_DATES_SERIALIZATION_FORMAT`, método de `KalionConfigReader`: `dateJsonFormat()` => `dateSerializationFormat()`).
  * `kalion.dates.json_local` => `kalion.dates.serialize_to_local_tz` (env: `KALION_DATES_SERIALIZE_TO_LOCAL_TZ`, método de `KalionConfigReader`: `dateJsonLocal()` => `dateSerializeToLocalTz()`).
* Value Objects de fecha (`AbstractDateVo`): ahora se distinguen dos representaciones de una fecha, cada una con su forma de salida y de entrada:
  * **Almacenamiento** (estricta, no depende de la configuración): sale por `toDb()`, `toArrayDb()` y `toMakeArray()` y entra por `from()`/`fromArray()` (sin cambios en `from()`: solo acepta `static::$formats` o los `$formats` recibidos).
  * **Serialización** (configurable con `kalion.dates.serialization_*`): sale por `jsonSerialize()` y `toArray()` y entra por `parse()`/`resolveFromArray()`.
  * `parse()` comprueba primero si el valor coincide exactamente con el formato de serialización (`serializationFormat()`) y, si coincide, lo interpreta con ese formato, en `$tz` o, por defecto, en la zona horaria de serialización (`serializationTimezone()`). Si no coincide, usa `CarbonImmutable::parse()` como antes. Así `parse()` siempre entiende lo que devuelve `jsonSerialize()`, y los formatos ambiguos como `d/m/Y` no se interpretan como `m/d/Y`.
  * (breaking) `jsonSerialize()` con un `serialization_format` personalizado: si `serialize_to_local_tz` es `false`, formatea la fecha en la zona horaria de la aplicación (`app.timezone`) en lugar de en `UTC` (igual que los casts de fecha con formato de Eloquent, `datetime:Y-m-d H:i`), y los formatos con el designador Zulu (`\Z`) se formatean siempre en `UTC` (antes, con `serialize_to_local_tz` a `true`, se formateaban en la zona local con una `Z` literal). Sin formato personalizado no cambia nada, y con `app.timezone` en `UTC` (el valor recomendado) tampoco.
* (breaking) `toArrayDb()` de las entidades (y por tanto `toArrayDb()` de las colecciones de entidades y `toArrayWith()`/`toArrayWithout()` con `$fromArrayDb = true`) devuelve las fechas en su formato de almacenamiento (`AbstractDateVo::toDb()`) en lugar de en el de serialización. Así, lo que se guarda en la base de datos no depende de `kalion.dates.serialization_*` y no se mandan a la BD strings como `2026-03-29T02:30:00.000000Z`.
* (breaking) `toMakeArray()` de los DTO (y de sus colecciones) devuelve las fechas en su formato de almacenamiento (`AbstractDateVo::toDb()`), ya que su objetivo es reconstruir el DTO con `fromArray()`. `toArray()` y `toJson()` siguen devolviendo el formato de serialización.

### Fixed

* Las entidades y los DTO con fechas ya se pueden reconstruir a partir de sus propios arrays, con cualquier configuración de serialización:
  * `Entity::resolveFromArray($entity->toArray())` y `Dto::resolveFromArray($dto->toArray())` (o del JSON de `toJson()`).
  * `Entity::fromArray($entity->toArrayDb(true))` y `Dto::fromArray($dto->toMakeArray())`.
  * Antes, con un `serialization_format` personalizado no funcionaba ninguna de las opciones y, con la configuración por defecto, `fromArray()` sobre `toArray()`/`toMakeArray()` fallaba en `DateVo` y `TimeVo`, cuyos `$formats` no incluyen el ISO-8601.
  * Si el formato de serialización pierde información (por ejemplo, `d/m/Y` no tiene la hora), la fecha reconstruida desde `toArray()` también la pierde.

### Migration notes

* Renombra las variables de entorno (`.env`):
  * `KALION_DATES_JSON_FORMAT` => `KALION_DATES_SERIALIZATION_FORMAT`
  * `KALION_DATES_JSON_LOCAL` => `KALION_DATES_SERIALIZE_TO_LOCAL_TZ`.
* Si tienes publicado `config/kalion.php`, renombra las keys:
  * `dates.json_format` => `dates.serialization_format`
  * `dates.json_local` => `dates.serialize_to_local_tz`
* En los tests, cambia las keys de `kalion()->config()->fake([...])` y las llamadas a `dateJsonFormat()`/`dateJsonLocal()` de `KalionConfigReader`.
* Si usas un `serialization_format` personalizado con `serialize_to_local_tz` a `false` y un `app.timezone` distinto de `UTC`, las fechas se serializan ahora en `app.timezone`. Para mantenerlas en `UTC`, añade `\Z` al formato (por ejemplo, `Y-m-d H:i:s\Z`) o pon `app.timezone` en `UTC`.
* Para reconstruir una entidad o un DTO a partir de su `toArray()` (o del JSON que has devuelto al front), usa `resolveFromArray()` y no `fromArray()`. `fromArray()` es estricto y solo acepta los formatos de almacenamiento: úsalo con `toArrayDb()`, `toMakeArray()` o los datos de la base de datos.
* Si usabas `toArrayDb()` o `toMakeArray()` esperando fechas en ISO-8601, ahora las fechas vienen en el formato de almacenamiento de cada VO (por ejemplo, `2026-03-29 04:30:00.000000` en `TimestampVo`).

## [v0.64.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.63.0-beta.0...v0.64.0-beta.0) - 2026-11-21

### Added

* **El dominio ya se puede usar sin levantar Laravel:** las clases del dominio de `Core` (Value Objects, entidades, DTOs, excepciones, `Random`...) ya no llaman a `config()`, `__()` ni `app()`, por lo que se pueden usar en tests unitarios de PHPUnit puro.
  * Nueva clase `Thehouseofel\Kalion\Core\Domain\KalionKernel`: es la parte del helper `kalion()` que no depende del framework, y la clase `Kalion` extiende de ella. Contiene:
    * `config()`: devuelve el nuevo `KalionConfigReader`.
    * `trans($key, $replace = [], $locale = null)`: usa el `translator` de Laravel si está disponible. Si no, devuelve la key con los reemplazos aplicados (`:name`, `:Name` y `:NAME`).
    * `env()`, `isProd()`, `isLocal()`, `isPre()`, `isTesting()` (antes estaban en `Kalion`) y el nuevo `isDebug()`.
    * `KalionKernel::flushState()`: olvida la instancia que se usa sin Laravel (y los valores de `fake()`). Pensado para el `tearDown()` de los tests.
  * Nueva clase `Thehouseofel\Kalion\Core\Domain\Support\KalionConfigReader` (sustituye a `Utilities\Internal\Config`):
    * Lee la configuración de Laravel si el contenedor está disponible. Si no, devuelve los valores por defecto del paquete (y los de Laravel para `app.env` => `production` y `app.debug` => `false`).
    * Métodos tipados (el valor se castea al tipo del valor por defecto): `appEnv()`, `appDebug()`, `authEnabled()`, `abilitiesEnabled()`, `minimumValueForId()`, `displayRoleInException()`, `displayPermissionInException()`, `exceptionsShowLogoutForm()` y `entityCalculatedPropsMode()`.
    * `get(string $key, mixed $default = null)`: lee cualquier key de la configuración.
    * `fake(array $values)` y `reset()`: sobrescriben keys de la configuración en los tests, con o sin Laravel (ej: `kalion()->config()->fake(['kalion.minimum_value_for_id' => 0])`).
  * Tests para `KalionKernel` y `KalionConfigReader`, con y sin Laravel. También comprueban que los valores por defecto de `KalionConfigReader` coincidan con los de `KalionConfigManager`.

### Changed

* **El dominio ya se puede usar sin levantar Laravel:**
  * (breaking) El helper `kalion()` declara ahora el tipo de retorno `KalionKernel` (antes `Kalion`). Con Laravel sigue devolviendo una instancia de `Kalion` (el docblock `@return Kalion` mantiene el autocompletado). Sin Laravel devuelve un `KalionKernel`, y llamar a un método que necesita Laravel (`renderCss()`, `layout()`...) lanza un `BadMethodCallException` con un mensaje descriptivo.
  * (breaking) Se ha eliminado la clase interna `Thehouseofel\Kalion\Core\Infrastructure\Utilities\Internal\Config`. `kalion()->config()` devuelve ahora un `Thehouseofel\Kalion\Core\Domain\Support\KalionConfigReader`.
  * `Kalion` se registra en el contenedor como `scoped` (con el alias `KalionKernel`), por lo que `kalion()` devuelve la misma instancia durante todo el ciclo de vida de la petición. Antes se creaba una instancia nueva en cada llamada. Al ser `scoped`, no se comparte estado entre peticiones de Octane.
  * `kalion()->env()` ya no se cachea. Ahora refleja siempre el valor actual de `app.env`.
  * El helper `kalion()` se ha movido de `helpers_infrastructure.php` a `helpers_domain.php`, porque ahora lo usa el dominio.
  * (breaking) Se ha eliminado el helper global `debug_enabled()`. Usa `kalion()->isDebug()`, que lee `app.debug` y funciona también sin Laravel.
  * Los tests unitarios ahora extienden de `PHPUnit\Framework\TestCase` y no levantan Laravel.
* (breaking) `DateHelper` se ha movido de `Thehouseofel\Kalion\Core\Infrastructure\Utilities\Date\DateHelper` a `Thehouseofel\Kalion\Core\Domain\Support\DateHelper`, porque no depende de la infraestructura y lo usa el dominio (`AbstractDateVo`).
* (breaking) `AbstractDateVo` se ha movido de `Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Abstracts` a `Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Abstracts\Base`, porque ahora extiende directamente de `AbstractValueObject`.
* Ahora las clases `AbstractValueObject` y `AbstractDataTransferObject` implementan `Stringable` ya que tenían definido el método `__toString()`.
* Ahora el método `__toString` del `AbstractValueObject` llama al `jsonSerialize`.

### Migration notes

* Si importabas `Thehouseofel\Kalion\Core\Infrastructure\Utilities\Internal\Config` (por ejemplo, como type-hint del resultado de `kalion()->config()`), cámbialo por `Thehouseofel\Kalion\Core\Domain\Support\KalionConfigReader`.
* Si tipabas el resultado de `kalion()` como `Kalion` en código que se puede ejecutar sin Laravel, tipalo como `KalionKernel`.
* Cambia las llamadas a `debug_enabled()` por `kalion()->isDebug()`.
* Cambia el `use` de `Thehouseofel\Kalion\Core\Infrastructure\Utilities\Date\DateHelper` por `Thehouseofel\Kalion\Core\Domain\Support\DateHelper`.
* Cambia el `use` de `Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Abstracts` por `Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Abstracts\Base`.
* **Tests unitarios sin Laravel:** ya no hace falta crear un contenedor falso (con `translator` o `hasDebugModeEnabled()`) para usar el dominio. Para cambiar la configuración, usa `kalion()->config()->fake([...])` (ej: `['app.debug' => true]`) y llama a `KalionKernel::flushState()` en el `tearDown()`.

## [v0.63.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.62.0-beta.0...v0.63.0-beta.0) - 2026-11-20

### Added

* Value Objects de fecha (`AbstractDateVo`: `DateVo`, `TimestampVo`, `TimeVo` y sus variantes nullables):
  * Nuevos métodos inmutables para cambiar de zona horaria, con la misma ergonomía que en Carbon. Devuelven una nueva instancia con el mismo instante:
    * `tz(DateTimeZone|string $timezone)` y su alias `timezone()`.
    * `utc()`: equivalente a `->tz('UTC')`. Pensado para guardar (`$post->date->utc()->toDatetimeYMD()`).
    * `local()`: convierte a la zona horaria de presentación (`kalion.dates.local_timezone`). Pensado para mostrar en las vistas (`$post->date->local()->toDatetimeDMYSlash()`).
  * Los métodos de Carbon se pueden llamar directamente sobre el VO gracias a `__call()` (`$post->date->toDateTimeString()`, `$post->date->diffForHumans()`...). Devuelven el resultado de Carbon (o `null` si el valor es `null`). La clase tiene la anotación `@mixin CarbonImmutable` para que el IDE los autocomplete.
  * Nuevo parámetro `$tz` en el constructor, en `from()` y en `parse()` para indicar la zona horaria del VO (por defecto, la de la aplicación). En `from()` y `parse()`, los strings sin zona horaria se interpretan en esa zona horaria (por ejemplo, `TimestampVo::from($value, tz: 'UTC')` para leer de una base de datos en `UTC` con un `app.timezone` local).
* Nueva configuración `kalion.dates.local_timezone` (`KALION_DATES_LOCAL_TIMEZONE`): zona horaria usada por `local()` para mostrar las fechas a los usuarios (por ejemplo, `Europe/Madrid`). No modifica el `app.timezone` de Laravel, que se recomienda dejar en `UTC`. Si no se configura, se usa `app.timezone`.
* Nuevas configuraciones para `jsonSerialize()` de los VOs de fecha (y por tanto `toArray()` de entidades, colecciones y DTO):
  * `kalion.dates.json_format` (`KALION_DATES_JSON_FORMAT`): formato de PHP del string devuelto (por ejemplo, `Y-m-d H:i:s`). Por defecto (`null`), ISO-8601 como Carbon y Eloquent.
  * `kalion.dates.json_local` (`KALION_DATES_JSON_LOCAL`): si es `true`, la fecha se convierte a `kalion.dates.local_timezone` antes de formatearla; si es `false` (por defecto), a `UTC`. Con formato por defecto y `true`, devuelve ISO-8601 con offset (`2026-03-29T04:30:00.000000+02:00`).
* Nuevos métodos en `DateHelper`:
  * `createFromFormat(string $format, string $date, DateTimeZone|string|null $tz = null)`: crea un `CarbonImmutable` con el formato exacto. Los strings con `\Z` se interpretan en `UTC` y el resto en `$tz` (por defecto, la zona horaria de la aplicación). Los campos que no aparecen en un formato con fecha se ponen a cero (`Y-m-d` => `00:00:00`, `m/Y` => día 1). Los formatos solo de hora (`H:i:s`) conservan la fecha actual. Si el string no coincide con el formato, lanza un `InvalidArgumentException`.
  * `firstMatchingFormat(string $date, array $formats)`: devuelve el primer formato que coincide, o `null` si no coincide ninguno.
  * `timezoneForFormat(string $format, DateTimeZone|string|null $default = null)`: devuelve la zona horaria en la que se expresa un string con ese formato: `UTC` para el designador Zulu literal (`\Z`, como en `DateFormat::datetime_eloquent`) y `$default` (por defecto, la zona horaria de la aplicación) en el resto de casos. Una `Z` sin escapar es el token de PHP para el offset en segundos, por lo que no se considera UTC.
  * `localTimezone()`: devuelve la zona horaria de `kalion.dates.local_timezone` o, si no está configurada, la de la aplicación.

### Changed

* Value Objects de fecha (`AbstractDateVo`):
  * (breaking) Ahora son un wrapper inmutable de `CarbonImmutable`: ya no extienden de `AbstractStringVo` y la propiedad `$value` contiene un `CarbonImmutable` (o `null`) en lugar del string recibido. Para obtener un string, usa los métodos `to...()` (`toDatetimeYMD()`, `toDatetimeDMYSlash()`...) o cualquier método de Carbon (`format()`, `toDateTimeString()`...).
  * (breaking) El `CarbonImmutable` se expresa siempre en la zona horaria indicada en `$tz` o, por defecto, en la de la aplicación (`app.timezone`), sea cual sea el origen del dato. Antes, un VO creado desde `$model->toArray()` de Eloquent (`2026-03-29T02:30:00.000000Z`) quedaba en `UTC` y uno creado desde la BD (`2026-03-29 04:30:00.000000`) en la zona horaria local, por lo que `toDatetimeDMYSlash()` o `format()` devolvían horas distintas para el mismo instante. Ahora ambos devuelven `29/03/2026 04:30:00` (con `Europe/Madrid`).
  * (breaking) El constructor recibe un `?DateTimeInterface` (y el nuevo `$tz`) en lugar de un `?string` y los formatos. Las fechas recibidas nunca se modifican, aunque sean mutables (`Carbon`, `DateTime`).
  * (breaking) `from($value, ?array $formats = null, $tz = null)` valida que el string coincida con uno de los formatos permitidos y lo interpreta con ese formato exacto (`DateHelper::createFromFormat()`) en lugar de con `CarbonImmutable::parse()`. Así, los formatos ambiguos como `d/m/Y` ya no se interpretan como `m/d/Y` (`05/11/2026` es el 5 de noviembre y no el 11 de mayo) y los valores con un día mayor que 12 (`18/11/2026`) ya no lanzan una excepción. Si recibe un `DateTimeInterface`, no se valida el formato. Está pensado para leer de la base de datos o comprobar si un string es una fecha válida.
  * (breaking) `parse($value, $tz = null)` ya no valida los formatos ni recibe `$toFormat` ni `$formats`: acepta cualquier valor que entienda `CarbonImmutable::parse()` o un `DateTimeInterface`. Está pensado para las fechas recibidas del front. Si el valor no es una fecha, lanza un `InvalidValueException`.
  * (breaking) `jsonSerialize()` devuelve la misma serialización que Carbon y Eloquent: ISO-8601 en `UTC` (`2026-03-29T02:30:00.000000Z`). En las entidades, colecciones y DTO, `toArray()` y `toArrayDb()` contienen ese mismo string (la reflexión usa `jsonSerialize()` en lugar de `->value` para los `AbstractDateVo`), por lo que ya no devuelven el `CarbonImmutable`.
  * `toNull()` y `toNotNull()` conservan la zona horaria de la instancia.
* `SnapshotDiff::between()` compara las fechas (`DateTimeInterface`) por instante, en lugar de por identidad, para no detectar cambios en las fechas de las entidades que no han cambiado.
* `DateHelper`
  * (breaking) `matchesFormat()` (y por tanto `matchesAnyFormat()` y la validación de los Value Objects de fecha) hace una comprobación puramente sintáctica en `UTC`, una zona horaria sin cambios de hora. Los formatos que incluyen su propio offset (`P`, `O`, `e`, `T`...) no se ven afectados.
  * (breaking) `mergeDateAndTime()` normaliza ambos parámetros a la zona horaria de la aplicación antes de combinarlos y devuelve el resultado en esa zona horaria. Antes, una fecha en `UTC` aportaba su día en `UTC`, que podía ser distinto del día local. Ahora acepta cualquier `DateTimeInterface` y no modifica los parámetros.
  * `compare()` acepta ahora cualquier `DateTimeInterface`. La comparación sigue siendo entre instantes, por lo que no depende de la zona horaria de cada operando.
* Paginación de colecciones de entidades (`AbstractCollectionEntity`):
  * **Ahora se permiten valores del `->simplePaginte()`:** Se hacen nullables las propiedades `$total` y `$lastPage` de la clase `PaginationDataDto` para admitir el `simplePaginate()` de Laravel
  * (breaking) Se ha renombrado las propiedades de la clase `PaginationDataDto` a `snake_case`
  * (breaking) Ahora el `jsonSerialize` devuelve el array completo del `paginationData`. De esta forma es coherente con el paginador de Laravel y delega la tarea de transformar los datos al tabulator.

### Removed

* Value Objects de fecha (`AbstractDateVo`):
  * (breaking) Se ha eliminado `fromCarbon()`. Su lógica está ahora en el constructor: `new TimestampVo($carbon)` o `TimestampVo::from($carbon)`.
  * (breaking) Se ha eliminado `carbon()`, ya que `$value` es ahora el `CarbonImmutable`.
  * (breaking) Se ha eliminado `format()`, que ahora es el de Carbon (a través de `__call()`).
  * (breaking) Se han eliminado los métodos heredados de `AbstractStringVo` (por ejemplo, `contains()`).

### Fixed

* `KalionServiceProvider`: Mover el `pushMiddlewareToGroup` del `EnsureValidCookies` como callback dentro del `$this->app->booted()`. Si no, es posible que otros paquetes usen `$kernel->prependToMiddlewarePriority()` lo que provoca que el `pushMiddlewareToGroup` no tenga efecto.
* `DateHelper::matchesFormat()` fallaba con los timestamps de Eloquent (`Y-m-d\TH:i:s.u\Z`) cuya hora UTC coincidía con una hora inexistente en la zona horaria de la aplicación por el cambio de hora (por ejemplo, `2026-03-29T02:30:00.000000Z` con `Europe/Madrid`). Esto impedía crear `TimestampVo` desde `created_at`/`updated_at`. Ahora el valor se interpreta en `UTC`.
* `DateHelper::matchesFormat()` ya no da falsos negativos con horas locales inexistentes (`2026-03-29 02:30:00` con `Europe/Madrid`). Igual que en PHP y Carbon, al convertirlas a fecha se desplazan hacia delante (`03:30:00`).
* Los formatos personalizados que se pasaban a los Value Objects de fecha (`DateVo::from($value, $formats)`) se ignoraban en la validación, porque se asignaban después de validar. Por eso se validaba siempre con los formatos por defecto de la clase.
* `fromCarbon()` y `parse()` con un formato con `\Z` generaban la hora local con una `Z` falsa (ahora el instante se conserva siempre, porque el VO guarda el `CarbonImmutable`).
* `TimeNullVo` extendía de `AbstractTimestampVo` en lugar de `AbstractTimeVo`, por lo que no aceptaba el formato `H:i:s`.

### Migration notes

* Fechas:
  * **`$value` es un `CarbonImmutable`:** el código que usaba `$vo->value` como string debe usar un método `to...()` (`$vo->toDatetimeYMD()`) o de Carbon (`$vo->format('...')`, `$vo->toDateTimeString()`). Sustituye `$vo->carbon()` por `$vo->value` (o llama a los métodos de Carbon directamente sobre el VO).
  * **Constructor:** `new DateVo('2026-11-18 10:00:00')` ya no es válido. Usa `DateVo::from('2026-11-18 10:00:00')` (con validación de formato) o `DateVo::parse(...)` (flexible). Las clases hijas que sobrescriban el constructor deben adaptar su firma: `__construct(?DateTimeInterface $value, DateTimeZone|string|null $tz = null)`.
  * **`fromCarbon($carbon)`:** sustitúyelo por `from($carbon)` o `new TimestampVo($carbon)`. El parámetro `$toFormat` ya no existe, porque el VO no guarda un string: el formato se elige al convertirlo (`to...()`, `format()`).
  * **`parse($value, $toFormat, $formats)`:** ahora es `parse($value, $tz)`. Si necesitas validar el formato, usa `from($value, $formats)`.
  * **Zona horaria:** el VO se expresa siempre en `app.timezone` (o en `$tz`), aunque el valor venga en `UTC` (`...Z`). Usa `utc()`, `local()` o `tz()` para convertirlo.
  * **Recomendación:** deja `app.timezone` en `UTC`, configura `KALION_DATES_LOCAL_TIMEZONE` (por ejemplo, `Europe/Madrid`) y usa `local()` para mostrar las fechas en las vistas. Si mantienes un `app.timezone` local con la base de datos en `UTC`, lee con `from($value, tz: 'UTC')` y guarda con `utc()`.
  * **Serialización:** `jsonSerialize()` y el `toArray()` de las entidades serializado a JSON devuelven `2026-03-29T02:30:00.000000Z` (como Eloquent), en lugar del string recibido. `toArray()` y `toArrayDb()` contienen ese mismo string.
  * **Formatos `d/m/Y`:** los valores que antes se interpretaban como `m/d/Y` (por ejemplo, `05/11/2026` como el 11 de mayo) se interpretan ahora correctamente. Revisa los datos que se hayan generado a partir de esas fechas.
  * **Formatos personalizados:** al aplicarse ahora en la validación, los valores que antes pasaban por los formatos por defecto pueden fallar si no coinciden con los formatos indicados. Revisa las llamadas a `from($value, $formats)`.
* Colecciones:
  * Si se esperaba que una `CollectionEntity` paginada devolviera `last_row` en `jsonSerialize()` se debe cambiar en el Tabulator del JS: `dataReceiveParams:{"last_row":"total"}`. 

## [v0.62.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.61.2-beta.0...v0.62.0-beta.0) - 2026-11-02

### Added

* Nuevos métodos en las colecciones (`AbstractCollectionBase`): `skip(int $count)`, `slice(int $offset, ?int $length = null)`, `reverse()` y `partition(callable $callback)` (devuelve `[static, static]`). Trabajan directamente sobre los items de la colección, conservan las claves y las instancias originales, y en las colecciones `Relatable` mantienen `with` e `isFull`.
* Las colecciones de entidades paginadas conservan la paginación al reordenar o reindexar: `values()`, `reverse()`, `sort()`, `sortBy()`/`sortByDesc()` y `sortDesc()` mantienen `isPaginate()` y `paginationData()`, por lo que `jsonSerialize()` sigue devolviendo `{last_page, last_row, data}` (por ejemplo, al reordenar una página antes de enviarla a Tabulator). Solo se reordena la página actual, no el conjunto completo. El resto de métodos que devuelven un subconjunto (`filter()`, `where()`, `reject()`, `unique()`, `take()`, `skip()`...) siguen perdiendo la paginación, igual que antes.

### Changed

* **(breaking) Cambio de licencia:** El paquete ha migrado de la licencia GNU GPL a la licencia [Mozilla Public License 2.0 (MPL-2.0)](LICENSE). Esto permite integrar libremente Kalion en proyectos comerciales de Laravel sin obligar a los usuarios a liberar el código de su aplicación principal.
* (breaking) Los métodos `filter()` y `reject()` de las colecciones (`AbstractCollectionBase`) trabajan ahora sobre los items originales en lugar de sobre su representación en array (`toMakeArray()`/`toArray()`):
  * El callback recibe la propia instancia (entidad, DTO, Value Object...) y su clave, por lo que se pueden usar type-hints (`fn(MyEntity $e) => ...`) y métodos de dominio (`$e->getType()`), igual que en `first($callback)` y `last($callback)`. Los callbacks que leían arrays (`fn($i) => $i['campo']`) dejan de funcionar y deben usar las propiedades o métodos del objeto (`fn(MyEntity $e) => $e->campo->value`). En `CollectionAny` el callback recibe el item tal cual se guardó.
  * La colección resultante contiene las mismas instancias (`$coll->filter(fn() => true)->first() === $coll->first()`): ya no se reconstruyen con `fromArray()`, por lo que se conservan los valores `computed` cacheados y cualquier estado interno, y se evita el coste de serializar y revalidar la colección. En las colecciones `Relatable` se conservan `with` e `isFull`; la información de paginación no se conserva (igual que antes).
  * Ambos métodos declaran ahora el tipo de retorno `static` (y `filter()` el parámetro `?callable`), por lo que las clases hijas que los sobrescriban deben adaptar su firma.
  * `reject()` con un valor no invocable (`reject(5)`, `reject('a')`) sigue comparando sobre la representación en array (el valor escalar en las colecciones de Value Objects), pero devuelve las instancias originales.
* (breaking) Las variantes con callable de `every()`, `sort()`, `sortBy()`/`sortByDesc()`, `unique()`, `groupBy()`, `max()`, `min()` e `implode()` reciben ahora los items originales (entidad, DTO, Value Object...) en lugar de arrays, igual que `filter()` y `reject()`. Los callbacks que leían arrays (`fn($i) => $i['campo']`) deben usar las propiedades o métodos del objeto. Se considera callable cualquier valor invocable que no sea un string (mismo criterio que Laravel), por lo que las variantes por campo (`sortBy('name')`, `unique('code')`, `groupBy('type')`, `max('price')`...) no cambian y siguen trabajando sobre la representación en array. En `groupBy()` con callable, cada grupo contiene las mismas instancias. Lo mismo ocurre en `sortBy()`/`sortByDesc()` con un array de comparaciones (`sortBy([['name', 'asc'], fn($a, $b) => ...])`): los comparadores callable reciben los items originales y los campos se comparan sobre la representación en array.
* (breaking) `where()` y `firstWhere()` con un callable como primer argumento delegan ahora en `filter()`: el callback recibe los items originales (entidad, DTO, Value Object...) y su clave en lugar de arrays, y la colección resultante contiene las mismas instancias. Los callbacks que leían arrays (`fn($i) => $i['campo']`) deben usar las propiedades o métodos del objeto. Las variantes por campo (`where('campo', 'valor')`, `where('campo', '>', 1)`...) no cambian.
* Los métodos que filtran u ordenan por campo (`where()`, `whereIn()`, `whereNotIn()`, `whereNotNull()`, `firstWhere()`, `unique()` sin callable, `sort()` sin callable, `sortDesc()`, `sortBy()`/`sortByDesc()` por campo, `reject()` con un valor, `diff()` y los grupos de `groupBy()` por campo) siguen calculando el resultado sobre la representación en array (`toArray()`: props y valor escalar de los Value Objects), pero ahora devuelven las instancias originales en el orden resultante en lugar de reconstruirlas con `fromArray()`. Se conservan la identidad de los objetos (`===`), los valores `computed` cacheados y, en las colecciones `Relatable`, `with` e `isFull`. El tratamiento de las claves no cambia (se conservan, salvo en `groupBy()` sin `$preserveKeys`, que sigue reindexando cada grupo), excepto en `diff()` (ver más abajo).
* `diffKeys()` compara ahora directamente las claves de los items (y las de `$items`, si es una colección del paquete, una `Collection` de Laravel o un iterable), sin serializar ningún item, y devuelve las instancias originales conservando las claves.
* `values()` y `take()` trabajan ahora directamente sobre los items, sin serializar ni reconstruir la colección, y conservan las instancias originales.
* (breaking) Cambios en la representación de los items que usan los métodos de las colecciones:
  * `flatten()` y `flip()` devuelven ahora siempre una `CollectionAny` (igual que `map()`, `pluck()`, `collapse()`, `merge()` y `select()`) en lugar de una instancia de la propia colección (`static`). Ambos generan items nuevos que no son del tipo de la colección: `flatten()` aplana los campos de todos los items en una lista de escalares y `flip()` deja como valores las claves antiguas. Antes se intentaba reconstruir la colección tipada con `fromArray()` a partir de esos escalares, lo que daba resultados sin sentido o lanzaba excepciones. En las colecciones `Relatable` se conservan `with` e `isFull`. El código que dependa de recibir la colección tipada debe convertir el resultado explícitamente (por ejemplo, con `->toCollection(MiColeccion::class)`).
  * Los métodos que comparan, filtran, ordenan o extraen campos usan ahora siempre la misma representación de los items: `toArray()`. Antes unos usaban `toMakeArray()` (`where()`, `whereIn()`, `whereNotIn()`, `sort()`, `sortBy()`, `sortDesc()`, `unique()`, `reject()` con un valor, `diff()`, `groupBy()` por campo, `flatten()` y `flip()`) y otros `toArray()` (`contains()`, `every()`, `pluck()`, `max()`, `min()`, `implode()`...). Solo afecta a las colecciones de DTO (`MakeArrayable`), únicos items en los que ambos formatos difieren (en entidades y Value Objects son idénticos):
    * Los métodos anteriores ven ahora también los campos que solo aparecen en el `toArray()` del DTO (campos `#[Computed]` o añadidos en un override de `toArray()`), igual que `pluck()` y `contains()`. Por ejemplo, `where('campo_computed', 'valor')` o `sortBy('campo_computed')` antes no encontraban el campo y ahora sí.
    * `flatten()` y `flip()` incluyen también esos campos.
    * `diff($items, $field)` deja de mezclar formatos: compara `toArray()` en las dos colecciones (antes `$this` usaba `toMakeArray()` y `$items->pluck()` usaba `toArray()`). `diff($items)` sin campo compara también los campos computed.
    * `toMakeArray()` queda reservado para reconstruir los items con `fromArray()` (`toCollection()`).
  * `merge()` trabaja ahora sobre los items originales de ambos lados en lugar de sobre la representación en array de `$this`: `$entities->merge($otros)` devuelve una `CollectionAny` con las entidades (DTO, Value Objects...) tal cual, sin convertirlas a array. Antes los items de `$this` se convertían a array y, si `$items` era otra colección del paquete, sus items se quedaban como objetos, por lo que el resultado mezclaba ambos formatos. Si `$items` es una colección del paquete o de Laravel se usan sus items (`all()`); el resto de valores se convierten igual que en Laravel. El código que esperaba arrays debe llamar a `->toArray()` sobre el resultado.
  * `collapse()` (y por tanto `flatMap()`) trabaja ahora sobre los items originales, igual que en Laravel: une los items que sean arrays o colecciones (del paquete o de Laravel) y conserva los objetos que contengan. Por ejemplo, `$coll->groupBy('type')->collapse()` o `$coll->flatMap(fn($e) => $e->tags())` devuelven las entidades y no sus arrays. Los items que no son arrays ni colecciones (por ejemplo, las entidades de una colección tipada) se ignoran; antes se convertían a array y se mezclaban sus campos, lo que no tenía sentido.
* (breaking) `diff()` y `select()` conservan ahora las claves, igual que en Laravel y que el resto de métodos que filtran (`where()`, `filter()`, `reject()`, `diffKeys()`...). Antes reindexaban el resultado. Si se necesitan claves consecutivas, hay que llamar a `->values()`.
* (breaking) Todos los métodos públicos de `AbstractCollectionBase` declaran ahora su tipo de retorno nativo (`static`, `CollectionAny`, `bool`, `string`, `array`, `mixed`...). Las clases hijas que sobrescriban alguno de estos métodos deben declarar un tipo de retorno compatible (por ejemplo, `public function first(?callable $callback = null, $default = null): mixed`). Las sobrescrituras de `first()` en `AbstractCollectionEntity`, `AbstractCollectionDto` y `AbstractCollectionVo` ya se han adaptado.
* (breaking) `prepend()` y `offsetSet()` (`$coll[] = $item`, `$coll['clave'] = $item`) validan ahora el tipo del item igual que `push()` y `put()`: en las colecciones tipadas (`#[CollectionOf]`/`ITEM_TYPE`) lanzan un `TypeError` si el item no es del tipo esperado. Antes permitían añadir cualquier valor (por ejemplo, arrays sin convertir). `CollectionAny` sigue aceptando cualquier valor.
* (breaking) Se eliminan `AbstractCollectionEntity::setIsPaginate()` y `AbstractCollectionEntity::setPaginationData()`. La paginación es un dato de origen que solo establece `fromArray()`/`resolveFromArray()` a partir de la página de Laravel, y los setters permitían estados incoherentes (colección «paginada» sin datos de paginación). `isPaginate()` se deriva ahora de `paginationData()` (es `true` si y solo si hay datos de paginación) y desaparece la propiedad `$isPaginate`.

### Fixed

* `contains()` y `doesntContain()` trataban como callable cualquier string que coincidiera con una función de PHP (`'count'`, `'date'`, `'key'`...), por lo que `contains('count', 3)` buscaba sobre los objetos en lugar de sobre su representación en array y podía dar resultados incorrectos con Value Objects. Ahora usan el mismo criterio que Laravel: los strings siempre se tratan como campos.
* `offsetSet()` con `$offset` `null` (`$coll[] = $item`) guardaba el item con la clave `''` en lugar de añadirlo al final. Ahora lo añade al final, igual que en Laravel.
* `pluck()` con un campo en `camelCase` (por ejemplo `pluck('tagTypeId')`) devolvía `null` cuando la colección no tenía la clave `0`, situación habitual ahora que `where()`, `filter()`, `skip()`, `reject()`… conservan las claves. La normalización a `snake_case` tomaba como primer item `$data[0] ?? $data` (es decir, la colección entera si faltaba la clave `0`); ahora usa el primer item real (`array_key_first()`).
* `map()`, `mapWithKeys()` y `groupBy()` construían la `CollectionAny` resultante con el `toArray()` de la Collection de Laravel, que convierte en array cualquier item `Arrayable`. Ahora usan `all()`, por lo que los valores se guardan tal cual. Los objetos del paquete (entidades, DTO, Value Objects y colecciones) no implementan `Arrayable`, así que su comportamiento no cambia; sí cambia para los callbacks de `map()`/`mapWithKeys()` que devuelvan objetos `Arrayable` de Laravel (modelos Eloquent, `Collection`...), que antes se convertían en arrays y ahora se conservan como objetos.
* Se han declarado explícitamente como nullables los parámetros con valor por defecto `null` y tipo no nullable (nullable implícito, obsoleto en PHP 8.4): `AbstractCollectionBase::diff()`, `AbstractCollectionVo::fromArray()`, `AbstractEntity::fromArray()`, `AbstractEntity::resolveFromArray()`, `AbstractEntity::createFake()`, `AbstractDateVo::fromCarbon()`, `AbstractDateVo::parse()`, `SystemProcessInspector::assert()` y los helpers `safe_route()` y `user()`. El comportamiento no cambia. También se ha corregido el PHPDoc de la fachada `Process` (`assert()`, `assertQueue()` y `assertReverb()`).
* `TabulatorFilterCollection::except()` lanzaba un `TypeError`, ya que su callback (`fn(TabulatorFilterDto $f) => ...`) recibía arrays en lugar de DTO. Funciona correctamente con el nuevo comportamiento de `filter()`.
* `flatten()` y `select()` construían la `CollectionAny` resultante con el `toArray()` de la Collection de Laravel, igual que `map()`. Ahora usan `all()`.
* `sortByDesc()` con un array de comparaciones (`sortByDesc(['name'])`) ordenaba en orden ascendente, ya que el array se pasaba sin marcar como `desc`. Ahora aplica todas las comparaciones en orden descendente, igual que Laravel.
* `whereIn()` y `whereNotIn()` no encontraban coincidencias cuando `$values` era una colección del paquete (por ejemplo, `whereIn('id', $collectionIds)`), porque comparaban los valores escalares con los Value Objects. Ahora usan la representación en array (`toArray()`) de esa colección.
* `diff($items, $field)` lanzaba un error si `$field` estaba en `camelCase` o con notación de puntos, porque leía `$item[$field]` directamente mientras que `$items->pluck($field)` sí lo normalizaba. Ahora usa la misma normalización que `pluck()`.
* Las colecciones de entidades obtenidas con métodos que pierden la paginación (`filter()`, `where()`, `take()`...) conservaban los datos de la paginación original en `paginationData()` aunque `isPaginate()` devolviera `false`. Ahora `paginationData()` devuelve `null`.
* `AbstractCollectionEntity::$paginationData` no tenía valor por defecto, por lo que `paginationData()` lanzaba un `Error` en las colecciones creadas con `new` (sin pasar por `fromArray()`). Ahora es `null` por defecto, y `jsonSerialize()` devuelve la lista de items cuando no hay datos de paginación.

### Migration notes

**Migración a MPL-2.0:** El paquete pasa de GNU GPL a **Mozilla Public License 2.0**. No tienes que cambiar nada en tu código de Laravel, pero si utilizas herramientas automáticas de auditoría de licencias (como FOSSA o Snyk) en tu CI/CD, recuerda actualizar sus reglas para permitir `MPL-2.0`.

Esta versión cambia el comportamiento de las colecciones (`AbstractCollectionBase` y sus hijas: `AbstractCollectionEntity`, `AbstractCollectionDto`, `AbstractCollectionVo` y `CollectionAny`). Regla general: **los métodos trabajan con los items originales (entidades, DTO, Value Objects...) y ya no con su representación en array**. Las variantes por campo (`where('campo', 'valor')`, `sortBy('campo')`...) no cambian.

#### 1. Callbacks: reciben el objeto, no un array

Afecta a `filter()`, `reject()`, `where(callable)`, `firstWhere(callable)`, `every()`, `sort()`, `sortBy()`/`sortByDesc()`, `unique()`, `groupBy()`, `max()`, `min()` e `implode()` cuando se les pasa un callable. Los comparadores callable de `sortBy([...])` también reciben ahora los items.

```php
// Antes: el callback recibía un array
$tags->filter(fn(array $t) => $t['code'] === 'php');
$tags->sortBy(fn($t) => $t['name']);

// Ahora: recibe la entidad / DTO / Value Object
$tags->filter(fn(TagEntity $t) => $t->code->value === 'php');
$tags->sortBy(fn(TagEntity $t) => $t->name->value);
```

Cómo localizarlos en el proyecto (regex, revisión manual):

* Callbacks que leen claves de array: `fn\(\$?\w+\)\s*=>\s*\$\w+\['` y `function\s*\(\$?\w+\)[^{]*\{[^}]*\$\w+\['`.
* Type-hints `array` en callbacks de colecciones: `(filter|reject|where|every|sortBy|sortByDesc|unique|groupBy|max|min|implode|firstWhere)\(\s*(static\s+)?(fn|function)\s*\(\s*array\b`.

En los Value Objects, accede al valor con `->value` (`fn(IdVo $id) => $id->value > 3`). Si necesitas el array, llama a `$item->toArray()` dentro del callback.

#### 2. Los resultados conservan las mismas instancias

`filter()`, `reject()`, `where*()`, `sort*()`, `unique()`, `take()`, `values()`, `diff()`, `groupBy()`... devuelven ahora los **mismos objetos** (`===`) en lugar de copias reconstruidas con `fromArray()`. No requiere cambios, pero:

* Si mutabas el resultado esperando que no afectara a la colección original, ahora sí afecta (los objetos son los mismos).
* Se conservan los valores `computed` cacheados y el estado interno.

#### 3. Métodos que ahora devuelven `CollectionAny`

`flatten()` y `flip()` devuelven siempre `CollectionAny` (antes `static`). `merge()` y `collapse()` también trabajan con los items originales. Si necesitas la colección tipada, conviértela:

```php
// Antes
$result = $tagTypes->flatten();            // intentaba construir TagTypeCollection

// Ahora
$result = $tagTypes->flatten();            // CollectionAny de escalares
$typed  = $tagTypes->flatten()->toCollection(MiColeccion::class);
```

`merge()` ya no convierte los items de la colección a array:

```php
// Antes: ['id' => 1, ...] (array) mezclado con objetos
$entities->merge($others)->all();

// Ahora: entidades tal cual. Si necesitas arrays:
$entities->merge($others)->toArray();
```

`collapse()` / `flatMap()` unen los items que sean arrays o colecciones y conservan los objetos que contengan. Si lo usabas sobre una colección de entidades esperando campos mezclados, revisa el resultado: esas entidades se ignoran.

#### 4. `diff()` y `select()` conservan las claves

```php
// Antes: [0 => a, 1 => c] (reindexado)
// Ahora: [0 => a, 2 => c]  (igual que Laravel)
$result = $coll->diff($other);

// Si necesitas claves consecutivas:
$result = $coll->diff($other)->values();
```

Busca usos de `->diff(` y `->select(` donde se acceda por índice (`[0]`, `->get(0)`, `foreach` con `$i`) y añade `->values()`.

#### 5. Validación de tipo en `prepend()` y `$coll[] = ...`

`prepend()`, `put()` y la asignación por índice validan ahora el tipo del item y lanzan `TypeError` en colecciones tipadas.

```php
// Antes: se aceptaba un array sin convertir
$tags[] = ['id' => 1, 'name' => 'php'];

// Ahora
$tags[] = TagEntity::fromArray(['id' => 1, 'name' => 'php']);
```

`CollectionAny` sigue aceptando cualquier valor. Además, `$coll[] = $x` añade al final (antes guardaba el item con la clave `''`).

#### 6. DTO: `toArray()` en lugar de `toMakeArray()` en las comparaciones

En colecciones de DTO, `where`, `whereIn`, `sort*`, `unique`, `diff`, `groupBy`, `flatten`, `flip`... ven ahora los campos que solo aparecen en `toArray()` (campos `#[Computed]` y los añadidos en un override). Solo afecta si tenías un campo con el mismo nombre en `toMakeArray()` y `toArray()` con valores distintos.

#### 7. Clases hijas que sobrescriben métodos de la colección

Todos los métodos públicos de `AbstractCollectionBase` tienen ahora tipo de retorno nativo. Si sobrescribes alguno, adapta la firma:

```php
// Antes
public function first(?callable $callback = null, $default = null) { ... }
public function filter(callable $callback = null) { ... }

// Ahora
public function first(?callable $callback = null, $default = null): mixed { ... }
public function filter(?callable $callback = null): static { ... }
```

Referencia de tipos: `static` (`filter`, `reject`, `where*`, `sort*`, `unique`, `take`, `values`, `diff`, `diffKeys`, `each`, `push`, `put`, `prepend`), `CollectionAny` (`map`, `mapWithKeys`, `flatMap`, `pluck`, `flatten`, `flip`, `merge`, `collapse`, `select`, `groupBy`, `keys`), `bool` (`contains`, `doesntContain`, `every`, `isEmpty`, `isNotEmpty`), `string` (`implode`, `join`), `array` (`all`), `mixed` (`first`, `last`, `firstWhere`, `get`, `max`, `min`).

Para localizar sobrescrituras: `grep -rEn "extends\s+(Abstract)?Collection\w*" app/ src/` y revisa los `public function` de esas clases.

#### 8. Valores no `callable` en `contains()`

Los strings nunca se tratan como funciones (`'count'`, `'date'`, `'key'`...): son siempre nombres de campo. Si pasabas el nombre de una función de PHP como callable, usa un `Closure` (`fn($i) => count($i)`).

#### 9. `map()`, `mapWithKeys()`, `merge()`, `groupBy()`, `flatten()` y `select()` con objetos `Arrayable`

Los valores devueltos que sean objetos `Arrayable` de Laravel (modelos Eloquent, `Collection`...) ya no se convierten en arrays: se guardan tal cual. Si dependías de esa conversión, llama a `->toArray()` en el callback.

#### 10. Paginación: setters eliminados

`setIsPaginate()` y `setPaginationData()` ya no existen. La paginación solo se establece al crear la colección con `fromArray()`/`resolveFromArray()` a partir de la página de Laravel; `isPaginate()` y `paginationData()` se mantienen. Busca `->setIsPaginate(` y `->setPaginationData(` y elimínalos (si construías la colección a mano, crea la colección desde la página paginada).

#### Lista de comprobación

1. Buscar callbacks con arrays (regex del punto 1) y pasarlos a objetos.
2. Buscar `->diff(` / `->select(` con acceso por índice y añadir `->values()`.
3. Buscar `->flatten(` / `->flip(` / `->merge(` / `->collapse(` que esperen la colección tipada o arrays.
4. Buscar `[] =`, `->prepend(` y `->put(` con arrays sin convertir sobre colecciones tipadas.
5. Revisar clases propias que sobrescriban métodos de colección (tipos de retorno).
6. Buscar `->setIsPaginate(` y `->setPaginationData(` y eliminarlos.
7. Ejecutar los tests: los fallos suelen ser `TypeError` (un array donde se espera un objeto) o `Cannot access offset on object`.

#### Prompt para Copilot

```text

    ## Rol y objetivo
    
    Eres un asistente de migración. Debes adaptar esta app Laravel a `kalel1500/kalion` v0.62.0-beta.0.
    Cambia el comportamiento de las colecciones del paquete: `AbstractCollectionBase` y sus hijas
    `AbstractCollectionEntity`, `AbstractCollectionDto`, `AbstractCollectionVo` y `CollectionAny`.
    
    **Regla general nueva:** los métodos de colección trabajan con los items originales
    (entidades, DTO, Value Objects) y devuelven esas mismas instancias.
    Ya no los convierten a array ni los reconstruyen con `fromArray()`.
    Las variantes por campo (`where('campo', 'valor')`, `sortBy('campo')`, `unique('campo')`...) NO cambian.
    
    No cambies lógica de negocio. Solo adapta lo afectado por los puntos de abajo.
    Trabaja por fases: busca, lista los hallazgos, aplica el cambio y ejecuta los tests.
    Ante la duda, no adivines: déjalo marcado con `// TODO(kalion-migration):` y explica por qué.
    
    ---
    
    ## 1. Resumen de breaking changes
    
    | #  | Cambio                                                                                                | Impacto                                              |
    |----|-------------------------------------------------------------------------------------------------------|------------------------------------------------------|
    | 1  | Los callbacks reciben el **objeto** (entidad/DTO/VO) y su clave, no un array                          | Alto: `TypeError` o `Cannot access offset on object` |
    | 2  | `diff()` y `select()` **conservan las claves** (antes reindexaban)                                    | Medio: accesos por índice (`[0]`) devuelven `null`   |
    | 3  | `flatten()` y `flip()` devuelven siempre `CollectionAny` (antes `static`)                             | Medio                                                |
    | 4  | `merge()` y `collapse()`/`flatMap()` trabajan con los items originales y devuelven `CollectionAny`    | Medio                                                |
    | 5  | `prepend()`, `put()` y `$coll[] = x` **validan el tipo** (`TypeError` en colecciones tipadas)         | Alto si se añaden arrays                             |
    | 6  | Todos los métodos públicos de la colección tienen **tipo de retorno nativo**                          | Alto si la app sobrescribe métodos                   |
    | 7  | En DTO, las comparaciones usan `toArray()` (antes `toMakeArray()`)                                    | Bajo                                                 |
    | 8  | Los resultados son las **mismas instancias** (`===`), no copias                                       | Bajo: cuidado con mutaciones                         |
    | 9  | Los strings nunca son callables en `contains()` y similares                                           | Bajo                                                 |
    | 10 | `map`/`mapWithKeys`/`merge`/`groupBy`/`flatten`/`select` ya no convierten objetos `Arrayable` a array | Bajo                                                 |
    | 11 | Se eliminan `setIsPaginate()` y `setPaginationData()` de `AbstractCollectionEntity`                   | Bajo: `Error` si se llaman                           |
    
    Métodos nuevos disponibles: `skip()`, `slice()`, `reverse()` y `partition()`.
    
    ---
    
    ## 2. Qué buscar y cómo adaptarlo
    
    Los patrones regex son orientativos y pueden dar falsos positivos. Revisa cada hallazgo manualmente.
    
    ### Paso 1. Inventario
    1. Lista todas las clases de la app que extiendan `AbstractCollectionEntity`, `AbstractCollectionDto`,
       `AbstractCollectionVo`, `AbstractCollectionAny` o `CollectionAny`.
       Búsqueda: `extends\s+(Abstract)?Collection(Entity|Dto|Vo|Any|Base)?\b`.
    2. Lista las variables o propiedades que contengan esas colecciones.
       Trabaja sobre los usos de esas colecciones, no sobre los `collect()` de Laravel, que NO cambian.
    
    ### Paso 2. Callbacks que leen arrays (cambio 1)
    Afecta a estos métodos cuando reciben un callable:
    `filter`, `reject`, `where`, `firstWhere`, `every`, `sort`, `sortBy`, `sortByDesc`, `unique`, `groupBy`, `max`, `min`, `implode`.
    También afecta a los comparadores callable dentro de `sortBy([...])`.
    
    Búsquedas:
    - `->(filter|reject|where|firstWhere|every|sortBy|sortByDesc|sort|unique|groupBy|max|min|implode)\(\s*(static\s+)?(fn|function)\b`
    - Dentro de esos callbacks: `\$\w+\['[^']+'\]` o `\$\w+\["[^"]+"\]`
    - Type-hint `array`: `(fn|function)\s*\(\s*array\s+\$`
    
    Regla de adaptación:
    - Entidad o DTO: `$i['campo']` → `$i->campo` (si es Value Object, `$i->campo->value`).
    - Value Object: `$v` → `$v->value`.
    - Claves en `snake_case` del array (`$i['tag_type_id']`) → propiedad en `camelCase` (`$i->tagTypeId->value`).
    - Si necesitas el array completo: `$i->toArray()`.
    - Si había type-hint `array`, cámbialo por la clase del item.
    
    ```php
    // ANTES
    $tags->filter(fn(array $t) => $t['code'] === 'php');
    $tags->sortBy(fn($t) => $t['name']);
    $ids->filter(fn($id) => $id > 3);                 // CollectionIds (VO)
    $tags->groupBy(fn($t) => $t['tag_type_id']);
    
    // DESPUÉS
    $tags->filter(fn(TagEntity $t) => $t->code->value === 'php');
    $tags->sortBy(fn(TagEntity $t) => $t->name->value);
    $ids->filter(fn(IdVo $id) => $id->value > 3);
    $tags->groupBy(fn(TagEntity $t) => $t->tagTypeId->value);
    ```
    
    Si el callback solo compara un campo, valora simplificar con la variante por campo,
    que no cambia: `$tags->where('code', 'php')`.
    
    Caso especial `sortBy([...])` con comparadores callable:
    ```php
    // ANTES: $a y $b eran arrays
    $coll->sortBy([['name', 'asc'], fn($a, $b) => $a['id'] <=> $b['id']]);
    // DESPUÉS: $a y $b son los items
    $coll->sortBy([['name', 'asc'], fn(TagEntity $a, TagEntity $b) => $a->id->value <=> $b->id->value]);
    ```
    Los campos string de `['name', 'asc']` se siguen leyendo del array: no cambian.
    
    ### Paso 3. `diff()` y `select()` (cambio 2)
    Búsqueda: `->diff\(`, `->select\(`
    Para cada uso, comprueba si el resultado se accede por índice (`[0]`, `->get(0)`, `->first()` no afecta),
    se itera asumiendo claves consecutivas, o se serializa con `json_encode`/`jsonSerialize`.
    En esos casos añade `->values()`.
    
    ```php
    // ANTES (diff reindexaba)
    $new = $actual->diff($anterior);
    $primero = $new[0];
    
    // DESPUÉS
    $new = $actual->diff($anterior)->values();
    $primero = $new[0];
    ```
    Importante: si el resultado se envía como JSON al front (por ejemplo, a Tabulator), las claves no consecutivas
    convierten la lista en un objeto JSON. Añade `->values()` en esos casos.
    
    Nota: `where`, `filter`, `reject`, `unique`, `diffKeys`, `skip` y `slice` ya conservaban claves.
    Si la app tiene el mismo problema con ellos, `->values()` también lo resuelve.
    
    ### Paso 4. `flatten()`, `flip()`, `merge()`, `collapse()`, `flatMap()` (cambios 3 y 4)
    Búsqueda: `->(flatten|flip|merge|collapse|flatMap)\(`
    
    - `flatten()`/`flip()`: ahora devuelven `CollectionAny` de escalares, no la colección tipada.
      Si se usaba el resultado como la colección original, conviértelo con `->toCollection(MiColeccion::class)`
      o refactoriza para no necesitarlo.
    - `merge($otra)`: ahora devuelve `CollectionAny` con los items originales de ambos lados (sin pasar a array).
      Si esperabas arrays, añade `->toArray()` sobre el resultado.
      Si esperabas una colección tipada, construye `new MiColeccion(...$result->all())`
      (solo vale si todos los items son del tipo correcto).
    - `collapse()`/`flatMap()`: unen únicamente items que sean arrays o colecciones.
      Los items de una colección tipada (entidades, DTO...) se ignoran.
      Típico válido: `$coll->groupBy('x')->collapse()` o `$coll->flatMap(fn($e) => $e->tags())`,
      que ahora devuelven entidades, no arrays.
    
    ```php
    // ANTES
    $all = $a->merge($b);            // mezcla de arrays y objetos
    $arr = $all->toArray();
    
    // DESPUÉS
    $all = $a->merge($b);            // CollectionAny con los items originales
    $arr = $all->toArray();          // si necesitas arrays
    $typed = new TagCollection(...$all->all());   // si necesitas colección tipada
    ```
    
    ### Paso 5. Añadir items a colecciones tipadas (cambio 5)
    Búsqueda: `\]\s*=\s*`, `->prepend\(`, `->put\(` sobre colecciones del Paso 1.
    
    Si el valor no es una instancia del tipo declarado (`#[CollectionOf]` o `ITEM_TYPE`), lanza `TypeError`.
    ```php
    // ANTES (aceptaba cualquier valor)
    $tags[] = ['id' => 1, 'code' => 'php'];
    $tags->prepend(['id' => 1, 'code' => 'php']);
    
    // DESPUÉS
    $tags[] = TagEntity::fromArray(['id' => 1, 'code' => 'php']);
    $tags->prepend(TagEntity::fromArray(['id' => 1, 'code' => 'php']));
    ```
    Además, `$coll[] = $x` ahora añade al final (antes guardaba con la clave `''`).
    `CollectionAny` sigue aceptando cualquier valor.
    
    ### Paso 6. Clases propias que sobrescriben métodos (cambio 6)
    Para cada clase del Paso 1, busca `public function (first|last|filter|reject|where|map|values|take|sort\w*|unique|each|push|put|prepend|toJson|toCollection|pluck\w*|contains|all|keys|isEmpty|isNotEmpty|implode|join|get|max|min)\(`
    y adapta la firma al tipo de retorno del paquete:
    
    | Tipo de retorno            | Métodos                                                                                                                                                                                                                        |
    |----------------------------|--------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
    | `static`                   | `filter`, `reject`, `where`, `whereIn`, `whereNotIn`, `whereNotNull`, `sort`, `sortBy`, `sortByDesc`, `sortDesc`, `unique`, `take`, `values`, `diff`, `diffKeys`, `each`, `push`, `put`, `prepend`, `skip`, `slice`, `reverse` |
    | `CollectionAny`            | `map`, `mapWithKeys`, `flatMap`, `pluck`, `flatten`, `flip`, `merge`, `collapse`, `select`, `groupBy`, `keys`                                                                                                                  |
    | `bool`                     | `contains`, `doesntContain`, `every`, `isEmpty`, `isNotEmpty`                                                                                                                                                                  |
    | `string` / `string\|false` | `implode`, `join` / `toJson`                                                                                                                                                                                                   |
    | `array`                    | `all`                                                                                                                                                                                                                          |
    | `mixed`                    | `first`, `last`, `firstWhere`, `get`, `max`, `min`                                                                                                                                                                             |
    
    ```php
    // ANTES
    public function first(?callable $callback = null, $default = null) { return parent::first(...func_get_args()); }
    public function filter(callable $callback = null) { ... }
    
    // DESPUÉS
    public function first(?callable $callback = null, $default = null): mixed { return parent::first(...func_get_args()); }
    public function filter(?callable $callback = null): static { ... }
    ```
    Si una sobrescritura reconstruía la colección con `fromArray()`, valora si sigue haciendo falta.
    
    ### Paso 7. DTO y `toArray()` vs `toMakeArray()` (cambio 7)
    Solo afecta a colecciones de DTO con campos `#[Computed]` o un override de `toArray()` que añada campos.
    Los métodos por campo (`where`, `whereIn`, `sortBy`, `unique`, `diff`, `groupBy`...) ahora ven esos campos,
    igual que `pluck` y `contains`.
    - Revisa los DTO de la app con `toArray()` sobrescrito o `#[Computed]`.
    - Comprueba que ningún `where`/`sortBy`/`unique` dependiera de que ese campo NO existiera.
    - `toMakeArray()` queda reservado para reconstruir con `fromArray()` (`toCollection()`).
    
    ### Paso 8. Identidad de instancias (cambio 8)
    Los resultados de `filter`, `where`, `sort*`, `unique`, `take`, `values`, `diff`, `groupBy`, etc. contienen los mismos objetos.
    - Busca código que mute items del resultado asumiendo que era una copia (setters, `array_walk`, `each` con modificaciones).
    - Si necesitas aislar, clona explícitamente el item.
    - Efecto positivo: los valores `computed` cacheados se conservan y ya no se revalida cada vez.
    
    ### Paso 9. `contains()` con strings (cambio 9)
    Los strings siempre son nombres de campo, nunca funciones de PHP.
    Busca `->contains\('(count|date|key|max|min|trim|strlen|...)'` y revisa que se pretendiera un campo.
    Si se pasaba el nombre de una función como callable, usa un `Closure`.
    
    ### Paso 10. Objetos `Arrayable` en callbacks (cambio 10)
    En callbacks de `map`/`mapWithKeys` (y en `merge`, `groupBy`, `flatten`, `select`) que devuelvan modelos Eloquent
    o `Collection` de Laravel: ahora se guardan como objeto, no como array.
    Si necesitas arrays, llama a `->toArray()` dentro del callback.
    
    ### Paso 11. Paginación (cambio 11)
    - `values`, `reverse`, `sort`, `sortBy`, `sortByDesc` y `sortDesc` conservan la paginación (`isPaginate()`, `paginationData()`), y solo reordenan la página actual.
    - Los demás métodos que devuelven un subconjunto la pierden, y `paginationData()` devuelve `null`.
    - Si la app llamaba a `paginationData()` tras un `filter`/`where`/`take`, comprueba `isPaginate()` antes o contempla `null`.
    - Se eliminan `setIsPaginate()` y `setPaginationData()`: la paginación solo se establece al crear la colección con `fromArray()`/`resolveFromArray()` a partir de la página de Laravel, y `isPaginate()` es `true` si y solo si hay `paginationData()`.
      Búsqueda: `->(setIsPaginate|setPaginationData)\(`. Elimina esas llamadas; si se construía la colección a mano, créala desde la página paginada.
    
    ---
    
    ## 3. Verificación
    1. Ejecuta los tests y el análisis estático (`vendor/bin/phpunit`, PHPStan/Larastan si existe).
    2. Fallos esperables y su causa:
        - `TypeError: ... must be of type X, array given` → Paso 5 o un callback del Paso 2.
        - `Cannot access offset of type string on <Clase>` / `Cannot use object of type ... as array` → Paso 2.
        - Resultado `null` al acceder a `[0]` tras `diff`/`select` → Paso 3.
        - `Declaration of ... must be compatible with ...` → Paso 6.
    3. Revisa a mano las vistas Blade y los endpoints JSON que consuman colecciones (Tabulator, APIs):
       comprueba que las listas siguen siendo listas (claves consecutivas) y no objetos JSON.
    
    ## 4. Formato de entrega
    - Haz un commit (o bloque de cambios) por paso, con mensaje `migrate(kalion): paso N - <resumen>`.
    - Al terminar, entrega una tabla con: archivo, línea, método afectado, cambio aplicado y si queda algún `TODO(kalion-migration)`.
    - No modifiques `vendor/` ni el paquete.

```

## [v0.61.2-beta.0](https://github.com/kalel1500/kalion/compare/v0.61.1-beta.0...v0.61.2-beta.0) - 2026-10-09

### Added

* Nueva feature `Database` con soporte para transacciones desacopladas de Laravel:
  * Nuevo contrato `TransactionManager` (`Features\Database\Domain\Contracts`) con el método `transaction(callable $operation): mixed`, que ejecuta la operación dentro de una transacción, hace rollback y relanza la excepción si falla, y devuelve el valor retornado por la operación (tipado con generics `@template T`).
  * Nueva implementación `LaravelTransactionManager` (`Features\Database\Infrastructure`) basada en `DB::transaction()`. Solo cubre la conexión por defecto: las escrituras en otras conexiones no se revierten y deben realizarse fuera de la transacción.
  * `TransactionManager` se registra como singleton en `KalionServiceProvider` resuelto a `LaravelTransactionManager`, por lo que puede inyectarse directamente desde el contenedor.

## [v0.61.1-beta.0](https://github.com/kalel1500/kalion/compare/v0.61.0-beta.0...v0.61.1-beta.0) - 2026-10-08

### Added

* Los DTO (`AbstractDataTransferObject`) soportan ahora el atributo `#[Computed]`: los métodos públicos marcados con él se añaden automáticamente al resultado de `toArray()` (y por tanto a `toJson()`, `jsonSerialize()`, `toArrayVo()` y `toObject()`), sin necesidad de sobrescribir `props()`. No se incluyen en `toMakeArray()`, para que los campos calculados no interfieran al reconstruir el DTO. Los contextos del atributo (`contexts`, `addOnFull`, `Computed::AS_ATTRIBUTE`) se ignoran en los DTO, ya que estos no tienen relaciones y los métodos computados se añaden siempre.
* Nuevo objeto interno `ComputedMetadata` (`Core\Domain\Support\Reflection\Dto`) que almacena la información cacheada de cada método con `#[Computed]` (`methodName`, `contexts`, `addOnFull`, `isEnum`, `isVo`, `propsMethod`) en lugar del array asociativo usado hasta ahora.

### Changed

* La lógica de las propiedades computadas se ha trasladado de `AbstractEntity` al trait `ReflectionResolvable`, compartido por entidades y DTO:
  * `resolveComputedMethods()` obtiene por reflexión los métodos públicos con `#[Computed]` y los cachea por clase como objetos `ComputedMetadata`.
  * `computedProps(?callable $filter = null)` devuelve los valores de esos métodos aplicando la misma conversión que `props()`: enums y Value Objects mediante `->value` (convirtiendo `KALION_ENUM_NULL_VALUE` en `null`), y objetos `ArrayConvertible` mediante `toArray()`. El filtro opcional recibe cada `ComputedMetadata` y permite decidir qué métodos se incluyen.
  * `AbstractEntity` mantiene la gestión de contextos (exclusiva de las entidades) y la aplica como filtro sobre `computedProps()` a través de `computedPropsForContext()` y `contextMatch()`.

### Removed

* (warn) Se han eliminado el enum `JsonMethodVo` (`Core\Domain\Objects\ValueObjects\Parameters\JsonMethodVo`) y la propiedad estática `AbstractEntity::$jsonMethod`. No tenían efecto desde que `AbstractJsonVo` expone su valor mediante `->value`, ya que los Value Objects se resolvían antes por esa vía en las propiedades computadas.

### Fixed

* Se ha corregido el cálculo de las propiedades computadas de las entidades según el valor de `isFull` (parámetro de `fromArray()`/`resolveFromArray()` o, si es `null`, la configuración `kalion.entity_calculated_props_mode`):
  * Con `isFull = false` no se añadía ninguna propiedad computada, ni siquiera las definidas con `#[Computed(Computed::AS_ATTRIBUTE)]`, que deben añadirse siempre. Ahora `false` se comporta como el modo simple y añade únicamente las `AS_ATTRIBUTE`. Esto afecta también a las relaciones con el flag `:s`, que se traduce a `false`.
  * Si `kalion.entity_calculated_props_mode` (o el parámetro `isFull`) valía `'f'` o `'s'`, el valor se trataba como el nombre de un contexto en lugar de como modo completo o simple, por lo que configurar `'f'` por defecto no añadía las propiedades computadas. Ahora `'f'` equivale a `true` (completo) y `'s'` (o `null`) a `false` (simple), igual que los flags de las relaciones. En consecuencia, `'f'` y `'s'` quedan reservados y no pueden usarse como nombre de contexto en `#[Computed]`.

## [v0.61.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.60.1-beta.1...v0.61.0-beta.0) - 2026-10-05

### Changed

* (breaking) Se ha unificado la integración con la configuración de autenticación de Laravel:
  * Los guards se definen en Laravel (`config/auth.php`) y los providers en Kalion (`kalion.auth.providers`). Kalion solo registra por defecto el guard `api` (únicamente las claves que falten en la configuración de la app).
  * Cada provider de `kalion.auth.providers` se registra en `auth.providers.{provider}` con el driver `eloquent` y su `model`, sustituyendo cualquier definición de `config/auth.php` (antes en `users` solo se sobrescribía el modelo y en `api_users` prevalecía el valor de `config/auth.php`). El driver no es configurable porque la feature Auth necesita modelos Eloquent.
  * Para añadir un guard nuevo hay que definir el guard en `config/auth.php` y su provider en `kalion.auth.providers.{provider}`.
  * Nueva clave `kalion.auth.enabled` (`KALION_AUTH_ENABLED`, por defecto `true`). Si se desactiva, Kalion no registra el flujo de Fortify ni su rate limiter, y no modifica `auth.guards` ni `auth.providers`, por lo que la autenticación de Laravel funciona de forma normal (útil si solo se usan los componentes u otras partes del paquete).
  * El `EntityGuard` lanza ahora una `RequiredDefinitionException` descriptiva si falta el `model` o la `entity` del provider, o si el guard no devuelve un modelo Eloquent.
  * `Guard::getClassUserModel()` lee ahora el modelo desde `kalion.auth.providers` y solo usa `auth.providers` de Laravel como *fallback* para providers no gestionados por Kalion.
* (breaking) Se ha reorganizado la configuración de autenticación por *provider* de Laravel en la nueva clave `kalion.auth.providers`. Cada guard resuelve su configuración a través de `auth.guards.{guard}.provider`:
  * `kalion.auth.models.web` -> `kalion.auth.providers.users.model` (`KALION_AUTH_MODEL_WEB` -> `KALION_AUTH_PROVIDER_USERS_MODEL`)
  * `kalion.auth.models.api` -> `kalion.auth.providers.api_users.model` (`KALION_AUTH_MODEL_API` -> `KALION_AUTH_PROVIDER_API_USERS_MODEL`)
  * `kalion.auth.entities.web` -> `kalion.auth.providers.users.entity` (`KALION_AUTH_ENTITY_WEB` -> `KALION_AUTH_PROVIDER_USERS_ENTITY`)
  * `kalion.auth.entities.api` -> `kalion.auth.providers.api_users.entity` (`KALION_AUTH_ENTITY_API` -> `KALION_AUTH_PROVIDER_API_USERS_ENTITY`)
  * `kalion.auth.repositories.web` -> `kalion.auth.providers.users.ability_repository` (`KALION_AUTH_REPOSITORY_WEB` -> `KALION_AUTH_PROVIDER_USERS_ABILITY_REPOSITORY`)
  * `kalion.auth.repositories.api` -> `kalion.auth.providers.api_users.ability_repository` (`KALION_AUTH_REPOSITORY_API` -> `KALION_AUTH_PROVIDER_API_USERS_ABILITY_REPOSITORY`)
  * `kalion.auth.fields.web` -> `kalion.auth.providers.users.field` (`KALION_AUTH_FIELD` -> `KALION_AUTH_PROVIDER_USERS_FIELD`)
  * `kalion.auth.fields.api` -> `kalion.auth.providers.api_users.field` (`KALION_AUTH_FIELD_API` -> `KALION_AUTH_PROVIDER_API_USERS_FIELD`)
* (breaking) Renombrar trait `HasRoles` del Modelo a `HasAbilities`.
  * `Thehouseofel\Kalion\Features\Auth\Infrastructure\Models\Concerns\HasRoles` -> `Thehouseofel\Kalion\Features\Auth\Infrastructure\Models\Concerns\HasAbilities`.
  * Se ha renombrado el literal `k::auth.missing_trait_has_roles` a `k::auth.missing_trait_has_abilities`.
  * Se ha renombrado el método `UnauthorizedException::missingTraitHasRoles` a `UnauthorizedException::missingTraitHasAbilities`.

## [v0.60.1-beta.1](https://github.com/kalel1500/kalion/compare/v0.60.1-beta.0...v0.60.1-beta.1) - 2026-10-02

### Added

* Nuevo archivo `ide.json` para que el IDE reconozca y autocomplete los componentes blade.

## [v0.60.1-beta.0](https://github.com/kalel1500/kalion/compare/v0.60.0-beta.0...v0.60.1-beta.0) - 2026-10-02

### Added

* Nueva utilidad pública `Utf8Normalizer`, que convierte recursivamente strings y claves de arrays a `UTF-8`. Detecta automáticamente `Windows-1252` e `ISO-8859-1`, permite indicar explícitamente otra codificación de origen y conserva intactos los valores que ya son `UTF-8` válido y los tipos no string.

## [v0.60.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.59.1-beta.0...v0.60.0-beta.0) - 2026-09-30

### Changed

* (breaking) Los métodos `fromArray()` y `resolveFromArray()` de las colecciones devuelven ahora una colección vacía cuando reciben `null`; los DTO y entidades no colección mantienen su comportamiento nullable.
* (breaking) `TabulatorDataCollection::fromTabulator()` devuelve ahora una colección vacía cuando recibe `null`, en lugar de `null`, y lanza `InvalidValueException` ante JSON mal formado o cuya raíz no sea un array. Cuando falla la decodificación, conserva la `JsonException` original como excepción previa.
* `ExceptionHandler::renderJson()` valida ahora la serialización de la respuesta. Si `$data` contiene valores no serializables, registra el error —incluyendo un dump seguro en modo debug— y devuelve una respuesta JSON estándar con estado 500, sin modificar el payload cuando es válido.

### Removed

* (breaking) Se han eliminado la propiedad y el parámetro `$customResponse` de `ExceptionContextDto`, junto con el método `getResponse()` de `KalionExceptionInterface` y `KalionExceptionBehavior`. Todas las excepciones mantienen ahora la respuesta JSON estándar con las claves `success`, `message` y `data`; las personalizaciones destinadas al diagnóstico deben enviarse mediante `$debugData`.

## [v0.59.1-beta.0](https://github.com/kalel1500/kalion/compare/v0.59.0-beta.0...v0.59.1-beta.0) - 2026-09-29

### Added

* Nuevo método `Serialization::jsonToArrayOrFail()` para realizar conversiones JSON estrictas sin ocultar la `JsonException` original.

### Changed

* Se ha ampliado el sistema de gestión de excepciones con soporte para datos de depuración mediante `$debugData`:
  * Las excepciones base aceptan ahora `$debugData` en el constructor y lo propagan a `KalionExceptionBehavior::initKalionException()` de forma separada a `$data`, que continúa reservado para los datos públicos de la respuesta.
  * La propiedad `$context` de `KalionExceptionBehavior` se ha renombrado a `$exceptionContext` para diferenciar el `ExceptionContextDto` propio del paquete del método `context()` reconocido por Laravel.
  * (breaking) El método `getContext()` de `KalionExceptionInterface` y `KalionExceptionBehavior` se ha renombrado a `getExceptionContext()` para reflejar mejor su finalidad y evitar confusiones con el contexto de logging de Laravel.
  * Se ha añadido el método `context()` a `KalionExceptionInterface` y `KalionExceptionBehavior`, permitiendo que Laravel incorpore los datos bajo la clave `kalion_debug` al contexto de los logs cuando el modo debug está activo.
  * `ExceptionContextDto` incorpora la propiedad `$debugData` y la añade como `debug_data` dentro de `arrayDebugInfo()`, por lo que solo se incluye en las respuestas JSON cuando el modo debug está activo.
  * Nueva clase interna `DebugData`, encargada de convertir objetos, recursos, referencias circulares y valores con UTF-8 inválido en una representación textual segura y limitada mediante Symfony VarDumper.
  * `KalionReflectionException::jsonSerializationFailed()` recibe las propiedades que no se han podido serializar y conserva la `JsonException` original como excepción previa, facilitando el diagnóstico de la causa real.
  * `ExceptionHandler::renderHtmlDebug()` y `Debug::renderLaravelDebugStackTrace()` reciben ahora `$debugData`. Cuando existen datos de depuración, se muestran al final del trace HTML nativo de Laravel mediante la nueva vista `pages.exceptions.debug-data`.
  * Los datos de depuración no se incluyen en las respuestas ni en el contexto adicional de los logs cuando el modo debug está desactivado, evitando exponer información interna en producción.

### Fixed

* Se ha corregido el error de tipo producido en `ReflectionResolvable::props()` cuando `Serialization::jsonToArray()` no podía serializar las propiedades y devolvía `null`; ahora se lanza una `KalionReflectionException` descriptiva que mantiene el contrato de retorno `array`.

## [v0.59.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.58.1-beta.0...v0.59.0-beta.0) - 2026-09-28

### Added

* Nueva clase `Config` y nuevo método para obtenerla añadido a al helper global `kalion`: `kalion()->config()->...`
* Nueva utilidad `ResponseStream` para crear respuestas HTTP transmitidas en tiempo real:
  * Incorpora la facade `ResponseStream`, el helper `response_stream()` y las clases `ResponseStreamFactory` y `ResponseStreamer`.
  * El callback recibe un `ResponseStreamer` extensible mediante macros, cuyo método `echo()` envía contenido de forma fluida y permite encadenar llamadas.
  * Desactiva por defecto el buffering de respuesta de Nginx mediante el header `X-Accel-Buffering: no`, que puede sobrescribirse con headers personalizados.

### Changed

* (breaking) install: Ahora la clase `EloquentUserRepository` ya no extiende de una clase padre.
* (breaking) Se realizan varios cambios en la feature `Auht`:
  * Se ha renombrado el trait `HasRoles` a `HasAbilities`.
  * Se ha renombrado la configuración `kalion.auth.load_roles` a `kalion.auth.abilities_enabled`.
  * Se ha movido el trait `Thehouseofel\Kalion\Core\Domain\Objects\Entities\Concerns\HasGuard` a `Thehouseofel\Kalion\Features\Auth\Domain\Objects\Entities\Concerns\HasGuard`.
  * Se ha renombrado el método `environment()` de la clase Kalion a `env()` para que sea más fácil de usar.
  * Se ha renombrado el método `getClassUserRepository()` de la interfaz `Guard` a `getClassAbilityRepository()`.
* (breaking) Se ha renombrado la tabla `api_user_role` a `api_role_user` para mantener la coherencia con la tabla `role_user`.
* (breaking) Ahora la clase `EnvVo` extiende de `AbstractStringVo` en vez de `AbstractEnumVo` por lo que los valores de la variable de entorno `APP_ENV` ya no están limitados a `local`, `preproduction`, `production` y `testing`.
  * Además, se ha eliminado la configuración `kalion.real_env_in_tests` que ya no hace falta porque ahora no se sobreescribe el valor cuando el valor es `testing`.

### Removed

* (breaking) Se han eliminado los repositorios `EloquentApiUserRepository` y `EloquentUserRepository` ya que solo tenían el método `find` y no se usaban para nada. Además de que establecían una estructura rígida que no siempre se querrá usar en la app.
* (breaking) Se ha eliminado la configuración `kalion.real_env_in_tests` y su variable de entorno `KALION_REAL_ENV_IN_TESTS`.

### Fixed

* Ahora se comprueba la configuración `kalion.auth.abilities_enabled` en los métodos `fillStaticAbilities()` y `userHas()` del trait `HasAbilities`. De esta forma si la configuración está desactivada no se intentan cargar las habilidades.

## [v0.58.1-beta.0](https://github.com/kalel1500/kalion/compare/v0.58.0-beta.0...v0.58.1-beta.0) - 2026-09-17

### Added

* Nuevas clases `TabulatorSortDto` y `TabulatorSortCollection` para guardar los `sorts` de tabulator.

## [v0.58.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.57.0-beta.0...v0.58.0-beta.0) - 2026-09-09

### Migration notes

* Cambiar las variables de entorno `KALION_DEFAULT_PATH` y `KALION_AUTH_REDIRECT_AFTER_LOGIN` por `KALION_AUTH_REDIRECT_USERS`.
* Cambiar las configuraciones `kalion.default_path` y `kalion.auth.redirect_after_login` por `kalion.auth.redirect_users`.
* Modificar parámetros del método `KalionConfig::redirectTo()`:
  * Antes:
  * ```php
    KalionConfig::redirectTo(
        defaultPath: '/home',
        afterLogin: '/home',
    );
    ```
  * Ahora:
  * ```php
    KalionConfig::redirectTo(
        guests: '/welcome',
        users: '/home',
    );
    ```
* Cambiar las llamadas a métodos estáticos o helpers por los nuevos métodos del helper `kalion()`:
  * `LayoutPreferences::get()`                 => `kalion()->userSettings()->get()`
  * `LayoutPreferences::set('...')`            => `kalion()->userSettings()->set('...')`
  * `PackageAssets::css()`                     => `kalion()->renderCss()`
  * `PackageAssets::js()`                      => `kalion()->renderJs()`
  * `LayoutMetrics::getShadowClasses('...')`   => `kalion()->layout()->getShadowClasses('...')`
  * `LayoutMetrics::navbarHeight()`            => `kalion()->layout()->navbarHeight()`
  * `LayoutMetrics::navbarTitleSpacingClass()` => `kalion()->layout()->navbarTitleSpacingClass()`
  * `get_rounded_class('...')`                 => `kalion()->layout()->getRoundedClass('...')`
  * `LayoutAppAssembler::fromProps(...)`       => `kalion()->component()->layoutApp()->fromProps(...)`
  * `NavbarFullAssembler::fromProps(...)`      => `kalion()->component()->navbarFull()->fromProps(...)`
  * `SidebarFullAssembler::fromProps(...)`      => `kalion()->component()->sidebarFull()->fromProps(...)`

### Added

* Nuevos métodos en la clase Kalion a los que se pueden acceder con el helper `kalion()`:
    * `renderCss()`
    * `renderJs()`
    * `layout()`
    * `component()`

### Changed

* (breaking) Se ha mejorado el valor por defecto del nombre de la cookie `user_settings` para evitar conflictos con otras apps de Laravel que usen el paquete.
  * Antes tenía el valor `kalion-user-settings` y para cambiarlo había que definir o la config `kalion.cookies.user_settings.name` o la variable de entorno `KALION_COOKIE_USER_SETTINGS_NAME`.
  * Ahora se forma combinando el nombre de la app para evitar conflictos con otra app que tenga el mismo paquete instalado: `Str::slug((string) env('APP_NAME', 'laravel')).'-user-settings'`.
  * Se elimina la key `kalion.cookies.user_settings.name` de `KalionConfigManager::$defaults`, ya que no puede ser dinámico.

* Actualizar `kalel1500/laravel-tailwind-merge` a la version 1.

* (breaking) Archivos del comando de instalación actualizados.

* (breaking) Varios cambios en las clases de soporte:
  * `PackageAssets` marcada como `@internal`. Ahora se usa el helper `kalion()` para acceder a los métodos.
  * `LayoutMetrics` marcada como `@internal`. Ahora se usa el helper `kalion()` para acceder a los métodos.
  * Se ha quitado el `static` de los métodos `fromProps` de los Assembles de los componentes para que se puedan acceder a traves de helper con los nuevos métodos `kalion()->component()->sidebarFull()->fromProps()`

* (breaking) Se ha rehecho por completo el sistema de la cookie de las preferencias del usuario:
  * Se ha eliminado la configuración `kalion.web_middlewares.add_preferences_cookies.active` y su variable de entorno `KALION_PROVIDER_WEB_MIDDLEWARE_ADD_PREFERENCES_COOKIES_ACTIVE`.
  * Se ha eliminado el array configuración `kalion.cookie.*` y sus variables de entorno `KALION_COOKIE_*`.
  * Ahora se pueden configurar varias cookies en el array `kalion.cookies.*`.
  * Además, en el array de configuración ahora se pueden configurar los grupos de rutas a los que añadir la cookie y la clase (`store`) que se usara para guardar y recuperar la cookie.
  * Se ha creado el nuevo atributo `SkipCookieEncryption` para poder usar en los nuevos `stores` e indicar que no se debe encriptar la cookie: `#[SkipCookieEncryption]`.
  * Se ha centralizado toda la lógica para leer la configuración en la nueva clase `ConfigParser`.
  * Se ha eliminado la fachada `LayoutPreferences` y ahora se debe usar el nuevo helper `kalion()->userSettings()` para acceder a las preferencias del usuario.

* (breaking) Se ha rehecho el sistema de redirecciones:
  * Se han substituido las funcionalidades `redirectDefault` y `redirectAfterLogin` por `redirectUsers` y `redirectGuest`, ya que queda más claro y es más coherente con Laravel.
  * Se ha eliminado la config `default_path` y su variable de entorno `KALION_DEFAULT_PATH`
  * Se ha eliminado el método `kalion()->defaultUrl()` y se ha movido la lógica a la ruta `/`
  * Ahora el logout usa `kalion()->redirectGuestsTo($request) ?? app_url()` en vez de redirigir a `app_url()`

* (breaking) Se elimina la config `kalion.auth.guard` y su variable de entorno `KALION_AUTH_GUARD`. Ahora se define la clase directamente en el Provider.

### Removed

* Helper `get_rounded_class()` eliminado.

### Fixed

* Ahora el `ExceptionHandler` deja que Laravel maneje los `render` de excepciones `HttpException` y `ModelNotFoundException` en PRO y JSON para que devuelva lo que corresponda. El paquete solo las sobreescribe para mostrar el `trace` cuando es `debug` y deja la blade custom solo para las excepciones de kalion.
* Se han corregido varios errores del comando `kalion:install`:
  * Imports actualizados.
  * Reemplazado el helper `normalize_path` por `Path::normalize`.
  * Se ha corregido el flujo cuando se llama al `down`, ya que el `callDown` modificaba el `from` y después no era correcto en el `up`. Ahora es `readonly` y se llama directamente al down pasandole el `$from`

## [v0.57.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.56.2-beta.0...v0.57.0-beta.0) - 2026-07-29

### Changed

* <u>**¡¡¡(breaking)!!!**</u> Se han movido varios helpers globales a la nueva clase Kalion (se pueden acceder con el nuevo helper `kalion()`):
  * `get_environment` => `kalion()->environment();`
  * `env_isTesting` => `kalion()->isTesting();`
  * `env_isLocal` => `kalion()->isLocal();`
  * `env_isPre` => `kalion()->isPre();`
  * `env_isProd` => `kalion()->isProd();`
  * `redirect_default_to` => `kalion()->redirectDefaultTo();`
  * `redirect_after_login_to` => `kalion()->redirectAfterLoginTo();`
  * `default_url` => `kalion()->defaultUrl();`

* <u>**¡¡¡(breaking)!!!**</u> Se han renombrado algunos metodos de las clases principales:
  * `AbstractValueObject`
    * `toCamelCase()` => `toSlugCamel()`
  * `AbstractCollectionBase`
      * `toClearedArray()` => `toPlainArray()`
      * `toClearedObject()` => `toPlainObject()`

* Se ha eliminado el modificador `abstract` de las clases de excepciones base para permitir su instanciación directa:
  * `KalionException`
  * `KalionHttpException`
  * `KalionLogicException`
  * `KalionRuntimeException`

* <u>**¡¡¡(breaking)!!!**</u> Se han renombrado algunos helpers:
  * `abort_d` => `kabort`.
  * `abort_d_if` => `kabort_if`.
  * `debug_is_active` => `debug_enabled`.

* <u>**¡¡¡(breaking)!!!**</u> Se han movido helpers a macros de clases de Laravel:
  * `current_route_matches` => movido a macro de la fachada `\Illuminate\Support\Facades\Route::currentMatches`. Ahora acepta array pero no null.
  * `current_route_name_is` => se puede usar el mismo `Route::currentMatches` ya que son equivalentes si no reciben parámetros.

* <u>**¡¡¡(breaking)!!!**</u> Se han movido varios helpers globales a las clases de soporte de Kalion (`\Thehouseofel\Kalion\Core\Domain\Support\...`):
  * `str_camel` => movido a `Str::slugCamel`.
  * `validate_email` => movido a `Str::isValidEmail`. Ahora usa el validador de Laravel y recibe `$dns` como segundo parámetro para asegúrarse de que el dominio de la dirección de correo electrónico tenga un registro MX válido.
  * `str_contains_html` => movido a `Str::containsHtml`. Se mejora la logica usando `preg_match` para evitar falsos positivos.
  * `array_diff_assoc_deep` => movido a `Arr::diffAssocDeep`.
  * `array_rename_keys` => movido a `Arr::replaceInKeys`.
  * `filter_valid_emails` => movido a `Str::validEmails`. Se añaden los parametros `$strict` y `$dns` para usar el `Str::isValidEmail`.
  * `array_has_only_arrays` => movido a `Str::containsOnlyArrays`.
  * `weighted_random_numbers` => movido a `Random::weighted`. Se mejora mucho internamente, ya que podia dar problemas de rendimiento con grandes numeros.
  * `random_bool_by_rate` => movido a `Random::chance`. Se mejora internamente añadiendo validaciones y permitiendo decimales.
  * `normalize_path` => movido a `Path::normalize`.
  * `legacy_json_to_array` => movido a `Serialization::jsonToArray`. Ahora solo devuelve `array` si la conversión ha ido bien o `null` si ha ido mal.
  * `legacy_json_to_object` => movido a `Serialization::jsonToObject`. Ahora solo devuelve `object` si la conversión ha ido bien o `null` si ha ido mal.
  * `so_is_windows` => movido a `Os::isWindows`. Se mejora usando la constante nativa `PHP_OS_FAMILY`
  * `is_class_id` => movido a `\Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Abstracts\AbstractId::isIdClass`. No se mueve a una clase helper porque es de uso interno. Se mejora usando `Str::afterLast` en vez de `substr` (que no devolvia bien la clase si no había barra).
  * `get_html_laravel_debug_stack_trace` => movido a `Debug::renderLaravelDebugStackTrace`.
  * `get_class_from_file` => movido a `PhpClass::fromFile`. Ahora se usa `PhpToken` en vez de regex, ya que puede dar falsos positivos.

* <u>**¡¡¡(breaking)!!!**</u> Se han eliminado helpers que se pueden reemplazar por los de Laravel (`\Illuminate\Support\Arr` o `\Illuminate\Support\Str`):
  * `str_truncate` => eliminado. Usar el `Str::limit` de Laravel.
  * `explode_by_uppercase` => eliminado. Usar el `Str::ucsplit` de Laravel.
  * `array_keep` => eliminado. Usar el `Arr::only` de Laravel.
  * `array_delete` => eliminado. Usar el `Arr::except` de Laravel.
  * `array_unshift_assoc` => eliminado. Usar el `Arr::prepend` de Laravel.
  * `arr_is_assoc` => eliminado. Usar el `Arr::isAssoc` de Laravel.
  * `str_snake` => eliminado. Usar el `Str::snake` de Laravel.
  * `log_if_fail` => eliminado. Usar el `rescue()` de Laravel ya que es mucho mejor
  
* component: Se ha añadido clase `whitespace-pre-line` a los alerts del componente `modal` (por si el texto tiene saltos de línea).

### Removed

* Se han eliminado varios helpers:
  * `pipe_str_to_array` (no se usa y es muy específico).
  * `dropdown_is_open` (es interno y se ha movido a la llamada).
  * `url_contains_ajax` (es interno y se ha movido a la llamada).
  * `url_contains_fetch` (es interno y se ha movido a la llamada).
  * `is_valid_bool` (es interno y se ha movido a la llamada).
  * `log_error` (es muy específico).
  * `log_error_on` (es muy específico).
  * `log_error_on_queues` (es muy específico).
  * `log_error_on_loads` (es muy específico).
  * `concat_fields_with` (Era interno y ya no se usa. No es tan genérico como para mantenerlo).
  * `legacy_deep_clone` (No se usa internamente y es recomendable que no se use esta práctica anticuada).
  * `is_generic_object` (se mueve a la llamada porque solo se usa una vez).

### Fixed

* support: Ahora el helper `vite_asset` recibe el parámetro `$silent=false`. Si es `false` y falla se lanza la excepción (en vez de devolver el mensaje que se pintaba como enlace). Si es `true` y falla devuelve `null`.

## [v0.56.2-beta.0](https://github.com/kalel1500/kalion/compare/v0.56.1-beta.0...v0.56.2-beta.0) - 2026-07-27

### Added

* Nueva clase de soporte `Arr` con el método estático `transformIfPresent`.
* Nueva clase de soporte `Str` con el método estático `htmlToText`.

## [v0.56.1-beta.0](https://github.com/kalel1500/kalion/compare/v0.56.0-beta.2...v0.56.1-beta.0) - 2026-07-15

### Added

* Nuevo método `updateRelations` en la clase AbstractEntity
* Nueva la funcionalidad para gestionar eventos en las entidades:
  * Nuevos métodos en la clase AbstractEntity para gestionar los eventos:
    * `record()`
    * `pullDomainEvents()`
    * `diffSnapshots()`
  * Nueva clase `SnapshotDiff` que permite comparar dos arrays de valores para saber si hay cambios.

### Changed

* Se ha modificado la visibilidad del método `updateProps` del triat `ReflectionResolvable` a `public`.

### Fixed

* components: permitir html en el navbarTitle del componente `navbar.full`

## [v0.56.0-beta.2](https://github.com/kalel1500/kalion/compare/v0.56.0-beta.1...v0.56.0-beta.2) - 2026-07-15

### Fixed

* Ahora el método `carbon()` de las fechas (`AbstractDateVo`) devuelve `null` si el valor es `null`.

## [v0.56.0-beta.1](https://github.com/kalel1500/kalion/compare/v0.56.0-beta.0...v0.56.0-beta.1) - 2026-07-15

### Fixed

* Se saca el seteo de la configuracion de los iconos del `booted` ya que no se aplicaba correctamente.

## [v0.56.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.55.2-beta.1...v0.56.0-beta.0) - 2026-07-15

### Added

* Nueva funcionalidad para forzar todos los drivers que usan la base de datos a array según las rutas y agentes configurations.
    * Nuevas keys de configuración `kalion.provider.stateless_requests.paths` y `kalion.provider.stateless_requests.user_agents`
    * Nuevas variables de entorno `KALION_PROVIDER_STATELESS_REQUESTS_PATHS` y `KALION_PROVIDER_STATELESS_REQUESTS_USER_AGENTS`
    * En el booted del service provider se comprueba si la ruta o el `User-Agent` actual coinciden con alguna de las rutas configuradas. Si es así, se fuerza a que todos los drivers que usan la base de datos (session, cache, queue) usen el driver `array` para esa petición.
* Se ha añadirdo una nueva key de configuración `kalion.layout.navbar_title_spacing` (`KALION_LAYOUT_NAVBAR_TITLE_SPACING`) que permite configurar un espacio para dejar entre el título de la app y el título de la página en el navbar.

### Changed

* (breaking) Toda la lógica de la clase estática `KalionConfig` se ha migrado a la clase normal `KalionConfigManager` y se ha creado la fachada `KalionConfig`.
  * Basta con cambiar el namespace `Thehouseofel\Kalion\Core\Infrastructure\Utilities\Config\KalionConfig` a `Thehouseofel\Kalion\Core\Infrastructure\Support\Facades\KalionConfig`
* (breaking) Las keys de configuración que se usan en el service provider se han movido dentro de la hey `provider`.
  * `kalion.run_migrations` => `kalion.provider.run_migrations`
  * `kalion.register_routes` => `kalion.provider.register_routes`
  * `kalion.web_middlewares.add_preferences_cookies.active` => `kalion.provider.web_middlewares.add_preferences_cookies.active`
  * También han cambiado las variables de entorno:
    * `KALION_RUN_MIGRATIONS` => `KALION_PROVIDER_RUN_MIGRATIONS`
    * `KALION_REGISTER_ROUTES` => `KALION_PROVIDER_REGISTER_ROUTES`
    * `KALION_WEB_MIDDLEWARE_ADD_PREFERENCES_COOKIES_ACTIVE` => `KALION_PROVIDER_WEB_MIDDLEWARE_ADD_PREFERENCES_COOKIES_ACTIVE`

### Removed

* **(breaking)** Se ha eliminado el Middleware `ForceArraySessionInCloud`.
  * Keys eliminadas `kalion.web_middlewares.force_array_session_in_cloud.active` y `kalion.provider.web_middlewares.force_array_session_in_cloud.cloud_user_agent_value`
  * Variables de entorno eliminadas `KALION_PROVIDER_WEB_MIDDLEWARE_FORCE_ARRAY_SESSION_IN_CLOUD_ACTIVE` y `KALION_PROVIDER_WEB_MIDDLEWARE_FORCE_ARRAY_SESSION_IN_CLOUD_CLOUD_USER_AGENT_VALUE`
  * Ahora se usa la nueva funcionalidad de `stateless_requests` para forzar los drivers a array según las rutas y agentes configurados.

## [v0.55.2-beta.1](https://github.com/kalel1500/kalion/compare/v0.55.1-beta.0...v0.55.2-beta.1) - 2026-07-09

### Added

* Se ha añadido el nuevo método `KalionConfig::afterApply()` para poder configurar callbacks desde otros paquetes que se deben ejecutar después de aplicar la config.
* Se ha añadido el parámetro `$key` al método `computed()` de la clase `AbstractEntity` para poder cachear props que reciben parámetros.

## [v0.55.1-beta.0](https://github.com/kalel1500/kalion/compare/v0.55.0-beta.1...v0.55.1-beta.0) - 2026-06-30

### Changed

* `ConsoleOutput`: Nuevo método `ConsoleOutput::getOutput()` para obtener el output actual
* (refactor) `Reflexion`: Se ha refactorizado toda la reflexion de las entidades y dtos:
  * (warn) Unificadas excepciones `unexpectedTypeInEntityConstructor` y `unexpectedTypeInDtoConstructor` en `unexpectedTypeInConstructor`. El texto ha cambiado para que sea más genérico y se pueda usar en entidades y dtos.
  * (warn) Excepción `disabledReflectionInDto` renombrada a `disabledReflection`. El texto ha cambiado para que sea más genérico y se pueda usar en entidades y dtos.
  * Se ha extraido la reflexion a un trait `ReflectionResolvable` para evitar duplicar el código en las clases `AbstractEntity` y `AbstractDataTransferObject`.
    * Ahora en cada clase se configura la reflexion con el método `reflectionConfig`.
    * Ahora se usan DTOs para gestionar todos los datos internos en vez de arrays.
    * Nuevo método protected `updateProps` para añadir el `update` más adelante.
    * Se extrae el código común entre el `make` y el `updateProps`
* Se han añadido los métodos `max`, `min` y `prepend` en las colecciones (`AbstractCollectionBase`).

### Fixed

* Se ha corregido la reflexion de la Entidad:
  * Al consultar la `cache` usaba `$className` en vez de `$cacheKey` por lo que el `resolve` no se cacheaba nunca.

## [v0.55.0-beta.1](https://github.com/kalel1500/kalion/compare/v0.54.0-beta.0...v0.55.0-beta.1) - 2026-06-30

### Changed

* **(breaking)** Se han reorganizado varias clases y carpetas:
  1. Todos los namespaces `Thehouseofel\Kalion\Core\Infrastructure\Support\*` ahora pasan a `Thehouseofel\Kalion\Core\Infrastructure\Utilities\*`. 
  2. Todos los namespaces `Thehouseofel\Kalion\Core\Infrastructure\Laravel\*` ahora pasan a `Thehouseofel\Kalion\Core\Infrastructure\Support\*`.
  3. Se ha movido la fachada `Thehouseofel\Kalion\Core\Infrastructure\Utilities\Cooldown\Cooldown` a `Thehouseofel\Kalion\Core\Infrastructure\Support\Facades\Cooldown`
  4. Se ha movido la fachada `Thehouseofel\Kalion\Features\Auth\Infrastructure\Facades\Auth` a `Thehouseofel\Kalion\Features\Support\Facades\Auth`

### Removed

* **(breaking)** Se elimina la fachada `LayoutData` ya que es de uso interno y no se debe usar desde la aplicación. En su luagr ahora se usa el helper `app()` para resolver la interfaz.

### Fixed

* Se corrige un error introducido en la version `v0.54.0-beta.0` en la reflexion de la Entidad no hacia bien el `resolveFromArray()` si antes se habia hecho un `fromArray()`.
  * Como ahora el parámetro `$resolve` se pasa al `resolveConstructorParams` se debe tener en cuenta al guardar la cache.
* Se corrige un error en `KalionReflectionException::resolveFailedToHydrate()` que no devolvia la exceocion correcta.
  * Se usaba `is_subclass_of` y cuando fallaba en la clase padre devilvia `false`. Ahora usa `is_a` en su lugar.

## [v0.54.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.53.3-beta.0...v0.54.0-beta.0) - 2026-06-29

> [!WARNING]  
> ⚠️ ATENCIÓN: Esta versión introduce un error crítico en la reflexión de la Entidad: no ejecuta correctamente el método `resolveFromArray()` si previamente se ha invocado `fromArray()`. Corrección disponible en la versión v0.55.0-beta.1.

### Changed

* Se ha mejorado el PhpDoc del `TabulatorFilter`.
* Se ha creado el nuevo método `parse()` en la clase `AbstractValueObject` y se ha definido en cada clase base con su cast correspondiente.
  * Ahora todos los `VOs` tienen el método `parse()`.
  * Ahora en la reflexion (entidades y dtos) se usa el método `parse` si el tipo es un VO y el parámetro `$resolve` es `true`.
  * **(breaking)** Se ha eliminado la propiedad estatica `$inputFormats` de la clase `AbstractDateVo`.
  * **(breaking)** Ahora el método `from` del `AbstractDateVo` ya no resuelve valores `carbon` ni con formatos definidos en `$inputFormats`.
    * De esta forma el from siempre es puro y falla si la fecha es incorrecta. Ahora se debe usar el método `parse` cunado la fecha no coincide con los formatos del VO.
  * **(breaking)** Ahora el método `parse` del `AbstractDateVo` devuelve `null` si lo recibe. Antes se llamaba directamente al `CarbonImmutable::parse()` que devolvía la fecha actual.
* Mejorar la gestion de errores de la reflexion (método `make`).
  * Ahora solo salta el error `Failed to hydrate $class using fromArray()` cuando realmente falla el `from` de un VO y no con cualquer error de PHP.
  * **(breaking)** Se ha renombrado el método `failedToHydrateUsingFromArray` de la clase `KalionReflectionException` a `failedToHydrateValueObject`
  * Nuevo método `resolveFailedToHydrate` en la clase `KalionReflectionException`
  * Añadir `tryCacth` al `new static` y lanzar la excepción `KalionReflectionException::failedToHydrateClass()` si falla la creacion de la entidad.
* (warn) Se han deprecado las clases del `EnumVo` ya que a partir de PHP 8.2 se deben utilizar los enums nativos:
  * `AbstractBaseEnumVo (deprecated)`
  * `AbstractEnumNullVo (deprecated)`
  * `AbstractEnumVo (deprecated)`
* **(breaking)** Componente `form.input` modificado:
  * Ahora se define id único si no lo recibe. Antes se usaba el name.
  * Nuevo tamaño `2xs` con los valores del `xs`. Ahora el `xs` mantiene el texto a `text-sm`.
  * Se elimina el `p-3.5` que del `textarea`.
  * Nueva prop `sunken` en el componente `form.input` para que el fondo sea más oscuro en modo `dark` y no que las sombras sean internas en modo `ligth`.
* **(breaking)** AbstractDateVo: Se han renombrado los formaters:
  * |                                       |        |                           |
    |---------------------------------------|--------|---------------------------|
    | `formatToSpainDatetime`               | &rarr; | `toDatetimeDMYSlash`      |
    | `formatToSpainDatetimeWithoutSeconds` | &rarr; | `toDatetimeDMYSlashShort` |
    | `formatDatetime`                      | &rarr; | `toDatetimeYMD`           |
    | `formatDatetimeWithoutSeconds`        | &rarr; | `toDatetimeYMDShort`      |
* **(breaking)** DateFormat: Se han renombrado la mayoria de casos:
  * |                                          |        |                            |
    |------------------------------------------|--------|----------------------------|
    | `date_startYear`                         | &rarr; | `date_YMD`                 |
    | `date_startDay`                          | &rarr; | `date_DMY`                 |
    | `date_startYear_slash`                   | &rarr; | `date_YMD_slash`           |
    | `date_startDay_slash`                    | &rarr; | `date_DMY_slash`           |
    | `date_startMonthWithoutDay_slash`        | &rarr; | `date_MY_slash`            |
    | `datetime_startYear`                     | &rarr; | `datetime_YMD`             |
    | `datetime_startYear_withoutSeconds`      | &rarr; | `datetime_YMD_short`       |
    | `datetime_startDay_slash`                | &rarr; | `datetime_DMY_slash`       |
    | `datetime_startDay_slash_withoutSeconds` | &rarr; | `datetime_DMY_slash_short` |
    | `datetime_timestamp`                     | &rarr; | `datetime_micro`           |
    | `datetime_eloquent_timestamps`           | &rarr; | `datetime_eloquent`        |
    | `html_datetime_local`                    | &rarr; | `html_datetime`            |
    | `html_datetime_local_withoutSeconds`     | &rarr; | `html_datetime_short`      |
* Nuevas mejoras en la funcionalidad `Cooldown`: 
    * Nuevo método `withStore` para poder configurarla y pasarle una custom
    * **(breaking)** Eliminar el parámetro `key` de los métodos del `CooldownStore` y moverlo al constructor. Ahora el `CooldownManager` recibe la interfaz `CooldownStoreFactory` que genera el `CooldownStore` con su `key`.
    * Ahora el callback del `run` recibe una instancia de `CooldownContext` como segundo parámetro y le permite al usuario saltarse la actualización de la hora sin tener que lanzar una excepción usando el método `skipUpdateLastExecutedAt()`.
* **(breaking)** Ahora todas las fechas de la clase `DateVo` son strings.
  * Los valores de los arrays estáticos `$formats` e `$inputFormats` ahora son strings en vez de objetos `DateFormat`.
  * Lo mismo con los valores del parámerto `$formats` de los métodos `from`, `fromCarbon` y `parse`.
  * Esto permite que se puedan usar strings en vez de solo instancias del enum `DateFormat` lo que permite usar formatos que no se hayan contemplado en el paquete.

### Removed

* **(breaking)** Se ha eliminado el método `value` de la clase `AbstractValueObject`. Ahora en su lugar se debe usar la propiedad pública `value`.
* **(breaking)** Se han eliminado los siguientes Value Objects:
  * `StatusPluckFieldVo`
  * `StatusPluckKeyVo`

### Fixed

* Ahora también se hace `unset` del campo `deleted_at` en el `toArrayDb` de la clase `AbstractEntity` ya que si se define a `null` se sobreescribirá el valor y el modelo dejara de estar eliminado.
* Se corrige un error introducido en la version `v0.53.3-beta.0` que calculaba mal el valor de la propiedad `$valueCarbon` en la clase `AbstractDateVo`.
  * En el constructor se usaba `$this->valueCarbon = Carbon::parse($this->value);` antes de llamar al constructor padre por lo que `$this->value` no tenía valor y siempre se guardaba la hora actual.

## [v0.53.3-beta.0](https://github.com/kalel1500/kalion/compare/v0.53.2-beta.0...v0.53.3-beta.0) - 2026-06-25

> [!WARNING]  
> ⚠️ ATENCIÓN: Esta versión introduce un error en el cálculo del método `->carbon()` de los `AbstractDateVo` y siempre devuelve la hora actual. Corrección disponible en la versión v0.54.0-beta.0.

### Added

* Nueva funcionalidad `Cooldown`.
* `AbstractDateVo`: Nuevo método `fromCarbon`. Además, ahora los métodos `from` y `parse` también acepten carbon.
* Nuevo componente `form.dropzone`.
* `AbstractCollectionBase`: Se ha añadido el método `reject` en las colecciones.

### Changed

* (warn) `AbstractDateVo`: ahora resuelve los formatos de fecha por instancia y ya no modifica el estado estático compartido en el constructor. Esto reduce los efectos secundarios entre instancias; los usuarios que dependen de la modificación global en tiempo de ejecución de `static::$formats` deben actualizar su código.

### Fixed

* `AbstractDateVo`: ahora el método `parse` devuelve `new static` en vez de llamar al `from` para evitar un posible bucle infinito.
* Se ha corregido el método `AbstractDateVo::parse()` para buscar el formato en el parametro `$formats` en vez de usar la propiedad estatica `$formats`.
* Se ha corregido la reflexion en las clases `AbstractEntity` y `AbstractDataTransferObject` ya que el método `resolveFromArray` solo hacia el `cast` cuando el tipo era una clase.

## [v0.53.2-beta.0](https://github.com/kalel1500/kalion/compare/v0.53.1-beta.0...v0.53.2-beta.0) - 2026-06-15

### Added

* Nuevo helper `enum_values` que devuelve los valores de un enum.

## [v0.53.1-beta.0](https://github.com/kalel1500/kalion/compare/v0.53.0-beta.0...v0.53.1-beta.0) - 2026-06-10

### Added

* Nuevo componente `button-subtle` con estilos más suaves para acciones secundarias.:
  * Nuevos componentes que llaman al anterior añadiendo iconos y estilos específicos:
    * `btn.add`
    * `btn.cancel`
    * `btn.delete`
    * `btn.edit`
    * `btn.save`
    * `btn.reload`
* Nueva dependencia `owenvoke/blade-fontawesome` para poder usar iconos de FontAwesome.

### Fixed

* No añadir siempre las propiedades computadas que tienen relaciones.
  * Si un modelo de la app tenía una relación con estas entidades no se podía convertir a toArray sin añadir siempre la relación

## [v0.53.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.52.3-beta.0...v0.53.0-beta.0) - 2026-06-08

### Added

* Se ha añadido la funcionalidad para restaurar la `password` de un usuario a través del correo electrónico.
  * Nueva blade `pages.auth.reset-password` para el formulario de restablecimiento de contraseña (con token, email, password y confirmación).
  * Nuevas traducciones `k::auth.reset_password.*` (en/es) para la nueva blade.
  * La blade `pages.auth.password-reset` se ha renombrado a `pages.auth.forgot-password` y se ha terminado el flujo que estaba a medias.

### Changed

* (breaking) Refactorización completa del flujo de autenticación (`src/Features/AuthFlow`) para usar **Laravel Fortify** en lugar de la implementación propia:
  * Eliminados los controllers (`LoginController`, `RegisterController`, `PasswordResetController`).
  * Eliminada la fachada `AuthFlow` y su servicio `AuthenticationFlowService`.
  * Eliminados los servicios `LoginService`, `RegisterService`, `PasswordResetService` y sus contratos.
  * Eliminado el archivo `routes/auth.php` — ahora las rutas las define Fortify automáticamente.
  * Nuevo `FortifyServiceProvider` que configura las vistas, la autenticación custom (con soporte para fake login) y la creación de usuarios.
  * Nuevas clases `Actions\AuthenticateUser`, `Actions\CreateNewUser` y `Actions\ResetUserPassword` que encapsulan la lógica usando `kauth()`.
  * Nuevas clases `Responses\KalionLoginResponse`, `KalionLogoutResponse` y `KalionRegisterResponse` que mantienen la redirección con `redirect_after_login_to()`.
  * Nuevo trait `PasswordValidationRules` para centralizar las reglas de validación de contraseñas.
  * Configurado `RateLimiter` para `login`, `two-factor` y `passkeys` (requerido por Fortify).
* (breaking) Renombradas configuraciones de autenticación:
  * `kalion.auth.disable_register` → `kalion.auth.show_register_link` (lógica invertida, ahora `true` = mostrar).
  * `kalion.auth.disable_password_reset` → `kalion.auth.show_password_reset_link` (lógica invertida, ahora `true` = mostrar).
  * `kalion.auth.services.authentication` → `kalion.auth.guard`.
  * `kalion.auth.services.login` / `register` / `password_reset` → `kalion.auth.actions.authenticate_user`, `kalion.auth.actions.create_new_user` y `kalion.auth.actions.reset_user_password`.
  * `kalion.auth.blades.password_reset` → `kalion.auth.blades.forgot_password`
  * \+ nueva `kalion.auth.blades.reset_password`.
* La blade `login.blade.php` ahora usa `route('password.request')` en lugar de `route('password.reset')` (nombre de ruta de Fortify).

### Removed

* Eliminadas las variables de entorno:
  * `KALION_AUTH_DISABLE_REGISTER`
  * `KALION_AUTH_DISABLE_PASSWORD_RESET`
  * `KALION_AUTH_BLADE_PASSWORD_RESET` (reemplazada por `KALION_AUTH_BLADE_FORGOT_PASSWORD` y `KALION_AUTH_BLADE_RESET_PASSWORD`)
  * `KALION_AUTH_SERVICE_LOGIN`
  * `KALION_AUTH_SERVICE_REGISTER`
  * `KALION_AUTH_SERVICE_PASSWORD_RESET`
  * `KALION_AUTH_SERVICE_AUTHENTICATION`

### Fixed

* auth: Recuperar la funcionalidad `all_permissions` que se perdió en el refactor de la version `v0.50.0-beta.1`

### Migration notes

* **Configuración**: Reemplazar en `config/kalion.php` (si está publicado):
  * `'disable_register' => ...` → `'show_register_link' => (bool) env('KALION_AUTH_SHOW_REGISTER_LINK', true),`
  * `'disable_password_reset' => ...` → `'show_password_reset_link' => (bool) env('KALION_AUTH_SHOW_PASSWORD_RESET_LINK', true),`
  * `'services' => [...]` → `'guard' => env('KALION_AUTH_GUARD', ...),` + `'actions' => ['authenticate_user' => ..., 'create_new_user' => ..., 'reset_user_password' => ...],`
  * `'blades' => ['password_reset' => ...]` → `'blades' => ['forgot_password' => env('KALION_AUTH_BLADE_FORGOT_PASSWORD', ...), 'reset_password' => env('KALION_AUTH_BLADE_RESET_PASSWORD', ...)]`
* **Variables de entorno**: Si usabas `KALION_AUTH_DISABLE_REGISTER=true` en tu `.env`, cámbialo por `KALION_AUTH_SHOW_REGISTER_LINK=false`. Si usabas `KALION_AUTH_BLADE_PASSWORD_RESET`, cámbialo por `KALION_AUTH_BLADE_FORGOT_PASSWORD`.
* **Traducciones**: La key `k::auth.password_reset.*` se ha renombrado a `k::auth.forgot_password.*`. Nueva key `k::auth.reset_password.*`.
* **Rutas**: La ruta `password.reset` ya no existe. Si la referenciabas, usa `password.request` (forgot password) o `password.reset` de Fortify (formulario de nueva contraseña con token).
* **Extensibilidad**: Si habías sobreescrito los servicios `login`, `register` o `password_reset` en la config, ahora debes crear clases que implementen la interfaz esperada por Fortify y registrarlas en `kalion.auth.actions.*`.

## [v0.52.3-beta.0](https://github.com/kalel1500/kalion/compare/v0.52.2-beta.0...v0.52.3-beta.0) - 2026-06-05

### Changed

* (warn) Tamaños del componente modal mejorados:
  * `sm   => max-w-md,   /* 28rem (448px)                 equal                               */`
  * `md   => max-w-1/3,  /* (634.984px)                   prev: max-w-2xl -> 42rem (672px)    */`
  * `lg   => max-w-1/2,  /* (952.5px)                     prev: max-w-4xl -> 56rem (896px)    */`
  * `xl   => max-w-3/4,  /* (1428.75px)                   prev: max-w-7xl -> 80rem (1280px)   */`
  * `2xl  => max-w-9/10, /* (1714.5px)                    new                                 */`
  * `full => max-w-full, /* 100%                          new                                 */`

## [v0.52.2-beta.0](https://github.com/kalel1500/kalion/compare/v0.52.1-beta.1...v0.52.2-beta.0) - 2026-06-05

### Added

* Nuevo método `isOpenDropdown` en la clase `SidebarItemDto` para calcular si el item debe estar abierto según los subItems.
* Nuevo atributo `open` en el componente `item.blade.php` para que el `dropdown_is_open` (que usa regex) sea solo un fallback.
* Nuevo helper `current_route_matches` para comprobar si una ruta coincide con la actual pero teniendo en cuenta los parámetros.

### Changed

* (refactor) Componentes sidebar: Calcular si el dropdown debe estar abierto en base a los subitems (usando los nuevos métodos) en vez de usar el `dropdown_is_open` que aplica regex al html y es menos fiable aunque en este caso funcionaba igual.

### Fixed

* (fix) Arreglar helper `dropdown_is_open` ya que no se tenía en cuanta si la url tenia parámetros o query params.
* (fix) Componente `sidebar.item-auto`: Tener en cuenta los parámetros de la url para calcular el `active` del item. Ahora se usa el nuevo helper `current_route_matches` ya que con el `Route::currentRouteNamed()` no se tenían en cuenta los parámetros.

## [v0.52.1-beta.1](https://github.com/kalel1500/kalion/compare/v0.52.0-beta.1...v0.52.1-beta.1) - 2026-06-02

### Added

* Nuevos métodos añadidos en los value objects para poder crear instancias de `null`, `true` y `false` de forma estática:
  * `AbstractValueObject::null()`
  * `AbstractBoolVo::true()`
  * `AbstractBoolVo::false()`

## [v0.52.0-beta.1](https://github.com/kalel1500/kalion/compare/v0.51.1-beta.1...v0.52.0-beta.1) - 2026-06-01

### Added

* Se ha añadido el nuevo método `merge` en la clase `AbstractCollectionBase`.
* Nuevo parámetro `tag` en el componente `form.input` para poder reutilizar las clases de los inputs en otros elementos como `div` o `span`
* Se ha añadido el nuevo parametro rounded en varios componentes y se han centralizado los valores:
  * Nueva constante `ROUNDED_VARIANTS` en `LayoutMetrics`.
  * Nuevo helper `get_rounded_class` (en el nuevo archivo `src/Features/Components/Domain/Support/helpers_comp_dom.php`).
  * Se ha añadido el nuevo parámetro `rounded` en los componentes `button` y `form.input` para poder configurar el `border-radious`

### Changed

* Se han modificado varios componentes:
  * (breaking) Se han renombado y unificado todos los valores de las props de tamaño (`size`) de los componentes:
    * `form.input`:
      * `small` ahora es `sm`
      * `base` ahora es `md`
      * `large` ahora es `lg`
      * `extra` ahora es `xl`
    * `modal`:
      * `small` ahora es `sm`
      * `medium` ahora es `md`
      * `large` ahora es `lg`
      * `extralarge` ahora es `xl`
    * `button`:
      * `base` ahora es `md`
    * `spinner`:
      * `base` ahora es `md`
  * Nuevo tamaño `xs` en el componente `form.input`.
  * Se ha reducido el padding del tamaño `xs` en el componente `button`.

### Fixed

 * Se ha corregido un error al llamar al componente `link` en varios forms reemplazando la prop `value` por `text`.

## [v0.51.1-beta.1](https://github.com/kalel1500/kalion/compare/v0.51.0-beta.1...v0.51.1-beta.1) - 2026-05-29

### Added

* Nueva colección para poder tipar y validar los filtros de tabulator:
  * Nueva colección `TabulatorFilterCollection` de la clase `TabulatorFilterDto` con los campos `$field`, `$type` y `$value`.
  * Se ha marcado como `@deprecated` la clase `ArrayTabulatorFiltersVo` que se eliminara una futura version.

* Nueva funcionalidad para filtrar datos en tabulator (eloquent):
  * Nueva fachada `TabulatorFilter` con el método `filter(mixed $query, ?array $filters, ?array $sorters = null)` que aplica los filtros y sorters recibidos a la query recibida (acepta relaciones). Por ahora solo existe el driver de eloquent `EloquentTabulatorFilter`.
  * Nueva config `filters.tabulator.driver` (`KALION_FILTER_TABULATOR_DRIVER`) para poder añadir configurar el driver aunque por ahora solo existe el de eloquent.

* Nueva funcionalidad para añadir parámetros a las rutas de los links:
  * Nuevo parámetro `$params` en el helper `safe_route()`.
  * Nuevo parámetro `$route_params` en los DTOs que extienden de `NavigationItem`. Y ahora el método `getHref()` le pasa el `$this->route_params` al `safe_route()`

### Fixed

* Se ha arreglado el método `select` de `AbstractCollectionBase` ya que al hacer `toStatic` no se podia recrear bien la instancia porque no tenía todos los campos. Ahora usa el `toAny` para devolver una `CollectionAny`.

## [v0.51.0-beta.1](https://github.com/kalel1500/kalion/compare/v0.50.0-beta.1...v0.51.0-beta.1) - 2026-05-14

### Added

* Nueva funcionalidad `ConsoleOutput` (fachada) para poder mostrar mensajes por consola sin saber si se está en consola y sin tener acceso a la clase.
* Nuevo método `resolveFromArray` y nueva interfaz `ArrayResolvable`
  * Se ha introducido la interfaz `ArrayResolvable` que define el contrato del nuevo método `resolveFromArray`, implementado en `AbstractEntity`, `AbstractDataTransferObject`, `AbstractCollectionEntity` y `AbstractCollectionDto`. 
  * Este método funciona igual que `fromArray` pero con hidratación permisiva: antes de construir cada Value Object, castea automáticamente el valor al tipo primitivo esperado(`string`, `int`, `bool`, `float`, `array`), evitando errores cuando los datos de entrada provienen de fuentes externas con tipos inconsistentes (APIs, CSVs, formularios, etc.). 
  * En el caso de los DTOs, el casteo se propaga en cascada: los objetos anidados que implementen `ArrayResolvable` también usarán `resolveFromArray` internamente.

### Changed

* **(breaking)** El componente `tooltip` se ha reecho por completo:
  * Se ha adaptado a Flowbite 4
  * Se han añadido añadir todas las versiones que hay en Flowbite mediante nuevas props.
  * Ahora el componente tiene el trigger como `slot` y el contenido como `content`.

### Removed

* **(breaking)** Se ha eliminado el componente: `tooltip.wrapper`, ya que no es muy seguro usar el `preg_replace`

### Fixed

* Se ha añadido la clase `sc:w-full` en el componente `sidebar.item` para que se centren bien los items que no tienen saltos de línea

## [v0.50.0-beta.1](https://github.com/kalel1500/kalion/compare/v0.49.0-beta.0...v0.50.0-beta.1) - 2026-05-14

### Added

* **DDD – Colecciones:**
    * Nuevo método `mapWithKeys` en `AbstractCollectionBase`

* **DDD – Value Objects:**
    * Nuevo VO `Time`
    * Nuevos métodos `formatDatetime()`, `format($format)`, `formatToSpainDatetimeWithoutSeconds()` y `formatDatetimeWithoutSeconds()` en `AbstractDateVo`
    * Nuevo case `html_datetime_local_withoutSeconds` en el enum `DateFormat`
    * La clase `AbstractDateVo` ahora acepta formatos de entrada definidos en `$inputFormats` (por defecto `DateFormat::html_datetime_local` y `DateFormat::html_datetime_local_withoutSeconds`); si el valor de entrada coincide con alguno, se parsea automáticamente sin almacenarse en ese formato
    * Nuevo método `tryFrom` en `AbstractValueObject` y nuevos métodos `tryFromArray` y `tryFromJson` en `AbstractDataTransferObject`
    * Nuevo atributo `UseMethod` para propiedades de entidades y DTOs, para indicar qué método usar al resolver la instancia por reflexión

* **DDD – Helpers:**
    * Nuevo helper `is_generic_object`: comprueba si una variable es un objeto pero no una clase concreta
    * Nuevo helper `url_contains_fetch`
    * Nuevo helper `array_rename_keys`

* **Auth:**
    * Nuevo middleware unificado `CheckAbility` (ver *Migration notes*)
    * Nuevos métodos `isAny` y `canAny` en el trait `HasRoles` para comprobar si el usuario tiene *alguna* de las habilidades recibidas
    * Nuevo método `fillStaticAbilities` en el trait `HasRoles` (y en la interfaz `AuthenticatableEntity`); se llama automáticamente en `EntityGuard::user()` para cargar siempre los roles y permisos estáticos del usuario autenticado
    * Nueva query `searchStatic` en `RoleRepository` y `PermissionRepository` para buscar solo roles/permisos estáticos (`is_query = false`)
    * Nueva dependencia `staudenmeir/eloquent-has-many-deep`; la relación `permissions` ya está disponible en ambos traits `HasRoles` (modelo y entidad)
    * El middleware `CheckAbility` ya permite pasar parámetros usando `+` como separador (ya que Laravel usa la coma para separar parámetros de middleware). Ej: `ability:can,events_edit+param1`

* **Componentes:**
    * Nuevo componente `modal` (incluye subcomponentes `modal.close`, `modal.toggle`, `modal.buttons` y `modal.spinner`) con estilos de Flowbite 4
    * Nuevo componente `hr`
    * Nuevo componente `form.delete-btn`
    * Nuevo tipo `radio` en el componente `form.input`
    * Propiedad `icon` en el componente `button` (los estilos se adaptan cuando solo hay icono)
    * Propiedad `text` en el componente `button`
    * Propiedad `$containerClass` en todos los tipos de input
    * Parámetro `size` en `form.input`
    * Slot `helper` en `form.input`
    * Prop `pageData` en `layout.app` para pasar datos del backend al JS mediante un `div` al final del `body`
    * Iconos `andreiio/blade-remix-icon` instalados
    * Instalado el paquete `kalel1500/laravel-tailwind-merge`; se usa el helper `twMerge` en todas las blades

### Changed

* **DDD – Colecciones:**
    * **(breaking)** El método `groupBy` de `AbstractCollectionBase` ha sido rehecho para soportar agrupación multinivel (pasando un array como en Laravel) y regenerar correctamente las entidades del último nivel.

* **DDD – Entidades:**
    * **(breaking)** La propiedad `$databaseFields` de `AbstractEntity` ha sido renombrada a `$fillable`

* **DDD – Value Objects:**
    * **(breaking)** El método `tryFrom` del `AbstractJsonVo` ha sido renombrado a `tryFromJson`
    * Los constructores de los VOs not-null han sido eliminados; la validación se delega completamente en `checkNullable`

* **Excepciones:**
    * **(breaking)** La propiedad `$custom_response` del `ExceptionContextDto` ha sido renombrada a `$customResponse` (también el parámetro en el constructor y en `from`)
    * El `ExceptionHandler` ahora también responde en JSON cuando la URL contiene el indicador de fetch (usando el nuevo helper `url_contains_fetch`)
    * Las páginas de error ahora muestran títulos y mensajes localizados por código HTTP (alineados con los textos por defecto de Laravel); en entornos de producción, los errores `HttpException` ya muestran su mensaje real
    * Las páginas de error usan ahora el componente `layout.minimal` en lugar de la vista heredada `pages.exceptions.minimal`

* **Auth:**
    * **(breaking)** Los traits `HasPermissions` (modelo y entidad) han sido renombrados a `HasRoles`
    * **(breaking)** Los métodos `is` y `can` del trait `HasRoles` ahora comprueban que el usuario tiene **todos** los valores recibidos (antes comprobaban si tenía alguno); para el comportamiento anterior usa los nuevos `isAny` / `canAny`
    * **(breaking)** El método `toArray($addPermissions, $addRoles)` del trait `HasRoles` ya no lanza queries para buscar roles y permisos dinámicos; ahora lee directamente `$this->is` y `$this->can`. Los roles y permisos con `is_query = true` no estarán disponibles en el array
    * **(breaking)** La migración `..._create_permissions_tables` ha sido renombrada a `..._create_roles_tables`

* **Infraestructura / Config:**
    * **(breaking)** La constante `ENUM_NULL_VALUE` ya no se define en la clase `Thehouseofel\Kalion\Core\Infrastructure\Support\Config\Kalion`; ahora se define globalmente en `KalionServiceProvider` mediante `define`
    * **(breaking)** El método `Kalion::getInstalledVersion()` ha sido eliminado; la lógica se mueve directamente al paso `01_prev_handleLockFile.php` del comando `Install`
    * **(breaking)** El método `getShadowClasses` se ha movido de la clase `Kalion` a `Features\Components\Domain\Support\LayoutMetrics`

* **Componentes:**
    * Ya no se utiliza la macro `mergeTailwind` de la clase `ComponentAttributeBag` en su lugar se usa `twMerge` ya que es de un paquete dedicado que va mucho mejor que la antigua clase clase `TailwindClassFilter`
    * Todos los estilos de los componentes han sido adaptados a **Flowbite 4**; muchos han sido rehechos con nuevas props y nuevos valores
    * **(breaking)** Los siguientes componentes han cambiado su estructura, props o comportamiento de forma significativa — **revisar la documentación**:
        * `alert` — unifica `alert.list` y `alert.simple`; la prop `color` pasa a ser `variant`
        * `badge` — rehecho completamente con todas las opciones de Flowbite 4
        * `breadcrumb` — rehecho; ya no acepta el slot `icon`
        * `button` / `form.button` — prop `color` renombrada a `variant`; el valor `default` pasa a ser `brand`; acepta el tag `<a>`
        * `tab` / `tab.item`
        * `form.input` — ahora incluye `form.label` y `form.error` internamente; envuelto en un `div`
        * `form.checkbox` y `form.toggle` — unificados dentro de `form.input`; prop `labelText` renombrada a `label`
        * `layout`, `navbar`, `sidebar`, `card`, `section`
    * **(breaking)** Componentes renombrados o movidos:
        * `text.bold` → `span.bold` / `text.semibold` → `span.semibold`
        * `text` → `p`
        * `input` → `form.input` / `input.label` → `form.label` / `input.error` → `form.error`
        * `input.full.checkbox` → `form.checkbox` / `input.toggle` → `form.toggle`
        * `form.button` → `partials.form-btn`
        * `select` y `textarea` eliminados y unificados en `form.input` mediante la prop `type`
    * **(breaking)** Las clases de sombra personalizadas han sido rediseñadas: `kal:shadow-xl dark:kal:shadow-black-xl` → `shadow-glow-2`
    * **(breaking)** El campo `short_text` es ahora **obligatorio** en los enlaces del sidebar para definir el texto cuando está colapsado
    * **(breaking)** Eliminados todos los componentes `icon.*` de heroicons y flowbite; se usan ahora los de paquetes externos basados en `blade-ui-kit`

### Removed

* **(breaking)** Componentes eliminados: `alert.list`, `alert.simple`, `select`, `textarea`, `form.checkbox` (autónomo), `form.toggle` (autónomo), `test-merge`, y la vista con el listado de iconos del paquete
* **(breaking)** Middlewares `UserHasPermission` y `UserHasRole` eliminados como entidades independientes (unificados en `CheckAbility`)
  * Los antiguos se ubicaban en `Core\Infrastructure\Laravel\Http\Middleware` y el nuevo esta en `Features\Auth\Infrastructure\Http\Middleware`
* **(breaking)** Clase `TailwindClassFilter` eliminada. Ahora se delega el merge de las clases en el paquete `kalel1500/laravel-tailwind-merge`
* **(breaking)** Eliminada la clase `Thehouseofel\Kalion\Core\Infrastructure\Support\Config\Kalion` ya que sus constantes y métodos se han ido moviendo y se ha quedado vacia

### Fixed

* **DDD:**
    * Corregido error en `AbstractJsonVo::setValues` cuando recibía un string con comillas dobles (ahora lanza el mismo error que un JSON inválido)
    * Mejorado el mensaje de error del método `checkNullable` de `AbstractValueObject`

* **Auth:**
    * El atributo `#[Computed(Computed::AS_ATTRIBUTE)]` añadido a `all_permissions()` en el trait `HasRoles` para que siempre aparezca en el `toArray()`

* **Componentes:**
    * Arregladas las transiciones de apertura/cierre del sidebar
    * Corregidos los componentes `user-profile` y `render-icon`
    * Arreglado el error en el nombre al llamar a `sidebar.search-form` dentro de `sidebar.full`
    * El texto de los enlaces del sidebar ya se corta correctamente cuando está colapsado; el contador de notificaciones se muestra correctamente en modo colapsado

* **Preferencias:**
    * Arreglado error cuando no existe una cookie válida; ahora se regenera con los valores por defecto

* **Install:**
    * Eliminado `dd()` accidental en `InstallStepProcessor`

### Migration notes

> Los cambios marcados como **(breaking)** requieren intervención manual. A continuación se resumen los más relevantes:

* **Trait `HasPermissions` → `HasRoles`**
  Renombrar en modelo y entidad:
  ```php
  // Antes
  use HasPermissions;
  // Ahora
  use HasRoles;
  ```

* **Propiedad `$databaseFields` → `$fillable` en entidades**
  ```php
  // Antes
  protected array $databaseFields = ['name', 'email'];
  // Ahora
  protected array $fillable = ['name', 'email'];
  ```

* **Middlewares `userCan` / `userIs` → `ability`**
  ```php
  // Antes
  'userCan:see_posts'
  'userIs:admin'
  // Ahora
  'ability:can,see_posts'
  'ability:is,admin'
  ```

* **Comportamiento de `is()` y `can()` cambiado (ahora comprueban TODOS)**
  Si necesitas el comportamiento anterior (cualquiera de los valores), usar `isAny()` / `canAny()`.

* **`$custom_response` → `$customResponse` en `ExceptionContextDto`**
  Actualizar cualquier llamada directa al constructor o al método `from` que use este parámetro por nombre.

* **`AbstractJsonVo::tryFrom` → `tryFromJson`**
  ```php
  // Antes
  JsonVo::tryFrom($value);
  // Ahora
  JsonVo::tryFromJson($value);
  ```

* **Migración renombrada**
  La migración `..._create_permissions_tables` se llama ahora `..._create_roles_tables`. Verificar que no haya conflictos si se publican de nuevo.

* **Constante `ENUM_NULL_VALUE`**
  Ya no se obtiene de la clase `Kalion`; está definida globalmente. Si se usaba como `Kalion::ENUM_NULL_VALUE`, sustituir por la constante directamente: `ENUM_NULL_VALUE`.

* **Clases de sombra personalizadas**
  ```html
  <!-- Antes -->
  <div class='kal:shadow-xl dark:kal:shadow-black-xl'>
  <!-- Ahora -->
  <div class='shadow-glow-2'>
  ```

* **Enlace del sidebar: campo `short_text` ahora requerido**
  Añadir `short_text` a todos los enlaces del sidebar en la configuración.

* **Macro `mergeTailwind` eliminada y modificada por `twMerge`**
  ```bladehtml
  <!-- Antes -->
  <div {{ $attributes->mergeTailwind('...') }}></div>
  <!-- Ahora -->
  <div {{ $attributes->twMerge('...') }}></div>
  ```

* **Componentes de formulario e iconos**
  Los componentes de input han sido reorganizados y muchos rehechos con nuevas props. Los iconos ya no se sirven desde el paquete. **Revisar la documentación para ver el nuevo uso de todos los componentes afectados.**

## [v0.49.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.48.0-beta.0...v0.49.0-beta.0) - 2026-03-12

> ⚠️ Esta versión introduce un rediseño del sistema de autenticación.
> Revisa la sección _Migration notes_ antes de actualizar.

### Added

* Nuevo sistema de autenticación:
  * Nuevo helper `kauth()` para acceder al sistema de autenticación de `Kalion`.
  * Nuevo sistema basado en **guards**, similar al de Laravel.
  * Introducida la interfaz `AuthenticatableEntity`, que define el contrato que deben cumplir las entidades de usuario.
  * Nueva clase `AuthManager`, responsable de gestionar y cachear instancias de autenticación por guard.
  * Los métodos relacionados con autenticación ahora se ejecutan en el guard activo, evitando tener que pasar el guard manualmente en cada llamada.
  * Ejemplos de uso:
    ```php
    kauth()->user();
    kauth()->guard('admin')->user();
    kauth()->guard('api')->getClassUserModel();
    ```
* Nuevos componentes:
  * `icon.flow.annotation.blade.php`
  * `icon.hero.bolt-slash.blade.php`

### Changed

* (breaking) Rediseñado completamente el sistema de autenticación para alinearlo con el funcionamiento de Laravel (`AuthManager` + `Guards`).
  * El guard ahora pertenece a la instancia de autenticación y ya no se pasa como parámetro a cada método.
  * El sistema de autenticación ya no depende de métodos estáticos de la clase `Kalion`.
  * Los siguientes métodos han sido movidos al guard activo:
    * `getLoginFieldData()`
    * `getClassUserModel()`
    * `getClassUserEntity()`
    * `getClassUserRepository()`
  * Los métodos de configuración de autenticación ahora dependen del guard activo.
    ```php
    // Antes:
    Kalion::getClassUserEntity($guard);
    // Ahora:
    kauth($guard)->getClassUserEntity();
    ```
  * Las entidades de usuario `UserEntity` y `ApiUserEntity` ahora deben implementar la nueva interfaz `AuthenticatableEntity`
* (refactor) Eliminar el método estático `new` de la clase `PermissionParser` e inyectarla en el `UserAccessChecker`
* (refactor) Eliminar los métodos `setIs` y `setCan` del trait `EntityHasPermissions` y mover la lógica dentro del toArray
* (breaking) Se han movido, renombrado, añadido y eliminado varias clases y métodos:
  * `ResponseCommonDto` → `HttpResponseDto`
  * (new) `ResultDto` para representar resultados de operaciones genéricas.
  * (del) `ResponseBroadcastDto` ahora se usa el `ResultDto` en su lugar.
  * `Thehouseofel\Kalion\Features\Components\Domain\Services\...` → `Thehouseofel\Kalion\Features\Components\Domain\Support\...`
  * (stubs) `Src\Shared\Domain\Services\AppLayoutData` → `Src\Shared\Domain\Support\AppLayoutData`
  * `Thehouseofel\Kalion\Features\Processes\Infrastructure\Http\Controllers\Ajax\AjaxCheckProcessController` → `Thehouseofel\Kalion\Features\Processes\Infrastructure\Controllers\AjaxCheckProcessController`
  * AuthFlow:
    * `Thehouseofel\Kalion\Features\Auth\Infrastructure\Http\Controllers\Web\Auth\*` → `Thehouseofel\Kalion\Features\AuthFlow\Infrastructure\Controllers\*`
    * `Thehouseofel\Kalion\Core\Infrastructure\Support\Auth\*` → `Thehouseofel\Kalion\Features\AuthFlow\Infrastructure\Support\*`
    * `Thehouseofel\Kalion\Core\Infrastructure\Laravel\Facades\AuthFlow` → `Thehouseofel\Kalion\Features\AuthFlow\Infrastructure\Facades\AuthFlow`
  * Auth:
    * `Thehouseofel\Kalion\Core\Infrastructure\Laravel\Facades\Auth` → `Thehouseofel\Kalion\Features\Auth\Infrastructure\Facades\Auth`
    * `Thehouseofel\Kalion\Core\Infrastructure\Support\Auth\Contracts\Authentication` → `Thehouseofel\Kalion\Features\Auth\Domain\Contracts\Guard`
    * `Thehouseofel\Kalion\Core\Infrastructure\Support\Auth\AuthenticationService` → `Thehouseofel\Kalion\Features\Auth\Infrastructure\EntityGuard`
    * (new) `Thehouseofel\Kalion\Features\Auth\Domain\Contracts\AuthenticatableEntity`
    * (new) `Thehouseofel\Kalion\Features\Auth\Infrastructure\AuthManager`
    * `Thehouseofel\Kalion\Features\Shared\Domain\Contracts\Repositories\*` → `Thehouseofel\Kalion\Features\Auth\Domain\Contracts\Repositories\*`
    * `Thehouseofel\Kalion\Features\Shared\Domain\Objects\Entities\*` → `Thehouseofel\Kalion\Features\Auth\Domain\Objects\Entities\*`
    * `Thehouseofel\Kalion\Features\Shared\Domain\Support\Auth\*` → `Thehouseofel\Kalion\Features\Auth\Domain\Support\*`
    * `Thehouseofel\Kalion\Features\Shared\Infrastructure\Models\*` → `Thehouseofel\Kalion\Features\Auth\Infrastructure\Models\*`
    * `Thehouseofel\Kalion\Features\Shared\Infrastructure\Repositories\Eloquent\*` → `Thehouseofel\Kalion\Features\Auth\Infrastructure\Repositories\Eloquent\*`
    * `Thehouseofel\Kalion\Features\Auth\Domain\Objects\Entities\Concerns\EntityHasPermissions` → `Thehouseofel\Kalion\Features\Auth\Domain\Objects\Entities\Concerns\HasPermissions`
    * `Thehouseofel\Kalion\Features\Auth\Infrastructure\Laravel\Models\Concerns\ModelHasPermissions` → `Thehouseofel\Kalion\Features\Auth\Infrastructure\Models\Concerns\HasPermissions`
    * `Thehouseofel\Kalion\Core\Domain\Objects\DataObjects\LoginFieldDto` → `Thehouseofel\Kalion\Features\Auth\Domain\Objects\DataObjects\LoginFieldDto`
    * `src/Features/Shared/Infrastructure/Support/helpers_domain.php` → `src/Features/Auth/Infrastructure/Support/auth_helpers.php`
* (breaking) Se ha reestructurado el sistema de broadcasting separando responsabilidades:
  * Renombrada la clase `Broadcast` a `BroadcastDispatcher` y el método `tryBroadcast()` a `dispatch()`.
  * Se ha eliminado el método `annotateResponse()` de la clase, separando la lógica de broadcasting de la manipulación de respuestas HTTP.
  * Añadir la nueva fachada `Broadcast` para acceder al dispatcher mediante `Broadcast::dispatch()`.
  * Añadir el helper `safe_broadcast()` como wrapper del dispatcher para un uso más simple fuera de HTTP.
  * Añadir una macro `broadcast()` a `JsonResponse` para anotar automáticamente la respuesta con el resultado del broadcasting en `data.broadcasting`.
* (breaking) Cambios en la configuración (`config/kalion.php`):
  * Nueva config `kalion.layout.navbar_density` (`KALION_LAYOUT_NAVBAR_DENSITY`) para poder configurar la altura del navbar. Permite los valores: `tight`, `compact`, `normal`, `comfortable`
  * (refactor) Keys ordenadas.
  * Método `KalionConfig::getClasses()` renombrado a `KalionConfig::getDefaults()`.
  * Se ha eliminado el valor por defecto de la configuración `kalion.layout.default_sidebar_state`.
  * Se ha añadido un valor por defecto a la mayoría de keys de configuración. Nuevas keys disponibles en `KalionConfig`:
    <details>
    <summary>Mostrar</summary>
    
    * `kalion.run_migrations`
    * `kalion.register_routes`
    * `kalion.web_middlewares.add_preferences_cookies.active`
    * `kalion.web_middlewares.force_array_session_in_cloud.active`
    * `kalion.web_middlewares.force_array_session_in_cloud.cloud_user_agent_value`
    * `kalion.default_path`
    * `kalion.broadcasting_enabled`
    * `kalion.entity_calculated_props_mode`
    * `kalion.minimum_value_for_id`
    * `kalion.cookie.duration`
    * `kalion.cookie.version`
    * `kalion.layout.default_theme`
    * `kalion.layout.use_elevated_shadows`
    * `kalion.layout.navbar_density`
    * `kalion.layout.default_sidebar_state`
    * `kalion.layout.sidebar_state_per_page`
    * `kalion.layout.sidebar_disabled`
    * `kalion.layout.show_footer`
    * `kalion.layout.show_debug_main_border`
    * `kalion.layout.logo_path`
    * `kalion.layout.favicon_path`
    * `kalion.auth.fake`
    * `kalion.auth.disable_register`
    * `kalion.auth.disable_password_reset`
    * `kalion.auth.redirect_after_login`
    * `kalion.auth.blades.fake`
    * `kalion.auth.blades.login`
    * `kalion.auth.blades.register`
    * `kalion.auth.blades.password_reset`
    * `kalion.auth.fields.web`
    * `kalion.auth.fields.api`
    * `kalion.auth.available_fields.custom.name`
    * `kalion.auth.available_fields.custom.label`
    * `kalion.auth.available_fields.custom.type`
    * `kalion.auth.available_fields.custom.placeholder`
    * `kalion.auth.load_roles`
    * `kalion.auth.display_role_in_exception`
    * `kalion.auth.display_permission_in_exception`
    * `kalion.process.status_should_use_cache`
    * `kalion.command.start.version_node`
    * `kalion.command.start.package_in_develop`
    * `kalion.command.start.keep_migrations_date`
    * `kalion.exceptions.http.show_logout_form`
    
    </details>
  * Se han eliminado varios métodos de la clase `Kalion`. Ahora se llama directamente a la configuración:
    * `broadcastingEnabled()`
    * `broadcastingDisabled()`
    * `shouldCacheProcessStatus()`
  * Se unifican configuración de redirecciones en `KalionConfig::redirectTo()`
    * Se han eliminado los métodos `Kalion::redirectAfterLoginTo()` y `Kalion::redirectDefaultPathTo()`
    * Añadido el método `KalionConfig::redirectTo()` para centralizar la configuración de redirecciones
  * Variables de entorno renombradas:
    * `KALION_AUTH_FIELD_NAME` → `KALION_AUTH_FIELD_CUSTOM_NAME`
    * `KALION_AUTH_FIELD_LABEL` → `KALION_AUTH_FIELD_CUSTOM_LABEL`
    * `KALION_AUTH_FIELD_TYPE` → `KALION_AUTH_FIELD_CUSTOM_TYPE`
    * `KALION_AUTH_FIELD_PLACEHOLDER` → `KALION_AUTH_FIELD_CUSTOM_PLACEHOLDER`
* Cambios en el layout:
  * (breaking) Modificar la gestion de la altura del navbar:
    * Ahora la altura del navbar depende de la configuración (config `navbar_density` que equivale a una altura en pixeles).
    * Los márgenes del `sidebar` y el `main` se adaptan a la altura del navbar.
    * Se usa la nueva clase `LayoutMetrics` donde se definen las alturas de manera centralizada.
    * NOTA: Ahora tanto el navbar como el sidebar dependen de una variable css que se configura en el componente `layout.app`.
  * Se ha reducido el padding del buscador del navbar para que sea más compacto.

### Removed

* Autenticación:
  * Helper `get_guard()`.
  * Métodos estáticos de autenticación en `Kalion`:
    * `getLoginFieldData()`
    * `getClassUserModel()`
    * `getClassUserEntity()`
    * `getClassUserRepository()`
    * `getDefaultAuthGuard()`

### Fixed

* Layout:
  * No pasar los atributos al renderizar los componentes de los iconos en el layout (`<x-dynamic-component :component='$icon' :class='$class' />`), ya que es innecesario y termina añadiendo el atributo `:icon=''`.

### Migration notes

* Si tienes publicada la configuración del paquete, debes actualizarla para que se añadan los nuevos valores por defecto.
* Si tienes publicados los componentes del paquete, debes actualizarlos.
* Broadcasting: 
  * Si usabas los métodos `tryBroadcast` y `annotateResponse` de forma conjunta como por ejemplo:
    ```php
    use Thehouseofel\Kalion\Infrastructure\Services\Broadcast;
    
    $response  = response()->json(200, [...]);
    $broadcast = Broadcast::tryBroadcast(new EventClass(...));
    return Broadcast::annotateResponse($response, $broadcast);
    ```
    Debes cambiarlo por:
    ```php
    $response = response()->json(200, [...]);
    return $response->broadcast(new EventClass(...));
    ```
  * Si solo usabas el `tryBroadcast` asi:
    ```php
    use Thehouseofel\Kalion\Infrastructure\Services\Broadcast;
    
    Broadcast::tryBroadcast(new EventClass(...));
    ```
    Debes cambiarlo por:
    ```php
    use Thehouseofel\Kalion\Core\Infrastructure\Laravel\Facades\Broadcast;
    
    Broadcast::dispatch(new EventClass(...));
    ```
    O también puedes usar:
    ```php
    safe_broadcast(new EventClass(...));
    ```
* Layout: Si usas el componente `navbar` o `sidebar` fuera del componente `layout/app` debes definir las variables css `--kal-navbar-height` y `--kal-main-gap`
* Autenticación: 
  * El método `user()` de la interfaz `Guard` (antes `Authentication`) ya no acepta el parámetro `$guard`.
    ```php
    // Antes:
    Auth::user('admin');
    // Ahora:
    Auth::guard('admin')->user();
    // o
    kauth('admin')->user();
    ```
  * Las implementaciones personalizadas de `Guard` deben actualizarse para recibir el guard en el constructor:
    ```php
    // Antes:
    public function user(string $guard = null)
    // Ahora:
    public function __construct(string $guard)
    ```
  * Las entidades de usuario deben implementar la nueva interfaz: `Thehouseofel\Kalion\Features\Auth\Domain\Contracts\AuthenticatableEntity`
  * Compatibilidad:
    * El helper `user()` sigue existiendo para mantener compatibilidad con versiones anteriores:
      ```php
      user();
      user('admin');
      ```
      Internamente, ahora utiliza el nuevo sistema basado en `kauth()`.
  * Si tienes definidas las entidades de usuario `UserEntity` y `ApiUserEntity` ahora deben implementar la nueva interfaz `AuthenticatableEntity`

## [v0.48.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.47.0-beta.1...v0.48.0-beta.0) - 2026-03-05

### Added

* Nuevos componentes de iconos
  * `icon/arrows-pointing-in`
  * `icon/arrows-pointing-out`
  * `icon/arrows-up-down`
* Nuevas configuraciónes
  * `kalion.layout.sidebar_disabled` | `KALION_LAYOUT_SIDEBAR_DISABLED` => Permite desactivar completamente el sidebar.
  * `kalion.layout.show_footer` | `KALION_LAYOUT_SHOW_FOOTER` => Permite activar o desactivar el footer del layout.
* Nuevo trait para enums `HasFromOr`
  * `fromOr($value, $default)`
  * `tryFromOr($value, $default)`
  * Permite crear enums devolviendo un valor por defecto si el valor recibido no es válido.
* Nueva fachada `LayoutPreferences` para gestionar las preferencias del layout de forma sencilla.

### Changed

* Cambios en los componentes de layout:
  * Nueva prop `flush` en `layout/app` para eliminar el padding del wrapper y pegar el contenido al navbar.
  * (breaking) `layout/app`: prop `title` renombrada a `headTitle`.
  * Nueva prop `navbarTitle` en `layout/app` y `navbar/full` para mostrar un título adicional junto al brand.
  * Reducido el padding del `navbar/index`.
  * Eliminado el margen del nombre de la aplicación en `navbar/brand`.
* (breaking) Se modifica el orden de parámetros del método `LayoutAppAssembler::fromProps($package, $headTitle, $navbarTitle, $flush)`.
* (breaking) Configuraciones y variables de entorno Renombradas
  * `kalion.layout.theme` → `kalion.layout.default_theme` | `KALION_LAYOUT_THEME` → `KALION_LAYOUT_DEFAULT_THEME`
  * `kalion.layout.sidebar_collapsed` → `kalion.layout.default_sidebar_state` | `KALION_LAYOUT_SIDEBAR_COLLAPSED` → `KALION_LAYOUT_DEFAULT_SIDEBAR_STATE`
  * `kalion.layout.active_shadows` → `kalion.layout.use_elevated_shadows` | `KALION_LAYOUT_ACTIVE_SHADOWS` → `KALION_LAYOUT_USE_ELEVATED_SHADOWS`
  * `kalion.layout.asset_path_logo` → `kalion.layout.logo_path` | `KALION_LAYOUT_ASSET_PATH_LOGO` → `KALION_LAYOUT_LOGO_PATH`
  * `kalion.layout.asset_path_favicon` → `kalion.layout.favicon_path` | `KALION_LAYOUT_ASSET_PATH_FAVICON` → `KALION_LAYOUT_FAVICON_PATH`
    * Nota: Hay que actualizar esto en los componentes del paquete o volver a publicarlos
  * `kalion.layout.service` → `kalion.layout.data_provider` | `KALION_LAYOUT_SERVICE` → `KALION_LAYOUT_DATA_PROVIDER`
  * `kalion.layout.blade_show_main_border` → `kalion.layout.show_debug_main_border` | `KALION_LAYOUT_BLADE_SHOW_MAIN_BORDER` → `KALION_LAYOUT_SHOW_DEBUG_MAIN_BORDER`
    * También se ha renombrado el método `Kalion::getClassServiceLayout()` a `Kalion::getClassLayoutDataProvider()`.
* (breaking) Cambios en la clase `CookiePreferencesDto`
  * Clase renombrada a `UserPreferencesDto`
  * Propiedad `$sidebar_collapsed` renombrada a `$sidebar_state`
  * El tipo de `sidebar_state` cambia de `bool` a `SidebarState` (nuevo enum).
  * Al guardarse la cookie se parsea el objeto `UserPreferencesDto` por lo que al renombrar una propiedad también cambia en la cookie por lo que se requiere actualizar `kalion-js` a la versión `0.11.0-beta.1` o superior.
  * El paquete `kalion-js` ahora ya no define las keys de la cookie manualmente, sino que las define en variables de entorno, por lo que se actualiza el archivo de instalación (`install/stubs/generate/base/resources/js/config/constants.ts`) con esas variables.
* (breaking) Clases de la carpeta Support renombradas y reorganizadas (se ha eliminado el modificador `final`).
  * `Renderer` → `PackageAssets` (`Thehouseofel\Kalion\Core\Infrastructure\Support\Layout`)
  * `Date` → `DateHelper` (`Thehouseofel\Kalion\Core\Infrastructure\Support\Date`)
  * `ProcessChecker` → `SystemProcessInspector` (`Thehouseofel\Kalion\Core\Infrastructure\Support\Process`)
  * `ProcessStatus` → `ProcessStateStore` (`Thehouseofel\Kalion\Core\Infrastructure\Support\Process`)
  * `Broadcast` (`Thehouseofel\Kalion\Core\Infrastructure\Support\Broadcasting`)
  * `Cookie` → `LayoutPreferencesCookieStore` (`Thehouseofel\Kalion\Core\Infrastructure\Support\Layout`). Nota: se ha marcado como `@internal` porque ahora la cookie de las preferencias del usuario se gestiona desde la nueva fachada `LayoutPreferences` y no es necesario acceder a esta clase directamente.
* (breaking) Facade `ProcessChecker`
  * Renombrada a `Process`.
  * El accessor del contenedor cambia de `kalion.processChecker` a `kalion.systemProcessInspector`
* (breaking) Rediseño de la clase `LayoutPreferencesCookieStore`
  * Se simplifica completamente la API pública.
  * Se eliminan los métodos estáticos, getters/setters y llamadas encadenadas, ya que había que llamarlos de una forma concreta, la gestion era caótica y había posibles fallos en el estado de la cookie..
  * Se crean tres métodos principales `get`, `set` y `ensureValidCookie` para gestionar la cookie de forma clara y centralizada.
  * Nueva fachada `LayoutPreferences` para acceder a los métodos de forma simple.
* (breaking) Se ha rehecho la clase `DateHelper`:
  * Eliminado método `stringToformat`
  * Eliminado método `formatInputDateToAudit`
  * Eliminado método `parse`
  * Eliminado método `now`
  * Método `debugTime()` renombrado a `measure()` y ahora devuelve `CarbonInterval`.
  * `checkFormat()` → `matchesFormat()`.
  * `checkFormats()` → `matchesAnyFormat()`.
  * `compare()` ahora usa `match`, añade tipos estrictos y tipo de retorno.
  * `mergeDateAndTime()` ahora acepta `CarbonInterface`.
* Se han actualizado los paquetes de flowbite y `kalion-js` y se han compilados los assets.

### Fixed

* Correcciones en `DateHelper`
  * `matchesFormat()` ahora usa `createFromFormat()` en lugar de `parse()` para evitar aceptar fechas inválidas.
  * `mergeDateAndTime()` ahora siempre devuelve `CarbonImmutable`.
* Corrección en el cálculo del estado del sidebar:
  * El método `LayoutAppAssembler::calculateSidebarCollapsedFromItems()` buscaba la clave incorrecta `sub_links` en lugar de `dropdown`.

### Migration notes

* Si tienes publicados los componentes `layout/app` o `navbar/full`, debes actualizarlos.
* Si publicaste la configuración del paquete, debes actualizar las nuevas claves o volver a publicarla.
* Debes actualizar los imports de las clases que se han movido o renombrado dentro de Support.
* Se requiere actualizar `kalion-js` a la versión `0.11.0-beta.1` o superior.

## [v0.47.0-beta.1](https://github.com/kalel1500/kalion/compare/v0.47.0-beta.0...v0.47.0-beta.1) - 2026-03-02

### Fixed

* Se corrige la lógica de validación de errores JSON en el método `setValues()` de la clase `AbstractJsonVo` para evitar falsos positivos provocados por el estado global de `json_last_error()`. Anteriormente, el método comprobaba siempre el resultado de `json_last_error()`, incluso cuando no se había ejecutado ninguna operación `json_decode()` o `json_encode()` en esa llamada, lo que podía provocar que se lanzara una `InvalidValueException` debido a un error JSON residual de una ejecución previa. Ahora se introduce una bandera interna (`$executed`) que garantiza que la comprobación del error solo se realice cuando realmente se haya procesado un valor `string`, `array` u `object`, asegurando que la excepción refleje exclusivamente errores producidos durante la ejecución actual del método.

## [v0.47.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.46.0-beta.0...v0.47.0-beta.0) - 2026-03-02

### Changed

* (breaking) Reorganización general del namespace **Support**, eliminando el uso de carpetas `Helpers` y `Services` cuando no aportaban valor estructural.
  * La clase `TailwindClassFilter` se mueve de:
      * `Thehouseofel\Kalion\Core\Domain\Support\Services` → `Thehouseofel\Kalion\Core\Domain\Support`
  * Se eliminan carpetas intermedias `Services` en:
      * `Thehouseofel\Kalion\Core\Infrastructure\Support\Services\*` → `Thehouseofel\Kalion\Core\Infrastructure\Support\*`
  * La carpeta `Auth` se mueve de:
      * `Thehouseofel\Kalion\Core\Domain\Support\Services\Auth` → `Thehouseofel\Kalion\Features\Shared\Domain\Support\Auth`
  * La carpeta `Redirect` se mueve de:
      * `Thehouseofel\Kalion\Core\Infrastructure\Support\Services\Config\Redirect` → `Thehouseofel\Kalion\Core\Infrastructure\Support\Config\Redirect`
  * La carpeta `Auth` de infraestructura se mueve de:
      * `Thehouseofel\Kalion\Core\Infrastructure\Support\Services\Auth` → `Thehouseofel\Kalion\Core\Infrastructure\Support\Auth`
  * Reestructuración de componentes específicos de Laravel:
      * `Thehouseofel\Kalion\Core\Infrastructure\Console\` → `Thehouseofel\Kalion\Core\Infrastructure\Laravel\Console\`
      * `Thehouseofel\Kalion\Core\Infrastructure\Exceptions\` → `Thehouseofel\Kalion\Core\Infrastructure\Laravel\Exceptions\`
      * `Thehouseofel\Kalion\Core\Infrastructure\Facades\` → `Thehouseofel\Kalion\Core\Infrastructure\Laravel\Facades\`
      * `Thehouseofel\Kalion\Core\Infrastructure\Http\` → `Thehouseofel\Kalion\Core\Infrastructure\Laravel\Http\`
* (refactor) Se han movido los helpers de la carpeta `Helpers` a la carpeta `Support`. No tiene afectación funcional, ya que son helpers globales.

### Fixed

* Evitar depend dependencias incorrectas desde `Core` hacia una clase de `Feature`.
  * Se ha movido el helper `user()` a un nuevo archivo de helpers en la carpeta `Feature`.
  * Corrección en `RegisterService`: el modelo de usuario ahora se resuelve dinámicamente.

### Removed

* (breaking) Clase `MyMailDM` eliminada/comentada.
    * La clase estaba incompleta y nunca fue funcional ni utilizada en producción.
    * Se encontraba originalmente en `Thehouseofel\Kalion\Core\Infrastructure\Helpers` y posteriormente en `Thehouseofel\Kalion\Core\Infrastructure\Support`.

---

## [v0.46.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.45.1-beta.0...v0.46.0-beta.0) - 2026-03-02

> Esta versión introduce cambios estructurales profundos en el comando de instalación y elimina componentes previos. Incluye breaking changes que requieren revisión antes de actualizar.

### Added

* Nuevo comando `kalion:install` (renombrado desde `kalion:start`).
  * Nuevo parámetro `--step=` que permite ejecutar un único paso específico del proceso de instalación.
  * Nueva arquitectura interna basada en:
    * Procesador de pasos independiente (`InstallStepProcessor`).
    * Construcción mediante `ProcessorBuilder`.
    * DTOs (`InstallDto`, `StepDto`) para desacoplar datos del flujo de ejecución.
    * Sistema de pasos desacoplados en archivos individuales dentro de `install/steps`.
  * Uso de atributos (`#[Step]`, `#[Title]`) para definir metadatos de cada paso.
  * Validación explícita de versión mínima requerida: Laravel `12.32.0` o superior.

### Changed

* (breaking) Se he reestructurado completamente el comando de instalación para mejorar su mantenibilidad, claridad y flexibilidad:
  * Renombrado el comando:
    * `kalion:start` → `kalion:install`
  * Renombrados parámetros del comando:
    * `--reset` → `--rollback`
    * `--skip-examples` → `--with-examples` (cambia la semántica: ahora el flag activa la generación de ejemplos en lugar de desactivarla)
  * Refactorización completa del sistema de ejecución del comando:
    * Antes: múltiples métodos encadenados en una clase monolítica.
    * Ahora: pasos independientes procesados dinámicamente mediante reflexión.
    * Mejora significativa en mantenibilidad, extensibilidad y claridad del flujo.
  * El comando ya no modifica:
    * `.env`
    * `.env.example`
    Ahora únicamente publica/elimina `env.save.local`.
  * `config/kalion_links.php`:
    * Se mueve a la carpeta de ejemplos.
    * Solo se publica si `--with-examples` está presente.
  * Ya no se elimina `config/kalion.php` durante la instalación.
  * Eliminados pasos automáticos que antes modificaban:
    * `bootstrap/app.php` (middleware redirect)
    * `config/app.php` (timezone)
    * `Changelog`
    * Algunos procesos de modificación adicionales simplificados.
  * `modifyFile_BootstrapProviders_toAddDependencyServiceProvider` ahora solo se ejecuta cuando `--with-examples` está activo.
  * Unificación y simplificación de la modificación de dependencias NPM en `package.json`.
  * Actualización de todos los stubs para alinearlos con la última versión de Laravel.

### Removed

* (breaking) Eliminado el comando `kalion:publish-auth`.
* (breaking) Eliminada la clase `Version`.
  * Aunque estaba marcada como `@internal`, si algún proyecto la utilizaba directamente deberá eliminar esa dependencia.
* Comando de instalación:
  * Eliminados los siguientes archivos de stubs:
    * `.env.example` en `stubs/original`
    * `.env.save.local` en `stubs/generate/examples`
  * Eliminados pasos del antiguo flujo:
    * `deleteFile_Changelog`
    * `modifyFile_BootstrapApp_toAddMiddlewareRedirect`
    * `modifyFile_ConfigApp_toUpdateTimezone`
  * Eliminada la arquitectura basada en `StartCommandService`.

### Migration Notes

#### ⚠️ Cambios obligatorios

1. Sustituir llamadas al comando:
  ```bash
  php artisan kalion:start
  ```
  Por:
  ```bash
  php artisan kalion:install
  ```

2. Actualizar parámetros:

  | Antes             | Ahora                       |
  |-------------------|-----------------------------|
  | `--reset`         | `--rollback`                |
  | `--skip-examples` | `--with-examples` (inverso) |

3. Si utilizabas la clase `Version` directamente, debes eliminar esa dependencia.
4. Asegúrate de estar usando **Laravel 12.32.0** o superior antes de ejecutar el nuevo comando.


#### ⚙️ Nuevo comportamiento relevante

* El comando ya no modifica automáticamente `.env` ni `.env.example`.
* La generación de ejemplos ahora es **opt-in** mediante `--with-examples`.
* Puedes ejecutar un paso específico:
  ```bash
  php artisan kalion:install --step=nombre_del_paso
  ```

## [v0.45.1-beta.0](https://github.com/kalel1500/kalion/compare/v0.45.0-beta.0...v0.45.1-beta.0) - 2026-02-23

### Changed

* Nueva funcionalidad para que otros paquetes se autorregistren automáticamente y evitar tener que definir siempre una variable de entorno fija:
  * (warn) Ahora la configuración `kalion.packages_to_scan_for_jobs` por defecto tiene el valor de `''` (vacío).
  * Nuevos métodos en la clase `KalionConfig`
    * `registerPackagesToScanJobs` para registrar los paquetes que se quieren escanear automáticamente para encontrar los jobs.
    * `getScanPackages` para obtener tanto los paquetes registrados como los que están definidos en configuración `kalion.packages_to_scan_for_jobs`.
  * Ahora el método `getPathsFromConfigPackages` del comando `JobDispatch` llama al `KalionConfig::getScanPackages()` y elimina los duplicados.
* (refactor) Refactors internos en la clase `JobDispatch` para mejorar la legibilidad y mantenibilidad del código:
  * Se ha extraído la lógica de obtención de rutas de paquetes a un nuevo método privado `getPathsFromConfigPackages()`, que se encarga exclusivamente de esta tarea.
  * Usar `normalize_path()` en vez de `DIRECTORY_SEPARATOR` para simplificar el código al formar las rutas en el método `getPathsFromConfigPackages`

### Fixed

* (fix) Prevenir error en el comando `JobDispatch` si no se ha seleccionado ningún job (cuando se ejecuta el comando con el parámetro `--no-interaction`)
* (fix) Quitar comparación estricta (`===`) en el helper `is_valid_bool()` para que funcione con bases de datos Oracle, ya que antes de la version 23 no existen booleans y se suele guardar el número en formato string.

### Migration Notes

* Si se tenía publicada la configuración del paquete, se debe volver a publicar.

## [v0.45.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.44.2-beta.0...v0.45.0-beta.0) - 2026-02-20

### Changed

* (breaking) Se han realizado varios refactors internos para mejorar la organización del código que pueden llegar tener afectación:
  * Se ha renombrado el getter `KalionConfig::classes()` a `KalionConfig::getClasses()`.
  * Se reemplazan las fachadas `RedirectAfterLogin` y `RedirectDefaultPath` por los nuevos helpers globales `redirect_after_login_to($request)` y `redirect_default_to($request)`.
    * Eliminadas las clases de fachada `RedirectAfterLogin` y `RedirectDefaultPath`.
    * Eliminados los bindings `thehouseofel.kalion.redirectAfterLogin` y `thehouseofel.kalion.redirectDefaultPath` del array `$singletons` del `ServiceProvider`.
    * Ahora el parámetro request es obligatorio en los nuevos helpers, para que el `$redirectToCallback` siempre lo reciba y no solo a veces.
  * Se ha renombrado el binding del singleton `ProcessChecker` en el `KalionServiceProvider` de `thehouseofel.kalion.processChecker` a `kalion.processChecker`.
  * Se ha movido la clase `Kalion` de `Services` a `Config`.

### Migration Notes

* Renombrar el método `KalionConfig::classes()` a `KalionConfig::getClasses()`.
* Si utilizabas las fachadas:
  ```php
  RedirectAfterLogin::redirectTo($request);
  RedirectDefaultPath::redirectTo($request);
  ```
  Debes reemplazarlas por:
  ```php
  redirect_after_login_to($request);
  redirect_default_to($request);
  ```
* Si resolvías manualmente los bindings desde el contenedor usando las keys string eliminadas (`thehouseofel.kalion.redirectAfterLogin` o `thehouseofel.kalion.redirectDefaultPath`), deberás inyectar directamente las clases correspondientes o usar los nuevos helpers.
* Si resolvías el binding del `processChecker` usando la key `thehouseofel.kalion.processChecker`, deberás renombrarla a `kalion.processChecker`.
* Si usas la clase `Kalion` debes cambiar su namespace de `Thehouseofel\Kalion\Core\Infrastructure\Support\Services\Kalion` a `Thehouseofel\Kalion\Core\Infrastructure\Support\Config\Kalion`.

## [v0.44.2-beta.1](https://github.com/kalel1500/kalion/compare/v0.44.2-beta.0...v0.44.2-beta.1) - 2026-02-20

### Changed

* Se han reordenado los métodos de la clase `KalionConfig`
* Se mueve la carpeta `Services` a `Support/Services` como parte de una reorganización interna de la estructura del dominio.

### Migration Notes

* Se han movido las siguientes clases:
  * `Thehouseofel\Kalion\Core\Domain\Services\Auth\PermissionParser` -> `Thehouseofel\Kalion\Core\Domain\Support\Services\Auth\PermissionParser`
  * `Thehouseofel\Kalion\Core\Domain\Services\Auth\UserAccessChecker` -> `Thehouseofel\Kalion\Core\Domain\Support\Services\Auth\UserAccessChecker`
  * `Thehouseofel\Kalion\Core\Domain\Services\TailwindClassFilter` -> `Thehouseofel\Kalion\Core\Domain\Support\Services\TailwindClassFilter`

  Estas clases están marcadas como `@internal` y no forman parte de la API pública del paquete. No obstante, si algún proyecto las estaba utilizando directamente, será necesario actualizar sus imports para reflejar el nuevo namespace.

## [v0.44.2-beta.0](https://github.com/kalel1500/kalion/compare/v0.44.1-beta.0...v0.44.2-beta.0) - 2026-02-04

### Changed

* Se ha modificado la gestión de las excepciones en la clase `ExceptionHandler`:
  * Implementar método `handle()` y marcar `getUsingCallback()` como obsoleto:
    * Se añade `handle(Exceptions $exceptions)` para permitir una integración más directa y limpia en `bootstrap/app.php`. 
    * Se marca `getUsingCallback()` como obsoleto (`deprecated`).
  * Permitir desactivar el renderizado de `ModelNotFoundException` con un segundo parámetro en el `ExceptionHandler::handle($exceptions, overrideModelNotFound: false)`
  * Sobreescribir el renderizado de `HttpException`:
    * Se añade el parámetro `$overrideHttp` (`true` por defecto) para gestionar visualmente las excepciones HTTP.
    * Se mejora la experiencia de debugging mostrando el `trace` en modo debug para `HttpExceptions`, algo que Laravel no hace de forma nativa.
* Se ha modificado la gestión de las excepciones para poder mostrar el botón de `Logout` en la excepción `UnauthorizedException`
  * Nueva constante `SHOW_LOGOUT_FORM` en la excepción base `KalionHttpException` con el valor a `false` (y en la clase `UnauthorizedException` con el valor a `true`).
  * Nueva configuración `kalion.exceptions.http.show_logout_form` (`default: false`) y nueva variable de entorno `KALION_EXCEPTIONS_HTTP_SHOW_LOGOUT_FORM` para definir si se quiere activar el botón de logout cuando la constante `SHOW_LOGOUT_FORM` sea `true`.
  * Nueva propiedad `$showLogout` en la clase `ExceptionContextDto` que se setea a `true` cuando la excepción tenga la constante `SHOW_LOGOUT_FORM` a `true` y la configuración esté activada.
  * Se ha añadido el formulario de logout en la blade `error.blade.php` que se muestra cuando la propiedad `$showLogout` de la clase `ExceptionContextDto` es `true`.
  * (refactor) Métodos internos de la clase `ExceptionContextDto` eliminados: `toMakeArray()` y `getPreviousData()`.

## [v0.44.1-beta.0](https://github.com/kalel1500/kalion/compare/v0.44.0-beta.0...v0.44.1-beta.0) - 2026-02-02

### Changed

* Reestructuración completa de `KalionConfig` para soportar múltiples sobrescrituras desde diferentes paquetes o la aplicación final.
  * **Registro Diferido:** El método `override()` ahora es no bloqueante; solo registra las clases en un `$registry` interno usando un `$identifier`.
  * **Gestión de Prioridades:** Se introduce `setPriority()` para definir explícitamente el orden de ejecución, permitiendo que la aplicación (app) u otros paquetes tengan la última palabra.
  * **Ciclo de Vida:** La lógica de aplicación de configuración se mueve al método `apply()`, invocado automáticamente en el hook `$this->app->booted()` del `KalionServiceProvider`.
  * **Sincronización de Providers:** Se centraliza la configuración de los auth.providers de Laravel dentro del proceso de `apply()`. Esto garantiza que los modelos finales (sobrescritos o no) se asignen correctamente una vez resuelta toda la jerarquía de prioridades.
  * **Herramientas de Debugging:** Se añade el comando `kalion:config-check` que muestra una tabla jerárquica con las sobrescrituras registradas, permitiendo auditar visualmente el estado final de las clases y su origen.

## [v0.44.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.43.2-beta.0...v0.44.0-beta.0) - 2026-01-30

### Changed

* (breaking) Se mueven los servicios de infraestructura a la carpeta `Support` para desacoplar componentes propios de las extensiones del framework.
* (breaking) Se implementa `KalionConfig` como fuente de verdad única para todas las clases configurables. Esto permite que otros paquetes sobrescriban clases (modelos, entidades, repositorios) de forma segura, respetando siempre las variables de entorno definidas por el usuario final.
  * **Nueva clase KalionConfig:** Se ha centralizado la gestión de todas las clases configurables (modelos, entidades, repositorios y servicios) en un solo lugar. Esto garantiza una `fuente de verdad única` para el paquete y facilita su mantenimiento.
  * **Soporte para sobrescritura inteligente:** Se introduce el método `KalionConfig::override()`, que permite a paquetes externos sustituir las clases por defecto del paquete de forma segura.
  * **Prioridad del desarrollador:** El sistema de sobrescritura es inteligente: solo actúa si el desarrollador no ha personalizado ya esa clave mediante variables de entorno (`.env`) o el archivo `config/kalion.php`.
  * **Desacoplamiento de namespaces:** El archivo de configuración ahora consume dinámicamente los valores de `KalionConfig`, eliminando la duplicidad de cadenas de texto y asegurando que cualquier cambio de estructura interna se refleje automáticamente en toda la aplicación.
* (breaking) Se elimina la configuración `kalion.publish_migrations` y la condición en el `KalionServiceProvider` para simplificar la publicación de las migraciones del paquete. Ahora las migraciones están siempre disponibles para ser publicadas mediante el tag `kalion-migrations`.
* (refactor) Se elimina la validación para ver si existe el método `publishesMigrations` al publicar las migraciones, ya que el composer establece la versión mínima de Laravel a la 11. También se ha eliminado el código comentado que actualizaba el nombre de las migraciones (cuando no existía el método `publishesMigrations`).
* Se ha mejorado el sistema de inyección de configuración y soporte para overrides:
  * **Logs personalizables:** Los canales de log (`queues` y `loads`) ahora utilizan `array_merge`. Esto significa que si defines estos mismos canales en tu `config/logging.php`, tus ajustes tendrán prioridad absoluta sobre los del paquete.
  * **Control del nivel de Log:** El nivel de los logs ya no depende solo de la variable global `LOG_LEVEL`. Ahora puedes definir niveles específicos para el paquete en `config/kalion.php` (claves `queues_level` y `loads_level`), manteniendo `LOG_LEVEL` como valor por defecto.
  * **Extensibilidad en Auth API:** El guard y el provider para la API ahora soportan extensión mediante `array_merge`. Puedes añadir o modificar propiedades de estos elementos en tu `config/auth.php` sin que el paquete sobrescriba toda la configuración.
  * (breaking) **Nuevo flujo para el Modelo de Usuario:** Se ha eliminado la detección automática del modelo por defecto. Ahora, el modelo de autenticación se gestiona desde la clave `kalion.auth.models.web`.
    * **Acción requerida:** Para cambiar el modelo de usuario, utiliza la nueva variable de entorno `KALION_AUTH_MODEL_WEB` o edita el valor en `config/kalion.php`.
* Se eliminan las comprobaciones de `$this->app->configurationIsCached()` en los métodos `register()` y `boot()`, ya que Laravel gestiona internamente la carga de la configuración cacheada. 
  * Al usar este condicional, el paquete omitía la inyección dinámica de valores (como canales de log y guards de auth) cuando la aplicación se ejecutaba con la configuración ya cacheada en entornos de producción.
  * Este cambio asegura que el paquete sea 100% compatible con el comando `php artisan config:cache`.
* (breaking) Unificar las configuraciones del comando `KalionStart` bajo el prefijo `kalion.command.start`:
  * Keys de configuración:
    * `kalion.version_node` => `kalion.command.start.version_node`
    * `kalion.package_in_develop` => `kalion.command.start.package_in_develop`
    * `kalion.keep_migrations_date` => `kalion.command.start.keep_migrations_date`
  * Variables de entorno:
    * `KALION_VERSION_NODE` => `KALION_COMMAND_START_VERSION_NODE`
    * `KALION_PACKAGE_IN_DEVELOP` => `KALION_COMMAND_START_PACKAGE_IN_DEVELOP`
    * `KALION_KEEP_MIGRATIONS_DATE` => `KALION_COMMAND_START_KEEP_MIGRATIONS_DATE`

### Fixed

* (fix) Se ha quitado de la carga automática de migraciones las de los ejemplos para que no se ejecuten con el comando `php artisan migrate`. Nota: Como tampoco se publican ya con el tag `kalion-migrations`, la unica opción es usar el comando `kalion:start`.

## [v0.43.2-beta.0](https://github.com/kalel1500/kalion/compare/v0.43.1-beta.0...v0.43.2-beta.0) - 2026-01-30

### Changed

* (refactor) Modificaciones en la clase Version:
  * docs: Marcar clase como interna y restringir uso externo.
  * Eliminar los métodos `laravelMin9()`, `laravelMin11()` y `phpMin74()`, ya que en el composer están definidas las versiones mínimas (PHP 8.2 y Laravel 11).
* Actualizar la migración `create_cache_table` según la nueva instalación de Laravel.

### Fixed

* (fix) Comprobar que existan los directorios que se van a escanear en comando `JobDispatch`.
* (fix) Quitar las migraciones de los ejemplos de la publicación (`vendor:publish`) ya que la ruta era errónea (se ha eliminado, ya que no es necesario que se publiquen los ejemplos).

## [v0.43.1-beta.0](https://github.com/kalel1500/kalion/compare/v0.43.0-beta.0...v0.43.1-beta.0) - 2025-12-18

### Changed

* Se ha añadido la excepción `RecordAlreadyExistsException` para manejar conflictos de registro existentes.

## [v0.43.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.41.2-beta.0...v0.43.0-beta.0) - 2025-12-16

### Changed

* (breaking) Se ha eliminado la funcionalidad `allowZeros` de los ValueObjects de tipo fecha:
  * Se han eliminado las clases `AbstractDateZeroVo`, `DateZeroNullVo`, `DateZeroVo`.
  * Se ha eliminado el parámetro `$allowZeros` de los métodos `checkFormat()` y `checkFormats()` de la clase `Date` (también se ha eliminado la el método privado `isZeroDate`).
  * Se ha eliminado la propiedad `$allowZeros` de la clase `AbstractDateVo` (ya que ahora no sirve para el `checkFormats()`). Nota: si ahora se quiere permitir que una fecha tenga el valor `0000-00-00 00:00:00` se deberá pasar en el array de `$formats`.
  * Se ha añadido el case `zeros` en el enum `DateFormat` con el valor `0000-00-00 00:00:00`.

## [v0.41.2-beta.0](https://github.com/kalel1500/kalion/compare/v0.41.1-beta.0...v0.41.2-beta.0) - 2025-12-11

### Added

* Nueva funcionalidad para añadir la información de los permisos y roles del usuario al array (`toArray()`) de la entidad `UserEntity`:
  * Se han añadido las propiedades `$is` y `$can` (arrays) en el trait `EntityHasPermissions` y se han creado los métodos `setIs()` y `setCan()` para llenarlas con la información de todos los roles y permisos de la aplicación y si el usuario pertenece o no.
  * Además, se ha creado el método `toArray()` en el mismo trait (que sobreescribe el de la entidad), recibe los parámetros (`$addPermissions = false, $addRoles = false`) y si son `true` setea las respectivas propiedades y las añade al array final.
* Se ha añadido las clases `AbstractDateZeroVo`, `DateZeroVo` y `DateZeroNullVo` para el manejo de Value Objects de fecha con valores con `0000-00-00 00:00:00`.

### Changed

* Eliminar el modificador final de las clases `IdNullVo`, `IdVo`, `IdZeroNullVo` e `IdZeroVo` para mejorar la extensibilidad.

## [v0.41.1-beta.0](https://github.com/kalel1500/kalion/compare/v0.41.0-beta.1...v0.41.1-beta.0) - 2025-12-09

### Added

* Nuevo helper `random_bool_by_rate` para generar booleanos basados en un porcentaje.

### Changed

* Se ha añadido el método `join` en las colecciones (`AbstractCollectionBase`) para unir elementos de la colección con un separador personalizado.

## [v0.41.0-beta.1](https://github.com/kalel1500/kalion/compare/v0.41.0-beta.0...v0.41.0-beta.1) - 2025-12-05

### Fixed

* Ahora se usa la configuracion de Laravel `session.secure` para establecer el valor parametro `$secure` al crear la Cookie de las preferencias del usuario.

## [v0.41.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.40.0-beta.0...v0.41.0-beta.0) - 2025-11-14

### Added

* Se ha creado el nuevo enum `DateFormat` con todos los formatos que había en la clase `Date`. Implementa la interfaz `ArrayableEnum`.
* Se ha creado la nueva interfaz `ArrayableEnum` para asegurar que los enums que lo necesiten usen el trait `HasArray`.
* Se ha creado el nuevo trait `HasArray` con el método `toArray()` que había en el trait `HasIds` por si algún enum necesita tener solo el metodo.

### Changed

* Se ha añadido el parametro `$getKeys` al metodo `toArray()` de la interfaz ArrayableEnum (y del trait `HasArray`) para devolver un array con las keys en vez de con los valores.
* (refactor) Se ha eliminado el método `toArray()` del trait `HasIds` y se ha añadido el trait `HasArray`.
* Se han añadido en la interfaz `Identifiable` todos los metodos que hay en el trait HasIds (y que aún no estaba en la interfaz).
* Se han mejorado los Value Objects de las fechas (clase `AbstractDateVo`):
  * Nueva propiedad `$datetime_timestamp` en la clase `Date`.
  * (fix) Ahora el método `parse()` funciona para todas las subclases (incluyendo las que tienen su propio formato). Para poder leerla desde el método estatico `parse()` se ha hecho estatica la propiedad `$formats`. Nota: En la clase `AbstractTimestampVo` se ha tenido que sacar la asignacion de `$formats` fuera del constructor, ya que si no al llamar al método `parse()` no se estaban teniendo en cuenta.
  * Se ha reemplazado el uso de las propiedades estaticas de la clase `Date` para obtener los formatos de las fechas por el enum `DateFormat`.
  * (breaking) Se han eliminado las propiedades estaticas con los formatos de las fechas de la clase `Date`.
    * `$date_startYear`
    * `$date_startDay`
    * `$date_startYear_slash`
    * `$date_startDay_slash`
    * `$date_startMonthWithoutDay_slash`
    * `$datetime_startYear`
    * `$datetime_startYear_withoutSeconds`
    * `$datetime_startDay_slash`
    * `$datetime_startDay_slash_withoutSeconds`
    * `$datetime_timestamp`
    * `$datetime_eloquent_timestamps`
    * `$time`
  * (breaking) Se ha modificado el formato de los valores de la propiedad `$formats` de `strings` a instancias de `DateFormat`.
  * Se ha añadido el parámetro `$toFormat` (instancia de `DateFormat`) en el método `parse()` para poder seleccionar el formato deseado.
  * Se ha añadido el parametro `$formats` en el método `parse()` para poder sobreescribir los formatos permitidos en esa instancia de la clase.
  * Se ha eliminado el `->setTimezone(config('app.timezone'))` al llamar al `Date::parse()` en los métodos `parse()` y `carbon()`, ya que por defecto laravel ya setea el timezone de carbon según la configuración.

## [v0.40.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.39.0-beta.0...v0.40.0-beta.0) - 2025-11-14

### Changed

* Se ha modificado el sistema de autenticacion (`Auth`):
  * (refactor) Se ha renombrado la interfaz `Authentication` a `AuthenticationFlow`. También se han renombrado las clases de la implementacion y la Facade.
  * (breaking) Auth: Se ha separado el método `user()` del servicio `AuthenticationFlowService` y de la Facade `AuthFlow`:
    * Se ha renombrado la interfaz `CurrentUser` a `Authentication` y su método `userEntity()` a `user()`. Tambien se ha renombrado la variable de entorno `KALION_AUTH_SERVICE_CURRENT_USER` a `KALION_AUTH_SERVICE_AUTHENTICATION`.
    * Ahora en vez de tener el metodo `user()` en el `AuthenticationFlow` se ha creado la Facade `Auth`, que llama directamente al `Authentication`.
* Metodo `map()` de la clase `AbstractCollectionBase` modificado:
  * (breaking) Se ha modificado la firma del método `map()`. Ahora siempre devuelve `CollectionAny` aunque contenga Entidades.
  * Nuevos tests `test_collection_map()` y `test_collection_entity_map()` para probar el método `map()` de las colecciones.
  * (refactor) Se ha modificado el método `map()` de la clase `AbstractCollectionBase` para usar el `map` de la `Collection` de Laravel. Asi se traslada la responsabilidad al framework y nos aseguramos de que se hace igual.
* <u>**¡¡¡(breaking)!!!**</u> Componentes basados en clases convertidos a anonimos. De esta forma es más facil publicar y sobreescribir las blades desde la aplicacion:
  * Se han eliminado las clases de los componentes `layout.app`, `navbar.full`, `sidebar.full` y se han convertido a componentes anonimos:
    * `Infrastructure\View\Components\Layout\App.php`
    * `Infrastructure\View\Components\Navbar\Full.php`
    * `Infrastructure\View\Components\Sidebar\Full.php`
  * Tambien se han eliminado de los stubs (comando `kalion:start`)
  * La logica de las clases se ha movido a las nuevas clases `Assembler`:
    * `LayoutAppAssembler.php`
    * `NavbarFullAssembler.php`
    * `SidebarFullAssembler.php`
  * Ya no se registran las siguientes rutas de componentes basados en clase:
    * `Thehouseofel\\Kalion\\Core\\Infrastructure\\View\\Components` -> `kal`
    * `Src\\Shared\\Infrastructure\\View\\Vendor\\Kal\\Components` -> `kal2`
* <u>**¡¡¡(breaking)!!!**</u> Se han movido TODAS las clases de funcionalidades concretas al namespace `Thehouseofel\Kalion\Features`:
  * Se han movido los modelos a la carpeta `Feature`.
  * Se han movido los repositorios a la carpeta `Feature`.
  * Se han movido las entidades y sus colecciones a la carpeta `Feature`.
  * Se han movido los ejemplos a la carpeta `Feature` (`ExampleController`, `TestController` y sus clases).
  * Se han movido los jobs a la carpeta `Feature` (los controllers y sus clases).
  * Se ha movido la clase `AjaxCookiesController` a la carpeta `Feature`.
  * Se han movido los procesos a la carpeta `Feature`.
  * Se han movido los controllers de `Auth` a la carpeta `Feature`.
  * Se han movido los `DTOs` de los componentes (layout) a la carpeta `Feature`.
* Se ha eliminado el tipo `UserEntity` en el método `missingTraitHasPermissions()` de la clase `UnauthorizedException`, ya que no siempre se recibe ese tipo.

## [v0.39.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.38.2-beta.1...v0.39.0-beta.0) - 2025-11-11

### Changed

* (breaking) Se ha movido el `KalionServiceProvider` de `src/Core/Infrastructure` a `src`. Ahora el namespace es `Thehouseofel\Kalion\KalionServiceProvider` en vez de `Thehouseofel\Kalion\Infrastructure\KalionServiceProvider`.
* (breaking) Se ha modificado el `namespace` de todo el código de la carpeta `src` de `Thehouseofel\Kalion` a `Thehouseofel\Kalion\Core`.

## [v0.38.2-beta.1](https://github.com/kalel1500/kalion/compare/v0.38.2-beta.0...v0.38.2-beta.1) - 2025-11-11

### Changed

* Refactor interno sin impacto funcional: Se ha movido todo el código de la carpeta `src` a la carpeta `src/Core`.

## [v0.38.2-beta.0](https://github.com/kalel1500/kalion/compare/v0.38.1-beta.0...v0.38.2-beta.0) - 2025-11-10

### Changed

* Nueva funcionalidad `WithParams`. Se ha creado el nuevo atributo `WithParams` para poder definir argumentos adicionales con los que instanciar las clases de los parametros de los constructores de las `Entidades` y `DTOs`.

## [v0.38.1-beta.0](https://github.com/kalel1500/kalion/compare/v0.38.0-beta.0...v0.38.1-beta.0) - 2025-11-10

### Changed

* (refactor) Se ha mejorado el código de la Reflexion de las clases `AbstractEntity`:
  * Se ha renombrado la variable `$classNames` del método `resolveConstructorParams()` de la clase `AbstractEntity` a `$typeNames` (y el `$class` del foreach por `$typeName`) para evitar conflictos.
  * Se han mejorado los métodos de la reflexion del constructor guardando los valores del array `$meta` en variables para poder definir el array solo una vez al final del bucle. De esta forma es más fácil añadir valores al array, ya que solo se define en un sitio.
* Se ha modificado el `git-flow-commands.md` para añadir un mensaje al crear un tag.
* Nuevo helper `current_route_name_is()`

## [v0.38.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.37.1-beta.1...v0.38.0-beta.0) - 2025-10-30

### Changed

* Se ha modificado la gestión de las excepciones (del archivo `ExceptionHandler`):
  * Usar la traduccion `__()` para el título en la blade `resources\views\pages\exceptions\error.blade.php`.
  * Se ha añadido la traducción `Internal Server Error` al archivo `es.json`.
  * (fix-noError) Se ha cambiado el tipo del parametro `$exception` del método privado `renderHtmlDebug()` de `\Exception` a `\Throwable`.
  * (refactor) Renombrar variable `$isDebugInactive` a `$notDebug` para mejorar la lectura.
  * (fix) <u>**!!!**</u> Recuperar el comportamiento del `ExceptionHandler` que se perdió al añadir la constante `SHOULD_RENDER_TRACE`. Ahora en las excepciones `KalionHttpException` con `SHOULD_RENDER_TRACE` a `true` se renderiza el `debug_stack_trace`, ya que si se deja que lo haga Laravel, mostrara su propia blade al ser una excepcion HTTP. También se han añadido varios comentarios a modo de documentacion para explicar cada paso claramente.
  * (refactor) Extraer la lógica del `SHOULD_RENDER_TRACE` al nuevo método privado `isKalionHttpExceptionAnd()` para mejorar la lectura.
* (breaking) stubs: Reemplazar llamadas al método `value()` por acceso directo a la propiedad `$value` en todas las implementaciones de los archivos de `sutbs`.
* Se han realizado varios cambios en los Value Objects:
    * (breaking) Se han movido todos los Value Objects que extienden directamente del `AbstractValueObject` dentro de la carpeta `Base`.
    * (breaking) Se ha eliminado la funcionalidad de devolver el valor en formato `int` de los Value Objects de tipo `Boolean`. Se han eliminado los métodos `valueInt()`.
    * (refactor) Se ha eliminado el método `isNullReceived()` de la clase `AbstractValueObject`, ya que todos los métodos `value()` devuelven el `$this->value` sin modificar. Ahora el método `isNull()` usa la propiedad `$value` en vez del método.
    * <u>**!!!**</u> Se ha modificado la visibilidad de la propiedad `$value` de la clase `AbstractValueObject` de `protected` a `public` y se ha modificado el metodo `value()` para dejar de ser abstracto (asi no hay que definirlo en cada subclase). Se han eliminado los métodos `value()` de las subclases de `ValueObject` y en su lugar se ha añadido la propiedad `$value` con la documentacion indicando el tipo de retorno. De esta manera ahora se podra acceder al valor de los `VOs` sin llamar al metodo y estaran el IDE podra detectar el tipo. NOTA: Por ahora no se ha hecho la propiedad `readonly` porque en el `AbstractArrayVo` hay metodos que la modifican.
    * (refactor) Reemplazar llamadas al método `value()` por acceso directo a la propiedad `$value` en todas las implementaciones y pruebas relevantes.
    * (refactor) Se ha adaptado la reflexión de las clases `AbstractEntity` y `AbstractDataTransferObject` al cambio previo de hacer público la propiedad `$value` de los Value Objects:
      * Se ha dejado de usar el método `value()` para acceder a los valores de los Value Objects en la reflexión (en los métodos `props()` y `computedProps()`).
      * Ahora siempre se usa directamente la propiedad `$value`.
      * Como en las entidades solo puede haber VOs o Enums, esto implica que ya no hace falta tener un `propsMethod` en la reflexión de las `props()` de la clase `AbstractEntity`.
      * (fix-noError) Ahora ya no se le pasa el `$value` como argumento al llamar al `$method` en el método `props()` de la clase `AbstractDataTransferObject`.
* (refactor) Renombrar y ordenar keys `propsIsEnum` a `isEnum` durante la reflexion de las clases `AbstractDataTransferObject` y `AbstractEntity`.

### Fixed

* (fix) <u>**!!!**</u> Recuperar el comportamiento del `ExceptionHandler` que se perdió al añadir la constante `SHOULD_RENDER_TRACE`.
* (fix) tests: Se ha movido el test `test_create_entity_without_id()` a la nueva clase `BlogEntitiesTest` en la carpeta de `Feature`, ya que como el `AbstractId` accede a la configuración de Laravel, la necesita tener cargada por lo que no puede ser un test unitario.

## [v0.37.1-beta.1](https://github.com/kalel1500/kalion/compare/v0.37.1-beta.0...v0.37.1-beta.1) - 2025-10-28

### Changed

* (refactor-format) Se ha formateado el codigo de todos los archivos de la carpeta `src`
* (fix) Se ha eliminado el import de una clase que ya no existe.

## [v0.37.1-beta.0](https://github.com/kalel1500/kalion/compare/v0.37.0-beta.0...v0.37.1-beta.0) - 2025-10-28

### Changed

* (refactor) Se han eliminado los tipos de retorno `T` de los métodos `toNull()` y `toNotNull()` de la clase `AbstractValueObject`
* Se ha mejorado el método `doAssertItemType()` (antiguo `validateItem()`) de la clase `AbstractCollectionBase`:
  * Se ha mejorado el mensaje de error que se lanza cuando el tipo no coincide (usando el `debug_backtrace()` para obtener de donde se llama el método).
  * (refactor) Se ha mejorado el codigo usando el `get_debug_type()` para obtener la clase sin necesidad de comprobar si es un objeto.
* Nueva funcionalidad para poder extender la validacion de tipos de las colecciones sobreescribiendo el método `assertResolvedItemType()`:
  * Se ha renombrado el método `validateItems()` a `assertItemsTypeResolved()`.
  * Se ha renombrado el método `validateItem()` a `assertItemTypeResolved()`.
  * Se ha creado el nuevo `assertItemType()` que recibe `$expectedType` como segundo parametro.
  * Se ha creado el nuevo `doAssertItemType()` que ahora es el que tiene la logica y los otros dos lo llaman a él.

### Removed

* (warn) Se ha eliminado la clase `MyExportStyles` que servía como helper para usar el paquete `maatwebsite/excel`
* (warn) Se ha eliminado el método `toArrayExport()` de la clase `AbstractCollectionEntity`. También se ha eliminado la interfaz `Exportable`

## [v0.37.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.36.0-beta.0...v0.37.0-beta.0) - 2025-10-22

### Changed

* startCommand: Se han movido los tipos de TS a `src/shared/_types`
* startCommand: Se ha añadido el alias `@` en los imports de los archivos de TS de los `stubs`
* Se han actualizado varias dependencias de NPM: 
  * `@tailwindcss/vite` => `^4.1.15`
  * `laravel-vite-plugin` => `^2.0.0`
  * `tailwindcss` => `^4.1.15`
  * `typescript` => `^5.9.3`
  * `vite` => `^7.0.4`
  * `@kalel1500/kalion-js` => `^0.10.0-beta.0`
* (breaking) Se han realizado varios cambios en los archivos del comando `kalion:start`:
  * Actualizar variable de entorno `APP_URL` del `.env.save.local`
  * Se ha eliminado la clase `TagTypeService` y se ha movido la lógica al `GetViewDataTagsUseCase`
  * Se ha sacado la clase `AppLayoutData` de la carpeta `Repository`
  * Actualizar instalacion Laravel 12
  * Actualizar versiones manuales de las dependencias en el `StartCommandService`
* (docs) Nuevo archivo `starter-template.md` con la información que hay en el repositorio `laravel-starter-template`
* Se ha añadido el campo `id` en la información del usuario y se pasa al componente `user-info.blade.php`
* (breaking) Se ha rehecho el sistema de comprobación del ENV:
  * Se ha renombrado la clase `Env` a `EnvVo`.
  * Se ha eliminado el método `from` (ya que era confuso porque si no recibía valor se obtenía de la config).
  * Se ha renombrado el método `isTest()` a `isTesting()`.
  * Se han creado 6 nuevos helpers para consultar el entorno (estos helpers ya tienen a logica del entorno real en los tests):
    * `get_environment()`
    * `env_isTesting()`
    * `env_isLocal()`
    * `env_isPre()`
    * `env_isProd()`
* Nuevo test `test_create_entity_without_id()` para validar que se puede crear una entidad sin pasarle el campo `id` usando el método `fromArray()`
* (breaking) Se ha renombrado el método `new()` de la clase `AbstractValueObject` a `from()`.
* (breaking) Se ha renombrado el método `from()` de la clase `AbstractId` a `resolve()`
* (breaking) Se ha renombrado el método `from()` de la clase `AbstractDateVo` a `parse()`
* (breaking) Se han eliminado los Value Objects especificos de las Entidades (los que tenian el prefijo `Model`). Ahora en las entidades se usan los Value Objects primitivos. Los `ids` que solo existian en los modelos se han trasladado a los primitivos.

## [v0.36.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.35.1-beta.0...v0.36.0-beta.0) - 2025-10-22

### Changed

* (breaking) Se ha rehecho por completo la clase `AbstractJsonVo`:
  * (refactor) Se ha renombrado la propiedad `$allowStringInformatable` de la clase `AbstractJsonVo` a `$allowInvalidJson`.
  * (refactor) Se han renombrado las siguientes propiedades de los valores:
    * `$arrayValue` => `$valueArray`
    * `$objectValue` => `$valueObject`
    * `$encodedValue` => `$valueString`
  * (fix) Se han arreglado dos errores en el método `setValues()`.
  * (fix) Se ha mejorado la gestion de los errores en el metodo `setValues()` de la clase `AbstractJsonVo` usando el `json_last_error()` y moviendo la validacion al final del método. De esta manera no solo se valida cuando el valor recibido es un string sino también cuando es un array.
  * Se han eliminado los modificadores de la clase AbstractJsonVo, ya que no hace falta sobreescribir el valor:
    * `toArray()`
    * `toObject()`
    * `encode()`
  * Se han eliminado los métodos `isNullStrict()` y `isEmptyStrict()`, ya que son redundantes.
  * Se ha eliminado el método `valueEncoded`, ya que basta con el `value` porque el $value siempre será igual al `valueString`. También se han renombrado los métodos `valueArray` y `valueObj` a `decodeAssoc` y `decodeObj` respectivamente.
  * Se han renombrado la propiedad y el método `failAtFormat` a `invalidJson`.
  * Ahora la propiedad `$value` siempre tendra el valor del `valueString`, en vez de guardar lo que recibe. De esta forma el comportamiento es más predecible. Por este motivo se ha eliminado el método `valueEncoded()`, ya que ahora basta con el `value`.
  * Para permitir un json inválido ya no se usa la propiedad `$allowInvalidJson` (eliminada). Ahora el constructor recibe un segundo parametro `$try`. De esta forma con la misma clase se pueden tener jsons invalidos.
  * Como ya no hacen falta otras clases para tener jsons estrictos, se han eliminado las siguientes clases:
    * `JsonStrictVo`
    * `JsonStrictNullVo`
    * `ModelJsonStrictVo`
    * `ModelJsonStrictNullVo`
  * Se ha creado el nuevo método estatico `tryFrom` para crear una instancia con el parametro `$try` a `true`.
  * Se ha eliminado el `early return` `empty($value)` del método `setValues()` para que se intente asignar el valor vacio y si es un string se lance un error y si es un array o un objeto se cree el json.
* (breaking) Se ha eliminado el modificador `static` de los métodos del `TabulatorRepository` para poder usar la interfaz para inyectarlo en vez de tener que usar directamente la implementacion `EloquentTabulatorRepository`.
* Se ha mejorado el sistema para comprobar procesos (`ChekProcess`):
  * Se ha añadido el argumento `$processName` al constructor del evento `ProcessStatusChecked` y ahora se pasa el parametro al array del `broadcastWith()` para poder distinguir el evento en el front.
  * (refactor) Se ha movido la logica del método `isRunning()` de la clase `ProcessChecker` al nuevo método privado `checkSystemFor()` y llamarlo desde el `isRunning()`.
  * (breaking) Ahora los métodos `isRunning()` y `assert()` de la clase `ProcessChecker` reciben directamente el enum `CheckableProcessVo` en vez de un string en el parametro `$processName`.
    * Ahora se pasa una instancia de `CheckableProcessVo` al `ProcessChecker::isRunning()` en el comando `ProcessCheck` (`kalion:process-check`).
  * Se ha añadido la funcionalidad de Cache en la clase `ProcessChecker`:
    * Se han creado las nuevas clases `Domain\Objects\ValueObjects\Parameters\ProcessStatusKeysVo` y `Infrastructure\Services\ProcessStatus` para guardar en cache el estado de los procesos.
    * Nueva propiedad privada `$cacheStatus` para guardar si esta o no activada la cache. Esta variable por defecto lee el valor de la configuración (`process.status_should_use_cache`).
    * Nuevos métodos `withCache()` y `withoutCache()` para poder modificar la variable `$cacheStatus`.
    * Se ha modificado el `isRunning()` para llamar al `ProcessStatus::update()` si la cache esta activada.
    * Se ha mejorado el mensaje de error que se lanza en el `catch` del método `checkSystemFor` de la clase `ProcessChecker`.
    * (breaking) Se han renombrado los métodos `checkQueue()` y `checkReverb()` a `isRunningQueue()` y `isRunningReverb()` respectivamente.
    * Nuevos métodos en la clase ProcessChecker:
      * `tryIsRunning`
      * `tryIsRunningQueue`
      * `tryIsRunningReverb`
* Nuevo sistema para permitir que los enums puedan ser `nullables` (internamente tienen un valor null pero no se transforma en el `toArray()`):
  * Nueva constante ENUM_NULL_VALUE en la clase `Kalion`.
  * Nuevo trait `Nullable` con los métodos `isNull()` e `isNotNull()` y la constante `NULL_VALUE`.
  * Reflexion modificada en las clases `AbstractEntity` y `AbstractDataTransferObject` para hacer que cuando las propiedades enum sean `null` se instancien con el valor `Kalion::ENUM_NULL_VALUE (k_null)` y devuelvan `null` (para que no se guarde ese valor en BD).
* Se ha modificado el `pluck()` de las colecciones (en la clase `AbstractCollectionBase`):
  * (breaking) Se ha eliminado el método `pluckValue()` y ahora el `pluck()` vuelve a limpiar los valores. También se ha eliminado el método interno `doPluck`.
  * (breaking) Se ha modificado el método `pluck()` para que internamente use el `pluck` de Laravel. Nota: Al usar el `toArray()` en vez de calcular cada valor manualmente ahora solo se pueden indicar valores que devuelva el `toArray()`. Es decir, propiedades, relaciones y métodos computed pero no otros métodos o propiedades privadas.
  * Nota: Se mantiene el sistema para heredar las relaciones siempre que el valor recibido no use la notacion dot.
  * (tests) Se han adaptado los test al nuevo `pluck`.
* Nuevo contexto `addAlways` en el atributo `Computed` para añadir siempre ese método al `toArray()`:
  * (refactor) Se ha extraido lógica del verificado del contexto del método `computedProps` al nuevo método privado `contextMatch()` en la clase `AbstractEntity`.
  * Nueva constante `AS_ATTRIBUTE` en el atributo `Computed` para guardar el contexto `addAlways`.
  * Ahora el método `contextMatch()` comprueba si el atributo `Computed` tiene el contexto `addAlways` usando la constante `Computed::AS_ATTRIBUTE` y en ese caso devuelve `true`.
* Se han mejorado las el método `KalionReflectionException::failedToHydrateUsingFromArray()`:
  * Se ha añadido el parámetro `$errorMessage` para dar más información del error.
  * Se ha modificado para que el parámetro `$value` sea el valor en vez del tipo y calcular el `$type` dentro.
* (refactor) Se ha ordenado el codigo de `ExceptionHandler::getUsingCallback()` para mejorar la lectura.
* Se ha añadido la posibilidad de configurar el renderizado de las excepciones HTTP, ya que antes, excepto `AbortException`, todas devolvian la vista custom aunque el debug sea true:
  * Se ha creado la nueva constante `SHOULD_RENDER_TRACE = false` en la clase `KalionHttpException`.
  * Se ha modificado la lógica del `ExceptionHandler::getUsingCallback()`. En vez de renderizar la vista de error en todas las excepciones HTTP menos en la `AbortException` ahora se comprueba que el valor de `SHOULD_RENDER_TRACE` sea `false` para renderizar la vista de error.
  * Se ha añadido la constante `SHOULD_RENDER_TRACE = true` en la clase `AbortException`.
* Se ha añadido un bloque de `JS` en la layout `pages/exceptions/minimal.blade.php` para añadir la clase `dark` al html si las preferencias del sistema están marcadas como `dark`.
* Ahora el método `toArray()` de la clase `AbstractCollectionBase` siempre llama al método `toArray()` de cada `$item`. Antes, cuando se le llamaba desde algún otro metodo de la clase, se usaba el `toMakeArray()`:
  * Se ha movido la logica del `toArray()` al nuevo metodo privado `buildArray()` que recibe el parametro `$forMakeArray` y se usa este parámetro en vez del `$fromThisClass` para llamar al `toMakeArray()` del `$item`.
  * El método `toArray()` ahora llama al `buildArray()` pasandole el parámetro `false`.
  * Nuevo método `toArrayMake()` que llama al `buildArray()` pasandole el parámetro `true`.
  * Se han modificado los métodos de la clase que llaman al `toStatic()` para usar el `toArrayMake()` en vez del `toArray()`.
* (breaking) Interfaz `MakeParamsArrayable` renombrada a `MakeArrayable`.
* (breaking) Método `toMakeParams()` de la interfaz `MakeParamsArrayable` renombrado a `toMakeArray()`.
* Se han añadido nuevos tests en la clase `ObjectsTest` para probar los métodos de las colecciones.
* (breaking) Se han modificado varios métodos de la clase `AbstractCollectionBase`, para mantener las keys asociativas en la colección devuelta (eliminado la llamada al método `values()`):
  * `filter`
  * `flatten`
  * `sort`
  * `sortBy`
  * `sortDesc`
  * `take`
  * `unique`
  * `where`
  * `whereIn`
  * `whereNotIn`

### Fixed

* (fix) Se ha prevenido el error en los helpers `legacy_json_to_array()` y `legacy_json_to_object()` cuando el valor recibido no se puede convertir a JSON. En ese caso ahora devuelven null.
* (fix) Adaptar a `Laravel 12.32.0`: Se ha movido el método `removeProviderFromBootstrapFile()` de la clase `KalionServiceProvider` a la clase `StartCommandService`, para evitar conflictos con el ServiceProvider de Laravel, ya que a partir de la version `12.32.0` han añadido el mismo metodo.
* (fix) Se ha corregido el nombre del evento `ProcessStatusChecked` en el return del método `broadcastAs()`.
* (fix) Se ha eliminado el tipado (`string`) del parametro `$value` en el método `KalionReflectionException::failedToHydrateUsingFromArray()` porque puede recibir `null`.

## [v0.35.1-beta.0](https://github.com/kalel1500/kalion/compare/v0.35.0-beta.0...v0.35.1-beta.0) - 2025-09-29

### Changed

* Se han modificado los tests:
  * Nuevos tests `test_dto_to_array_with_null_values()` y `test_dto_from_array_with_null_values()` en la clase `BlogRelationsTest`.
  * Se han movido los tests de los DTOs de la clase `Tests\Feature\BlogRelationsTest` a la clase `Tests\Unit\ObjectsTest`.
  * Se ha añadido el contexto `InferenceProblem` con nuevas clases para probar el problema de inferencia de tipos de PhpStorm.
* Se ha simplificado el DTO `CookiePreferencesDto`:
  * Se ha eliminado el valor por defecto del campo `theme` en el método `make()`.
  * En su lugar se ha añadido en la clase `Cookie` al instanciar el DTO (se usa el nuevo método `getDefault()` del enum `ThemeVo`).
  * (refactor) Se ha eliminado el método `make()` de la clase `CookiePreferencesDto`, ya que al no tener ningun dato por defecto ahora se puede usar la reflexión.
* (warn) Se ha marcado varias clases `@internal` con DocBlock:
  * `CookiePreferencesDto`
  * `ArrayTabulatorFiltersVo`
  * `CheckableProcessVo`
  * `Env`
  * `JsonMethodVo`
  * `StatusPluckFieldVo`
  * `StatusPluckKeyVo`
  * `ThemeVo`
* (warn) Se ha cambiado la clase `ThemeVo` de un `AbstractEnumVo` a un `enum` nativo de PHP. Se ha reemplazado el `->value()` por `->value` en los lugares donde se lee el valor.
* (warn) Se han hecho públicas las propiedades de la clase `CookiePreferencesDto` y se han eliminado los `getters` y `setters`. Se han eliminado los `()` de los lugares donde se leen las propiedades.
* Se ha mejorado la gestion de los Errores en la reflexion de las clases `AbstractEntity` y `AbstractDataTransferObject`:
  * Se ha mejorado el mensaje de error que devuelve la clase `AbstractEntity` cuando hay un fallo al instanciar la clase de uno de sus parametros.
  * Se ha envuelto el `match` del `$value` de la clase `AbstractDataTransferObject` para devolver un error más claro cuando hay un fallo al instanciar la clase de uno de sus parametros.
* Ahora los `DTOs` pueden tener propiedades con `UnionTypes`. De esta forma en una clase padre se pueden definir propiedades con varios tipos.
* Se ha añadido el valor por defecto `0` a la propiedad `level` del componente `<x-kal::sidebar.item />`. Esto mejora la usabilidad y simplifica el uso manual del componente permitiendo que sea opcional.
* stubs: Se han actualizado los archivos segun la instalación de Laravel 12.

### Fixed

* (fix) Ahora se devuelve `null` en el método `fromArray()` de las clases `AbstractEntity` y `AbstractDataTransferObject` si se recibe un `array` vacio.
* (fix) Se ha arreglado un error en el método `fromArray()` de `entidades` y `DTOs` si alguna de las propiedades es `nullable` y se le pasa un `null`. Ahora se guarda el parametro `allowsNull` en el `$meta` de la Reflexion y en el caso de que un parametro sea `nullable` y venga a `null` ya no se intenta instanciar la clase.
* (fix) Se ha arreglado un error en el método `toArray()` de `entidades` y `DTOs` si alguna de las propiedades es `nullable`. Se ha añadido el `null-safe operator` en el `match` del `$value` en los métodos `props()` de las clases `AbstractEntity` y `AbstractDataTransferObject`.
* (fix) Se ha arreglado un error del comando `kalion:start`: Ahora se obtiene el `DependencyServiceProvider` de la carpeta `examples`, en el método `stubsCopyFile_DependencyServiceProvider()` ya que se movio y ya no existe en la carpeta `base`.

## [v0.35.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.34.0-beta.1...v0.35.0-beta.0) - 2025-09-23

### Changed

* Se han realizado varias modificaciones en la clase `AbstractEntity`:
  * (refactor) Se ha optimizado el método `computedProps()` moviendo la comprobación de la instancia de las propiedades calculadas dentro de la `cache` para no recalcularlo cada vez.
  * (refactor) Se ha optimizado el método `getConstructorTypes()` usando variables para no repetir la función `is_a()`.
  * (refactor) Se ha eliminado la lógica redundante en el método `getConstructorTypes()` de la clase `AbstractEntity`.
  * (refactor) Se han optimizado los métodos `getConstructorTypes()`, `make()` y `props()` para acceder al valor dinámicamente (usando `$class::$method($value)` y `$value->{$method}($value)` en vez de definir cada metodo en el `match`).
  * Ahora se permite recibir una instancia de `AbstractValueObject` o `BackedEnum` en el `(array)$data` del método `fromArray()`.
  * Ahora en el método `getConstructorTypes()` se comprueba si el tipo de algúna propiedad es de una clase que no tenemos contemplada y en ese caso se lanza una excepción.
  * Se ha renombrado el método `getConstructorTypes()` a `resolveConstructorParams()`.
  * (refactor) Se ha eliminado el parametro `$className` del método `resolveConstructorParams()` y ahora se obtiene dentro del propio método con `$className = static::class`.
  * Se ha mejorado la gestión del error en el método `make()` cuando alguno de los parámetros de la entidad no existe en el `(array)$data`. Ahora se proporciona un mensaje de error más descriptivo para facilitar la depuración.
  * (comments) Se ha eliminado el `@throws` de del método `resolveConstructorParams()` y de los que lo llaman.
  * (refactor) Se ha simplificado el código del método `toArray()`:
    * Ahora el `$defaultIsFull` se obtiene directamente de la `config` en vez de llamar al método `getInfoFromRelationWithFlag()` pasandole una relacion falsa para sacar el flag.
    * Se ha eliminado la variable innecesaria `$relationData`.
* Se han realizado varias modificaciones en la clase `AbstractDataTransferObject`:
  * (refactor) Se ha renombrado el método privado `toArrayVisible()` a `props()`.
  * (refactor) Se ha eliminado el método privado `getValue()` y movido la lógica dentro del método `props()`.
  * (breaking) Ahora el método `toObject()` llama al método `toArray()` en vez de al `props()` (antiguo `toArrayVisible()`) para mantener la coherencia con los demás métodos.
  * Se ha modificado la visibilidad del método `props()` de `private` a `protected` para poder sobreescribirlo.
  * (refactor) Se han renombrado algunas variables y ordenado algunas comprobaciones en el método `getConstructorParams()`.
  * Se ha modificado el método `getConstructorParams()` para permitir que las propiedades de los `DTOs` no tengan un tipo definido.
  * Se ha optimizado el método `make()` moviendo la lógica de la obtención del método a la `cache` en el método `getConstructorParams()`.
  * Ahora en el método `getConstructorParams()` se comprueba si el tipo de las propiedades de la clase es de una clase que no tenemos contemplada y en ese caso se lanza una excepción.
  * Se ha renombrado el método `getConstructorParams()` a `resolveConstructorParams()`.
  * (refactor) Se ha mejorado la lógica del método `resolveConstructorParams()`, separando los bucles de los parametros en los dos nuevos métodos privados `getParamType()` y `getParamMeta()`.
  * Ahora en el método `resolveConstructorParams()` se guardan dos arrays: uno con los parámetros del `make` y otro con los del `props` (ya que es posible que no coincidan siempre). De esta forma ahora se permite que las propiedades de un `DTO` y los argumentos del constructor no concidan.
  * Ahora el método `props()` usa la reflexión cacheada en lugar de `json_encode/json_decode` para generar arrays. Este cambio mejora el rendimiento y la claridad, pero podría afectar ligeramente el formato de salida en algunos casos edge. Si la reflexion está deshabilitada se sigue usando la version anterior. También se ha eliminado la comprobación de si es un `Vo` para acceder al `value()` (cuando la reflexion está deshabilitada) porque ahora implementan la interfaz `JsonSerializable`.
  * Se ha renombrado el método `isReflectionDisabled()` a `reflectionDisabledData()`.
  * Se ha modificado el método `reflectionDisabledData()` para que en vez de devolver `bool`, devuelva un array con los campos `isDisabled` y `useJsonSerialization`.
  * Se ha modificado el método `props()` para que solo use el `json_encode_decode()` si la propiedad `useJsonSerialization` es `true`. De lo contrario lanzar una excepción.
* Se han realizado varias modificaciones en la clase `AbstractCollectionDto`:
  * (breaking) Se ha implementado la interfaz `MakeParamsArrayable`.
  * (refactor) Se ha añadido el tipo `AbstractDataTransferObject` en el callback del `array_map()` dentro del método `toMakeParams()`.
  * Se ha eliminado la comprobación de la instancia `BackedEnum` en el método `fromArray()` ya que todos los valores deben ser DTOs.
* Se ha añadido la propiedad `$useJsonSerialization` en el atributo `DisableReflection`.
* Se ha implementado la interfaz `JsonSerializable` en las clases `AbstractValueObject` y `AbstractDataTransferObject`.
* Se ha extendido la interfaz `Relatable` con la interfaz `ArrayConvertible`.
* Se ha añadido el método `fromArray()` a la interfaz `ArrayConvertible`.
* Se ha igualado el método `fromArray()` en todas las clases donde está definido, añadiendo el docblock y tipando el argumento `$data` y el `returnType`.
* (breaking) Se han renombrado los siguientes helpers:
  * `object_to_array()` &rarr; `legacy_json_to_array()`
  * `array_to_object()` &rarr; `legacy_json_to_object()`
  * `obj_clone()` &rarr; `legacy_deep_clone()`
* (breaking) Se ha renombrado la excepcion `ReflectionException` a `KalionReflectionException`
* (breaking) Se ha renombrado la interfaz `Arrayable` a `ArrayConvertible`.
* (breaking) Se ha renombrado la interfaz `BuildArrayable` a `MakeParamsArrayable` y su método `toArrayForBuild()` a `toMakeParams()`.

### Fixed

(fix) Se ha añadido el valor por defecto (`false`) a la propiedad `$isPaginate` de la clase `AbstractCollectionEntity` para prevenir el error cuando se instancia una colección de entidades usando el constructor.

## [v0.34.0-beta.1](https://github.com/kalel1500/kalion/compare/v0.34.0-beta.0...v0.34.0-beta.1) - 2025-09-17

### Changed

* Refactor interno sin impacto funcional: Se han ordenado los métodos de la clase `AbstractDataTransferObject`

## [v0.34.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.33.1-beta.0...v0.34.0-beta.0) - 2025-09-17

### Added

* Nuevo atributo `DisableReflection`.
* Nuevo enum `JsonMethodVo`.

### Changed

* Se ha realizado modificaciones en el test `test_dto_pluck_with_backed_enum()`:
  * La primera comprobación del `enum` no devuelve el `string` sino el propio `enum`.
  * Se ha añadido una nueva comprobación para el método `pluckValue()`.
* Se han realizado varias modificaciones en la clase `AbstractCollectionBase`:
  * (refactor) Se ha movido la lógica del método `pluck()` de al nuevo método privado `doPluck()` para poder usarlo varias veces sin duplicar el código.
  * Se ha añadido el parámetro `$clean` al método `doPluck()` para poder indicar cuando limpiar o no el valor. 
  * (breaking) Ahora el método `pluck()` llama al `doPluck()` con al parámetro `$clean` a `false` por lo que ya no limpiará los valores. 
  * Se ha añadido nuevo método `pluckValue()` que si limpia los valores.
  * Se ha añadido comprobación de la instancia `BackedEnum` en la función anónima `$clearItemValue` dentro del `doPluck()`. Ahora el `pluckValue()` también limpiará los enums.
* Se han realizado varias modificaciones en la clase `AbstractDataTransferObject`:
  * (breaking) Se ha eliminado la propiedad estática `REFLECTION_ACTIVE` y ahora se usa la reflexion en su lugar (leyendo el nuevo atributo `DisableReflection`). Al contrario que antes, ahora por defecto está activada y se desactiva con el atributo.
  * (refactor) Se ha extraído la lógica de la cache del método `make()` al nuevo método privado `getConstructorParams()`.
  * Se han eliminado los métodos `make()` de los DTOs que no lo necesitan.
* (refactor) Se ha mejorado el código del método `getInfoFromRelationWithFlag()` del trit `ParsesRelationFlags` para una mejor comprensión.
* Se ha aumentado el `timeout` del `ProcessChecker` de 5 a 30 segundos.
* Se han realizado varias modificaciones en la clase `AbstractEntity`:
  * Ahora los métodos computados pueden devolver clases (`BackedEnum`, `AbstractJsonVo`, `AbstractValueObject`, `Arrayable`).
  * Ahora el método `props()` obtiene los parámetros del constructor en vez de las propiedades públicas. De esta forma se permite que se definan otras propiedades públicas en las entidades.
  * (refactor) Se ha extraído la lógica de la cache del método `make()` al nuevo método privado `getConstructorTypes()`.
  * (refactor) Se ha renombrado la propiedad privada `$makeCache` a `$constructCache`.
  * (refactor) Se ha eliminado la lógica de la cache del método `props()` y ahora se usa el método `getConstructorTypes()`.
  * (refactor) Se ha movido la lógica para obtener el `$value` de los métodos `props()` y `make()` al método `getConstructorTypes()`. Ahora se usa la función `is_a()` para comprobar la clase en vez del `method_exists()`.
* (breaking) Se ha modificado el atributo `Computed` para que en vez de recibir un array desestructurado, reciba los parámetros `$contexts` y `$addOnFull`. NOTA: Ahora cuando se pasa un contexto al atributo, este atributo por defecto no se añadirá en el `toArray()` aunque el `isFull` sea `true` a no ser que se indique el segundo parámetro del atributo `$addOnFull` a `true`.

## [v0.33.1-beta.0](https://github.com/kalel1500/kalion/compare/v0.33.0-beta.0...v0.33.1-beta.0) - 2025-09-16

### Added

* Nuevo helper `arr_is_assoc()`

### Changed

* Se ha modificado el método `make()` de la clase `AbstractDataTransferObject` para permitir que el método `fromArray()` reciba un array no asociativo (esto incluye el `fromArray()` de las colecciones de DTOs).
* Tests:
  * Nuevos tests `test_dto_pluck_with_backed_enum()` y `test_dto_pluck_field_only_in_to_array()` para probar que el pluck funciona con campos `enum` y con campos que solo existen en el método `toArray()`
  * (refactor) Ahora se usa el atributo `#[DataProvider('getPosts')]` en el test `test_post_relations()` para recibir los posts en vez de llamar al `useCase` en el test
  * (refactor) Se han sacado las validaciones del test `test_post_pluck()` fuera del `GetPostDataUseCase::getPluckData()`
* Se ha eliminado la reflexion en el método `pluck()` de la clase `AbstractCollectionBase`, ya que es innecesaria porque puede usar la función `property_exists()`. Ahora ya no se comprueba que la propiedad sea public.
* (refactor) Se han mejorado los nombres de métodos y variables de la clase `AbstractEntity`
  * Renombrar variables y métodos privados usados en el método `with()` de la clase `AbstractEntity`
  * Mejorar método `setDeepRelations()` de la clase `AbstractEntity` guardando en la variable `$relationItem` el valor `$this->relations[$relation]`
  * Mejorar método `setDeepRelations()` de la clase `AbstractEntity` renombrando la variable del foreach de `$item` a `$entity`

### Fixed

* (fix) Se han corregido varios errores del método `pluck()` de la clase `AbstractCollectionBase`:
  * Ahora se comprueba si la variable `$collectionItem` es una instancia de `BuildArrayable` antes de llamar al método `toArrayForBuild()`. Si no, devuelve `null`.
  * Ahora se comprueba si la variable `$collectionItem` es una instancia de `Arrayable` y en ese caso se llama al método `toArray()`.
  * Ahora se comprueba si el campo existe dentro del `toArrayForBuild()`. Si no existe se intenta sacar del método `toArray()`.
  * Ahora se comprueba que el valor de `$this->with` no sea null antes de intentar hacer el pluck de la relación.

## [v0.33.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.32.1-beta.1...v0.33.0-beta.0) - 2025-09-11

### Added

* Nueva interfaz `Authentication` para la clase `AuthenticationService`.

### Changed

* (breaking) Se ha añadido el prefijo `thehouseofel.kalion.` a todos los alias de las Facades para evitar conflictos con otros paquetes. Nota: Si accedías a los servicios mediante alguno de los siguientes alias, deberás renombrarlos: 
  * `redirectAfterLogin`  &rarr;  `thehouseofel.kalion.redirectAfterLogin`
  * `redirectDefaultPath` &rarr;  `thehouseofel.kalion.redirectDefaultPath`
  * `processChecker`      &rarr;  `thehouseofel.kalion.processChecker`
* (refactor) Se han ordenado los métodos de la clase `KalionServiceProvider`
* (refactor) Ahora la Facade `Auth` se resuelve directamente contra el nuevo contrato `Authentication::class`. Nota: el alias de contenedor `authManager` ha sido eliminado. Si accedías al servicio mediante app(`authManager`), deberás usar `app(Authentication::class)`.
* Se ha eliminado la propiedad `final` de la clase `CurrentUserService` para hacerla heredable. También se ha modificado el `singleton` para apuntar a la configuración `kalion.auth.services.current_user` y por último se ha creado la variable de entorno `KALION_AUTH_SERVICE_CURRENT_USER` para poder definirla desde el `.env`
* (refactor) Ahora la Facade `LayoutData` se resuelve directamente contra el contrato `Thehouseofel\Kalion\Domain\Services\Contracts\LayoutData::class`. Nota: el alias de contenedor `layoutData` ha sido eliminado. Si accedías al servicio mediante app(`layoutData`), deberás usar `app(LayoutData::class)`.
* (refactor) Se ha mejorado el método `userEntity` de la clase `CurrentUserService` usando variables locales y añadiendo documentación para tipar la variable `$entityClass`
* (refactor) Se ha renombrado el método `entity()` de `CurrentUser` a `userEntity()`
* (breaking) Se han movido y renombrado los Atributos, Interfaces, Traits y otras clases:
  * Atributos:
    * `Domain/Attributes/CollectionOf.php` &rarr; `Domain/Objects/Collections/Attributes/CollectionOf.php`
    * `Domain/Attributes/Computed.php`     &rarr; `Domain/Objects/Entities/Attributes/CollectionOf.php`
    * `Domain/Attributes/RelationOf.php`   &rarr; `Domain/Objects/Entities/Attributes/CollectionOf.php`
  * Traits:
    * `Domain/Traits/HasIds.php`                                &rarr; `Domain/Concerns/Enums/HasIds.php`
    * `Domain/Traits/HasTranslations.php`                       &rarr; `Domain/Concerns/Enums/HasTranslations.php`
    * `Domain/Traits/ParsesRelationFlags.php`                   &rarr; `Domain/Concerns/Relations/ParsesRelationFlags.php`
    * `Domain/Traits/CountMethods.php`                          &rarr; `Domain/Concerns/CountMethods.php`
    * `Domain/Traits/Instantiable.php`                          &rarr; `Domain/Concerns/Instantiable.php`
    * `Domain/Traits/KalionAssertions.php`                      &rarr; `Domain/Concerns/KalionAssertions.php`
    * `Domain/Traits/Singelton.php`                             &rarr; `Domain/Concerns/Singelton.php`
    * `Domain/Traits/KalionExceptionBehavior.php`               &rarr; `Domain/Exceptions/Concerns/KalionExceptionBehavior.php`
    * `Domain/Traits/EntityHasPermissions.php`                  &rarr; `Domain/Objects/Entities/Concerns/EntityHasPermissions.php`
    * `Domain/Traits/HasGuard.php`                              &rarr; `Domain/Objects/Entities/Concerns/HasGuard.php`
    * `Domain/Traits/ModelHasPermissions.php`                   &rarr; `Infrastructure/Models/Concerns/ModelHasPermissions.php`
    * `Infrastructure/Traits/InteractsWithComposerPackages.php` &rarr; `Infrastructure/Console/Commands/Concerns/InteractsWithComposerPackages.php`
  * Interfaces:
    * `Domain/Contracts/IdentifiableEnum.php`                                      &rarr; `Domain/Contracts/Enums/Identifiable.php`
    * `Domain/Contracts/TranslatableEnum.php`                                      &rarr; `Domain/Contracts/Enums/Translatable.php`
    * `Domain/Contracts/Services/CurrentUserContract.php`                          &rarr; `Infrastructure/Services/Auth/Contracts/CurrentUser.php`
    * `Domain/Contracts/Services/LoginContract.php`                                &rarr; `Infrastructure/Services/Auth/Contracts/Login.php`
    * `Domain/Contracts/Services/PasswordResetContract.php`                        &rarr; `Infrastructure/Services/Auth/Contracts/PasswordReset.php`
    * `Domain/Contracts/Services/RegisterContract.php`                             &rarr; `Infrastructure/Services/Auth/Contracts/Register.php`
    * `Domain/Contracts/KalionExceptionInterface.php`                              &rarr; `Domain/Exceptions/Contracts/KalionExceptionInterface.php`
    * `Domain/Contracts/Relatable.php`                                             &rarr; `Domain/Objects/Collections/Contracts/Relatable.php`
    * `Domain/Contracts/BuildArrayable.php`                                        &rarr; `Domain/Objects/DataObjects/Contracts/BuildArrayable.php`
    * `Domain/Contracts/ExportableEntity.php`                                      &rarr; `Domain/Objects/Entities/Contracts/Exportable.php`
    * `Domain/Contracts/Services/LayoutDataContract.php`                           &rarr; `Domain/Services/Contracts/LayoutData.php`
    * `Domain/Contracts/Repositories/JobRepositoryContract.php`                    &rarr; `Domain/Contracts/Repositories/JobRepository.php`
    * `Domain/Contracts/Repositories/PermissionRepositoryContract.php`             &rarr; `Domain/Contracts/Repositories/PermissionRepository.php`
    * `Domain/Contracts/Repositories/RoleRepositoryContract.php`                   &rarr; `Domain/Contracts/Repositories/RoleRepository.php`
    * `Domain/Contracts/Repositories/StatusRepositoryContract.php`                 &rarr; `Domain/Contracts/Repositories/StatusRepository.php`
    * `Domain/Contracts/Repositories/TabulatorRepositoryContract.php`              &rarr; `Domain/Contracts/Repositories/TabulatorRepository.php`
    * (stubs) `Shared/Domain/Contracts/Repositories/CommentRepositoryContract.php` &rarr; `Domain/Contracts/Repositories/CommentRepository.php`
    * (stubs) `Shared/Domain/Contracts/Repositories/PostRepositoryContract.php`    &rarr; `Domain/Contracts/Repositories/PostRepository.php`
    * (stubs) `Shared/Domain/Contracts/Repositories/TagRepositoryContract.php`     &rarr; `Domain/Contracts/Repositories/TagRepository.php`
    * (stubs) `Shared/Domain/Contracts/Repositories/TagTypeRepositoryContract.php` &rarr; `Domain/Contracts/Repositories/TagTypeRepository.php`
  * Otras clases:
    * `Domain/Services/PermissionParser.php`                                      &rarr; `Domain/Services/Auth/PermissionParser.php`
    * `Domain/Services/Repository/UserAccessChecker.php`                          &rarr; `Domain/Services/Auth/UserAccessChecker.php`
    * `Domain/Services/Repository/LayoutData.php`                                 &rarr; `Domain/Services/BaseLayoutData.php`
    * (stubs) `Shared/Domain/Services/Repository/LayoutData.php`                  &rarr; `Shared/Domain/Services/Repository/AppLayoutData.php`
    * `Infrastructure/Repositories/Eloquent/ApiUserRepository.php`                &rarr; `Infrastructure/Repositories/Eloquent/EloquentApiUserRepository.php`
    * `Infrastructure/Repositories/Eloquent/JobRepository.php`                    &rarr; `Infrastructure/Repositories/Eloquent/EloquentJobRepository.php`
    * `Infrastructure/Repositories/Eloquent/PermissionRepository.php`             &rarr; `Infrastructure/Repositories/Eloquent/EloquentPermissionRepository.php`
    * `Infrastructure/Repositories/Eloquent/RoleRepository.php`                   &rarr; `Infrastructure/Repositories/Eloquent/EloquentRoleRepository.php`
    * `Infrastructure/Repositories/Eloquent/StatusRepository.php`                 &rarr; `Infrastructure/Repositories/Eloquent/EloquentStatusRepository.php`
    * `Infrastructure/Repositories/Eloquent/TabulatorRepository.php`              &rarr; `Infrastructure/Repositories/Eloquent/EloquentTabulatorRepository.php`
    * `Infrastructure/Repositories/Eloquent/UserRepository.php`                   &rarr; `Infrastructure/Repositories/Eloquent/EloquentUserRepository.php`
    * (stubs) `Shared/Infrastructure/Repositories/Eloquent/CommentRepository.php` &rarr; `Shared/Infrastructure/Repositories/Eloquent/EloquentCommentRepository.php`
    * (stubs) `Shared/Infrastructure/Repositories/Eloquent/PostRepository.php`    &rarr; `Shared/Infrastructure/Repositories/Eloquent/EloquentPostRepository.php`
    * (stubs) `Shared/Infrastructure/Repositories/Eloquent/TagRepository.php`     &rarr; `Shared/Infrastructure/Repositories/Eloquent/TagRepository.php`
    * (stubs) `Shared/Infrastructure/Repositories/Eloquent/TagTypeRepository.php` &rarr; `Shared/Infrastructure/Repositories/Eloquent/EloquentTagTypeRepository.php`
    * (stubs) `Shared/Infrastructure/Repositories/Eloquent/UserRepository.php`    &rarr; `Shared/Infrastructure/Repositories/Eloquent/EloquentUserRepository.php`
    * `Infrastructure/Services/Auth/CurrentUser.php`                              &rarr; `Infrastructure/Services/Auth/CurrentUserService.php`
    * `Infrastructure/Services/Auth/Login.php`                                    &rarr; `Infrastructure/Services/Auth/LoginService.php`
    * `Infrastructure/Services/Auth/PasswordReset.php`                            &rarr; `Infrastructure/Services/Auth/PasswordResetService.php`
    * `Infrastructure/Services/Auth/Register.php`                                 &rarr; `Infrastructure/Services/Auth/RegisterService.php`
    * `Infrastructure/Services/Auth/AuthManager.php`                              &rarr; `Infrastructure/Services/Auth/AuthenticationService.php`

### Fixed

* (fix) stubs: Se ha movido el `DependencyServiceProvider` de la carpeta `base` a la carpeta `examples`, ya que solo se usa con los ejemplos

## [v0.32.1-beta.1](https://github.com/kalel1500/kalion/compare/v0.32.1-beta.0...v0.32.1-beta.1) - 2025-09-05

### Changed

* Refactor interno sin impacto funcional: métodos de la clase `AbstractEntity` ordenados

## [v0.32.1-beta.0](https://github.com/kalel1500/kalion/compare/v0.32.0-beta.0...v0.32.1-beta.0) - 2025-09-05

### Added

* Nuevo test `test_post_pluck()` para probar el método `pluck()` de las colecciones con relaciones (usando el nuevo `GetPostDataUseCase`).
* Nueva excepción `ReflectionException`.
* Nuevo helper `is_class_model_id()`.

### Changed

* (refactor) Se ha eliminado propiedad `$withFull` de la clase `AbstractEntity` y guardar las relaciones completas en la propiedad `$with`.
* (refactor) Se han movido los métodos `setWith()` y `setIsFull()` y las propiedades `$with` y `$isFull` de las Colecciones `Relatables` al nuevo trait `HasRelatableOptions` para evitar duplicar código.
* Se han definido los métodos `setWith()`, `setIsFull()` y `fromArray()` en la interfaz `Relatable`.
* Se ha modificado la firma del método `fromArray()` de la clase `AbstractCollectionAny` para igualarla a la de la clase `AbstractCollectionEntity`
* (comments) Se han marcado los métodos `toArrayExport()` y `createFake()` de la clase `AbstractCollectionEntity` con `@experimental` para indicar que pueden ser eliminados o modificados.
* Se ha eliminado la constante `ITEM_TYPE` en la clase `AbstractCollectionAny`.
  * Se ha modificado método `resolveItemType()` de la clase `AbstractCollectionBase` para devolver `null` si la clase instanciada extiende de `AbstractCollectionAny`.
  * Ahora el método `resolveItemType()` puede devolver `null`.
  * Ahora la propiedad `$shouldSkipValidation` de la clase `AbstractCollectionBase` solo depende de si `resolveItemType()` devuelve `null` y no de la instancia de la clase (asi la responsabilidad solo depende del método `resolveItemType()`).
* Se ha cacheado la reflexión en el método `resolveItemType()` de la clase `AbstractCollectionBase`.
* Se han modificado los tests:
  * Métodos `computed` ordenados en las entidades.
  * Nuevo test `test_post_pluck()` para probar el método `pluck()` de las colecciones con relaciones.
  * Organizar el código de la carpeta `Support` por contextos para poder añadir más fácilmente. De momento hay `Blogs` y `Shared`.
  * La carpeta `Models` se ha movido dentro de `Infrastructure`.
  * Clase `RelationsTest` renombrada a `BlogRelationsTest` para indicar que es un test del contexto `Blog`. Se ha sacado de la carpeta `Entities`, ya que por ahora no hace falta.
* Se han cambiado las excepciones de la reflexión del método `make()` de la clase `AbstractDataTransferObject` de `AppException` por el nuevo `ReflectionException`.
* Método `props()` eliminado de todas las entidades, ya que ahora está definido en la clase `AbstractEntity`.
* Método `make()` eliminado de todas las entidades, ya que ahora está definido en la clase `AbstractEntity`.
* Se ha añadido la funcionalidad al método `props()` de la clase `AbstractEntity` usando la reflexion para no tener que crearlo en cada entidad.
* Se ha añadido la funcionalidad al método `make()` de la clase `AbstractEntity` usando la reflexion para no tener que crearlo en cada entidad.

### Fixed

* (fix) Se ha eliminado el parámetro `$isFull` del método `getInfoFromRelationWithFlag()` del trait `ParsesRelationFlags`, ya que en caso de tener dos relaciones concatenadas siendo la primera `full` y la segunda normal, la segunda heredaba el `full` de la primera
* (fix) Se ha arreglado el método `toAny()` de la clase `AbstractCollectionBase`. Ahora se pasan los parámetros `$with` y `$isFull` al `CollectionAny::fromArray()` siempre que la colección actual extienda de `Relatable` aunque `$with` sea `null`
* (fix) Se han arreglado los métodos `toArrayExport()` y `createFake()` de la clase `AbstractCollectionEntity`, ya que seguían usando la constante `ITEM_TYPE` que ya no se define siempre. Ahora se usan la propiedad `$resolvedItemType` el método `resolveItemType()` respectivamente.

## [v0.32.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.31.0-beta.0...v0.32.0-beta.0) - 2025-08-31

### Added

* Se han añadido los primeros tests del paquete:
  * Nuevo `TestCase` base para los tests de integración con migraciones y seeders que se ejecutan solo una vez.
  * Nuevo `phpunit.xml` con la info de los tests y la variable de entorno `FRESH_DATABASE`.
  * Nuevo trait `KalionAssertions` con el método `assertArrayStructure` para comprobar la estructura de un array.
  * Nuevo directorio `tests/Support` con todos los archivos necesarios para realizar los tests.
  * Nuevo test `test_post_relations()` para probar las relaciones de las entidades del post (usando el nuevo `GetPostDataUseCase`).
  * Nuevo `server.php` para poder levantar un servidor en local y hacer pruebas.

### Changed

* (refactor) Se ha eliminado la propiedad `final` de varias clases
* Se ha cacheado toda la reflexión en el método `make()` de la clase `AbstractDataTransferObject` (no solo los parámetros)
* (breaking) Gran cambio en las entidades:
  * Métodos de las entidades renombrados `AbstractEntity`:
    * `toArrayProperties()` -> `props()`
    * `createFromArray()` -> `make()` (también en `AbstractDataTransferObject`)
  * Métodos `fromChild` eliminados de entidades heredables y usar los métodos normales en las hijas. De esta forma cualquier entidad es heredable sin tener que definir los métodos:
    * `createFromChildArray()`
    * `toArrayPropertiesFromChild()`
  * Se ha modificado la visibilidad del método `getRelation()` de `public` a `protected`
  * Se ha movido la gestion del cacheo de las propiedades calculadas a la entidad base para no tener que crear propiedades privadas readonly en cada entidad. Ahora se usa el nuevo método `computed()` dentro del método de cada propiedad pasándole un callback que solo se ejecuta la primera vez qeu se llama al método. El método `computed()` guarda los valores en forma de array en la nueva propiedad `$computed`.
  * Se ha eliminado el método `toArrayCalculatedProps()` (y la necesidad de ir creando varios métodos según las necesidades de cada vista). En su lugar ahora se utiliza el nuevo atributo `#[Computed]` en las propiedades calculadas. Se le pueden pasar argumentos con los nombres que antes se hubieran usado para crear nuevos métodos. Ej: `#[Computed('forDashboard', 'forApi')]`
  * Hacer estáticas las propiedades `$incrementing` y `$primaryKey` en la clase `AbstractEntity`
  * Se ha modificado la visibilidad de la propiedad `$databaseFields` de la clase `AbstractEntity` de `public` a `protected`
* (breaking) Se ha simplificado la gestion de las relaciones en el método `toAny()` de la clase `AbstractCollectionBase` 
  * Eliminada clase `SubRelationDataDto`
  * Eliminada clase `Relation`
  * Parámetro `$pluckField` eliminado del método privado `toAny()` ya que dentro ya no se llama al método `pluck()`
  * Toda la lógica del método `Relation::getNextRelation()` se ha movido dentro del método `AbstractCollectionBase::pluck()`
  * El método `getInfoFromRelationWithFlag()` de la clase `Relation` se ha movido al nuevo trait `ParsesRelationFlags` para poder usarlo tanto en la entidad como en la colección sin tener una clase dedicada
* (refactor) Mejorada la documentación del método `AbstractModelId::from()`
* (refactor) Usar parámetros nombrados al instanciar la clase `PaginationDataDto`
* (breaking) Firma del método `AbstractCollectionEntity::fromArray()` modificada. Se ha eliminado el tipado del parámetro `$data` y el tipado de retorno del método. Se ha añadido la documentación del método con un retorno condicional (con `@template`).
* (refactor) Se ha ampliado la documentación del método `AbstractEntity::fromArray()`

### Removed

* (breaking) Se ha simplificado la gestion de las relaciones
  * Se ha eliminado la clase `SubRelationDataDto`
  * Se ha eliminado la clase `Relation`
* (refactor) Se ha eliminado el método privado `fromData()` y movido el código al método `fromArray()` en la clase `AbstractCollectionEntity`
* (breaking) Se ha eliminado a la funcionalidad `fromEloquent` de las entidades y colecciones por lo que ahora en los repositorios es obligatorio usar el método `::fromArray()`. Se han eliminado los métodos `AbstractCollectionEntity::fromEloquent()` y `AbstractEntity::fromObject()`
* (breaking) Se ha eliminado a la funcionalidad `setRelation` de las entidades por lo que ahora es obligatorio usar el atributo `RelationOf`. Se ha eliminado el método `setRelation()`

### Fixed

* (fix) Prevenir errores en el método `make()` (antiguo `createFromArray`) de la clase `AbstractDataTransferObject` cuando el constructor del DTO usa unión o intersección de tipos
* (fix) Prevenir error si algún método de relación no tiene definido el atributo `#[RelationOf(...)]`

## [v0.31.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.30.0-beta.0...v0.31.0-beta.0) - 2025-08-17

### Added

* (docs) Nuevo archivo `regex.md` para guardar los regex que puedan ser útiles. Pueden servir para hacer los refactors en los proyectos de los cambios de esta versión del paquete.

### Changed

* (refactor) Propiedad `$type` del atributo `CollectionOf` renombrada a `$class`
* (breaking) Se ha cambiado el sufijo `Do` de todas las clases por `Dto`
* (breaking) Clase `AbstractDataObject` renombrada a `AbstractDataTransferObject`
* (breaking) Se han movido todas las clases abstractas de las capetas `Contracts` a las carpetas `Abstracts`
* (breaking) Se ha modificado el prefijo `Contract` de todas las clases por `Abstract`

### Fixed

* (fix) Añadir valor inicial a la propiedad `$relations` de la clase `AbstractEntity` para prevenir un error cuando se intenta acceder a una relación de una entidad sin haber seteado ninguna otra anteriormente

## [v0.30.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.29.2-beta.1...v0.30.0-beta.0) - 2025-08-14

### Added

* Nuevas clases añadidas al rehacer el sistema de comprobación de los servicios de Laravel:
  * Nuevos casos de uso `CheckProcessQueueUseCase` y `CheckProcessReverbUseCase` para obtener el estado de un servicio
  * Nuevo enum `CheckableProcessVo`
  * Nueva clase `ProcessChecker` para calcular si un proceso está activo en el servidor
  * Nueva fachada `ProcessChecker` para poder usar fácilmente los métodos de la clase `ProcessChecker`
* Nueva interfaz `TranslatableEnum` y nuevo trait `HasTranslations` para añadir fácilmente traducciones a los enums
* Nuevos métodos `keys()` y `whereNotIn()` añadidos en la clase `ContractCollectionBase`
* Nueva excepción `EntityRelationException` para gestionar todas las excepciones relacionadas con las relaciones de las entidades
* Nuevo Atributo `RelationOf` para poner en los métodos de las relaciones y asi evitar tener que poner un método `set` para cada relación
* Nueva excepción `KalionException` que extiende de Exception
* Nuevo método `doesntContain()` añadido a la clase `ContractCollectionBase`
* Nuevo método `toArrayForBuild()` añadido a la clase `ContractCollectionDo`

### Changed

* (breaking) Clase `ResponseBasicDo` renombrada a `ResponseCommonDto`
* (breaking) Se ha eliminado la clase abstracta `ContractResponseDefaultDo` y se ha trasladado el código a la clase `ResponseBasicDo`, ya que ahora se puede extender de ella directamente
* Se ha eliminado el modificador `final` de la clase `ResponseBasicDo` para que se pueda extender
* (breaking) Se han cambiado los métodos `emitEvent()` y `emitEventSimple()` de la clase `Broadcast` por `tryBroadcast()` y `annotateResponse()` y ahora cada uno tiene una sola responsabilidad
* (breaking) Se ha rehecho todo el sistema de comprobación de los servicios de Laravel:
  * Traducciones modificadas:
      * `k::service.*` -> `k::process.*`
      * `k::service.websockets.*` -> `k::process.reverb.*`
  * Rutas modificadas:
      * `kalion.ajax.queues.checkService` -> `kalion.ajax.process.broadcastQueueStatus`
      * `kalion.ajax.websockets.checkService` -> `kalion.ajax.process.broadcastReverbStatus`
  * Rutas añadidas:
      * `kalion.ajax.process.checkQueue`
      * `kalion.ajax.process.checkReverb`
  * Controladores `AjaxQueuesController` y `AjaxWebsocketsController` unificados en el `AjaxCheckProcessController` (lógica modificada, ya que ahora se usan los nuevos casos de uso `CheckProcessQueueUseCase` y `CheckProcessReverbUseCase`)
  * Excepción `ServiceException` renombrada a `ProcessException` y ahora extiende de `KalionException` en vez de `KalionRuntimeException`
  * Comando `ServiceCheck` renombrado a `ProcessCheck`. Firma renombrada de `kalion:service-check` a `kalion:process-check`. Lógica rehecha por completo usando el nuevo `ProcessChecker`
  * Eventos `EventCheckQueuesStatus` y `EventCheckWebsocketsStatus` unificados en el `EventCheckQueuesStatus` (nombre del canal cambiado a `process-status`)
  * Servicio `Queue` con el método `check()` eliminado. Ahora se puede llamar usando la Facade `ProcessChecker::assertQueue` en su lugar. Además, ya no guarda el estado en la caché.
* (breaking) Se han renombrado las siguientes clases:
  * la interfaz `EnumWIthIdsContract` -> `IdentifiableEnum`
  * el trait `WithIdsAndToArray` -> `HasIds`
  * el método `values` (de interfaz `EnumWIthIdsContract`) -> `ids`
* Añadido parámetro `$path` al helper `src_path()` para poder pasarle un path para concatenar al src
* Se han realizado cambios en las Colecciones y Entidades:
  * (internal) Se ha modificado el método `setFirstRelation()` para que lea el nuevo atributo `RelationOf` en vez del método `set` al asignar las relaciones
  * (break-command) Se han adaptado todas las entidades para usar el atributo `RelationOf` en vez de usar los métodos set en cada relación (incluyendo los stubs del `kalion:start`)
  * Se ha añadido el comentario `@deprecated` al método `setRelation()` para indicar que se eliminara en un futuro y que se debe usar el atributo `#[RelationOf()]`
  * (refactor) Se han eliminado los métodos `fromRelationData()` de las clases `ContractEntity` y `ContractCollectionEntity` y reemplazarlos por un `match` en el método `setRelation()` de la clase `ContractEntity` para simplificar la lógica
  * Se ha añadido el comentario `@deprecated` en los métodos `fromEloquent()`, `fromObject()` y `createFromObject()` para indicar que se eliminara en un futuro
  * Se ha modificado método `getRelation()` de la clase `ContractEntity` para dejar de recibir el parámetro `$name` y obtener el nombre de la relación del propio nombre del método de la relación. De esta forma ya no es necesario que cada relación de las entidades le pase un parámetro con el mismo valor que el nombre del método.
* (breaking) Se han realizado cambios en las Excepciones:
  * Interfaz `KalionException` renombrada a `KalionExceptionInterface`
  * Hacer que la Interfaz `KalionExceptionInterface` extienda de `Throwable`
  * Hacer que la Excepción `UnexpectedApiResponseException` extienda de la nueva `KalionException` en vez de la `KalionRuntimeException`
  * (breaking) Se ha substituido los usos excepciones eliminadas (`KalionException`, `KalionHttpException`, `KalionLogicException` y `KalionRuntimeException`) por la nueva excepción `EntityRelationException` usando los métodos estáticos para simplificar la gestion de las excepciones de las relaciones. Los nuevos métodos son:
    * `cannotDeleteDueToRelation()` (devuelve un 409)
    * `relationDataNotFound()`
    * `relationNotLoadedInEloquentResult()`
    * `relationNotSetInEntitySetup()`
  * (refactor) Usar parámetros nombrados al llamar al método `initKalionException()` en las excepciones base
  * Se ha añadido el nuevo parámetro `$statusCode` al final de los constructores de las clases `KalionException.php`, `KalionLogicException.php` y `KalionRuntimeException.php` para que una misma excepción pueda tener viarios métodos estáticos con diferentes códigos http.
  * Se han eliminado los modificadores `final` de las excepciones concretas para permitir su extensión desde las aplicaciones
* (breaking) Eliminado método `getWith()` de la clase `ContractEntity` (ya que seguramente el comportamiento del `with` cambie en el futuro)
* (breaking) Se han modificado los métodos de las colecciones para asimilarlos lo más posible a los métodos de eloquent (para evitar posibles futuros errores de compatibilidad):
  * Parámetro `$field` renombrado a `$value` en el método `pluck()` de la clase `ContractCollectionBase`
  * Se ha eliminado el tipado de retorno de los métodos de la clase `ContractCollectionBase`
  * Se ha eliminado el tipado de los parámetros en la clase `ContractCollectionBase`
  * Se han adaptado los métodos `first()`, `implode()` y `last()` de las colecciones para igualar las firmas y el comportamiento con los de Laravel
  * Eliminar tipado (`array`) de la propiedad `$items` de la clase `ContractCollectionBase`

### Removed

* (breaking) La clase `ResponseBasicDo` ha dejado de existir (renombrada)
* (breaking) Se ha eliminado la clase `ContractResponseDefaultDo`
* (breaking) Al rehacer el sistema de comprobación de los servicios de Laravel se han eliminado las siguientes clases:
  * `ServiceException`
  * `ServiceCheck`
  * `EventCheckWebsocketsStatus`
  * `EventCheckQueuesStatus`
  * `AjaxQueuesController`
  * `AjaxWebsocketsController`
  * `Queue`
* (breaking) Se ha eliminado las 4 excepciones de las relaciones de las entidades:
  * `HasRelationException`
  * `NotFoundRelationDataException`
  * `NotFoundRelationDefinitionException`
  * `UnsetRelationException`

### Fixed

* (fix) Usar el helper `object_to_array()` en el método `fromArray()` de la clase `ContractCollectionEntity` para convertir los datos a arrays si el primer item es un objeto
* (fix) Modificar la publicación de las clases de los componentes.
  * Ahora solo se publican las blades, ya que al tener el namespace las clases no se pueden sobreescribir. 
  * Lo que se publica ahora son unas nuevas clases de los componentes (guardadas en los stubs) que extienden de las originales en la ruta `Shared/Infrastructure/View/Vendor/Kal/Components`. 
  * También se ha creado un nuevo `componentNamespace` llamado `kal2` para acceder a estas clases y asi poder sobreescribir las originales.
* (fix) Modificar path de la publicación de las blades de `resources/views/vendor/kalion` a `resources/views/vendor/kal` ya que la carpeta se debe llamar igual que el prefijo
* (fix) Usar el helper `object_to_array()` para convertir el resultado del `->toArray()` de Eloquent a un array profundo cuando `$saveBuilderObject === true` en el método `fromEloquent()` de la clase `ContractCollectionEntity` (de esta forma se puede pasar el resultado de un QueryBuilder en vez de solo los resultados de modelos)

## [v0.29.2-beta.1](https://github.com/kalel1500/kalion/compare/v0.29.2-beta.0...v0.29.2-beta.1) - 2025-07-28

### Changed

* Refactors internos sin impacto funcional: 
  * Métodos `toOriginal()` y `toBase()` renombrados `toStatic()` y `toAny()` en la clase `ContractCollectionBase`
  * Eliminar método `getItemToArray()` (y mover la lógica dentro `toArray()`) en la clase `ContractCollectionBase`
  * Añadido el tipo de retorno `static` en el método `toStatic()`
  * Añadir documentación `PhpDoc` en los métodos de la clase `ContractCollectionBase`

## [v0.29.2-beta.0](https://github.com/kalel1500/kalion/compare/v0.29.1-beta.0...v0.29.2-beta.0) - 2025-07-28

### Added

* Nuevos métodos `toModel()` y `toNotModel()` añadidos a la clase `ContractValueObject` para poder convertir fácilmente las instancias de modelo a base y viceversa
* Se ha añadido el nuevo método `every()` en las colecciones (`ContractCollectionBase`)

### Changed

* stubs: Variables de los archivos `.env` ordenadas
* Se han reemplazado todos los tipos `ContractModelId` de los parámetros `$ids` por el tipo mixto `ModelId|ModelIdNull` en las entidades

## [v0.29.1-beta.0](https://github.com/kalel1500/kalion/compare/v0.29.0-beta.0...v0.29.1-beta.0) - 2025-07-22

### Changed

* (refactor) Se ha reemplazado la constante `ITEM_TYPE` por el atributo `CollectionOf` en todas las colecciones
* (refactor) Métodos ordenados en la clase `ContractCollectionBase`

## [v0.29.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.28.0-beta.0...v0.29.0-beta.0) - 2025-07-22

### Added

* Nuevo atributo `CollectionOf` para añadir a las Colecciones y que no sea necesario definir el constructor y la constante `ITEM_TYPE` en cada colección.

### Changed

* (breaking) Se ha eliminado el `tryCatch` en el método `fromArray()` de la clase `ContractCollectionDo` por lo que ahora si recibe un tipo inesperado devuelve un `TypeError` en vez del `InvalidValueException`
* Se ha eliminado el constructor de todas las colecciones
* Se han modificado los métodos `fromArray()` de las colecciones (`ContractCollectionDo`, `ContractCollectionEntity` y `ContractCollectionVo`):
  * Ahora usan el nuevo método estático `resolveItemType()` para obtener la clase del atributo o de la constante (y de paso no tener que hacer la validación en cada una)
  * Se han añadido las keys recibidas al crear la colección (ya que ahora esta los puede mantener)
  * (breaking) Al crear las clases ahora se les pasa el array completo (sin desempaquetar) por lo que el constructor de las clases finales ya no puede recibir el parámetro asi `__construct(TypeClass ...$items)`
* (breaking) Modificar las colecciones (`ContractCollectionBase`) para poder mantener las keys tras usar cualquier método después de haber usado el `->put($key, $item)`
  * Añadido nuevo constructor en la clase `ContractCollectionBase` para permitir que las colecciones puedan recibir el array de items sin desempaquetar (asociativo o no)
  * (info) El parámetro `$items` del constructor ya no está tipado, pero dentro se valída el tipo definido en el atributo `#[CollectionOf(...)]` de la clase (si no existe el atributo usa la constante `ITEM_TYPE`)
  * El constructor usa los nuevos métodos `validateItems()` y `validateItem()` para validar que el tipo de los elementos (el constructor ahora guarda cálculos como `shouldSkipValidation` y `resolvedItemType` por lo que si se sobreescribe el constructor hay que llamar al padre)
  * Eliminado método `ensureIsValid()` y reemplazado el uso por `validateItem()` en el método `push()`
  * Añadida validación en el método `put()`
  * (todo) Eliminar el constructor de todas las colecciones (basta con definir la constante `ITEM_TYPE` o el atributo `#[CollectionOf(...)]`) o llamar al `parent::__construct`
* (breaking) Se ha simplificado la gestion de los tipos en las colecciones:
  * Eliminadas constantes `VALUE_CLASS_REQ` y `VALUE_CLASS_NULL` (de las colecciones VO), porque ahora las colecciones de VO no pueden ser generics (o son nullable o no)
  * Se ha modificado el método `fromArray` de la clase `ContractCollectionVo` para dejar de recibir el segundo parámetro `$nullable` ya que ahora estas colecciones solo pueden ser de un tipo
  * La clase `CollectionModelId` ahora solo puede contener items de tipo `ModelId` (antes también podían ser de `ModelIdNull`)
  * La clase `CollectionInts` ahora solo puede contener items de tipo `IntVo` (antes también podían ser de `IntNullVo`)
  * La clase `CollectionStrings` ahora solo puede contener items de tipo `StringVo` (antes también podían ser de `StringNullVo`)
  * Se han renombrado las constantes `ENTITY` y `VALUE_CLASS` de las colecciones que extienden de `ContractCollectionEntity` y `ContractCollectionVo` respectivamente a `ITEM_TYPE` para que todas las colecciones puedan ser definidas con una sola constante
  * Eliminada constante `IS_ENTITY`, ya que ahora todas las colecciones tienen la misma constante para guardar la clase

## [v0.28.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.27.4-beta.1...v0.28.0-beta.0) - 2025-07-18

### Added

* Nuevo método `getWith()` en la clase `ContractEntity` para poder obtener el valor de las relaciones cargadas en la entidad

### Changed

* (refactor) Cambiar la forma de guardar las relaciones de las entidades en la clase `ContractEntity`. Guardarlas en el array `$this->relations[]` en vez de crear propiedades dinámicas
* (breaking) Cambiar los constructores de las excepciones a métodos estáticos que hagan el new para que siempre se pueda hacer el new desde fuera si no se quiere usar el mensaje por defecto

## [v0.27.4-beta.1](https://github.com/kalel1500/kalion/compare/v0.27.4-beta.0...v0.27.4-beta.1) - 2025-07-14

### Fixed

* (fix) Arreglar el acceso a la traducción de `k::text.input.matricula` en la configuración `kalion.auth.available_fields.matricula.label`

## [v0.27.4-beta.0](https://github.com/kalel1500/kalion/compare/v0.27.3-beta.0...v0.27.4-beta.0) - 2025-07-11

### Added

* Nuevos mensajes de error en las traducciones
* Nuevo helper `weighted_random_numbers`
* Nuevos value objects para añadir el tipo `Float`

### Fixed

* (fix) Arreglado error en el orden de las migraciones del comando `kalion:start` (usar un $timestamp global, ya que sino el método `addSecond()` las desordenaba)
* (fix) Adaptar el `StartCommandService` para que los métodos `modifyFile_BootstrapApp_toAddMiddlewareRedirect` y `modifyFile_BootstrapApp_toAddExceptionHandler` funcionen en las nuevas versiones de Laravel con los retornos `:void` en los callbacks
* (fix) Añadir tipo `string` al parámetro `$code` de la clase `ExceptionContextDo` (ya que hay errores de Laravel en los que el `$code` es de tipo string)

## [v0.27.3-beta.0](https://github.com/kalel1500/kalion/compare/v0.27.2-beta.0...v0.27.3-beta.0) - 2025-06-26

### Added

* Nueva excepción `UnexpectedApiResponseException` para cuando una api devuelve una estructura inesperada

### Changed

* (refactor) Mejorar lógica en el `ExceptionHandler.php` al renderizar las excepciones del dominio (kalion) para facilitar la lectura

### Fixed

* (fix) corregir los métodos `first()` de las colecciones usando el `parent::first()`, ya que fallaba cuando la primera key no era 0
* (fix) Prevenir error en el método `ensureIsValid()` de la clase `ContractCollectionBase` cuando recibe un array

## [v0.27.2-beta.0](https://github.com/kalel1500/kalion/compare/v0.27.1-beta.0...v0.27.2-beta.0) - 2025-06-20

### Changed

* ExceptionHandler: Mejorada clase `ExceptionHandler` para que al renderizar las excepciones `ModelNotFoundException` también se encargue cuando la respuesta sea JSON y el debug este activo para que muestre el origen del error (igual que se hace el método `get_html_laravel_debug_stack_trace()` en html pero en el Json)

## [v0.27.1-beta.0](https://github.com/kalel1500/kalion/compare/v0.27.0-beta.0...v0.27.1-beta.0) - 2025-06-19

### Added

* Nuevo método `get` añadido a las colecciones (`ContractCollectionBase`)
* Nuevo método `put` añadido a las colecciones (`ContractCollectionBase`)

### Changed

* Mejorado el método `push` de la clase `ContractCollectionBase` para que acepte multiples parámetros (igualado al comportamiento de Laravel)

### Fixed

* (fix) Arreglar método `push` de la clase `ContractCollectionBase` para que devuelva la propia colección `$this`

## [v0.27.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.26.0-beta.0...v0.27.0-beta.0) - 2025-05-29

### Added

* Nuevo método `tryFromId()` en el trait `WithIdsAndToArray` para poder crear el enum desde un `id` de forma segura (y que si no existe devuelva null)
* Nuevo helper `vite_asset()` para usar en lugar de la directiva `@viteAsset()` ya que los ids no la reconocen y puede ser más confuso
* Nuevo parámetro `--skip-examples` añadido al comando `kalion:start` para no generar los archivos relacionados con los ejemplos de `Home`, `Posts`, `Tags` y `Comments`
* Nuevo sistema de excepciones basado en un trait base para poder dividir las excepciones del paquete en `LogicException` y `RuntimeException`:
  * Nuevo trait `KalionExceptionBehavior` con la lógica que había en `KalionException`
  * Nueva interfaz `KalionException`
  * Nuevas excepciones creadas que usan el trait `KalionExceptionBehavior` y extienden de la interfaz `KalionException`
    * `KalionHttpException`
    * `KalionLogicException`
    * `KalionRuntimeException`
* Nuevo middleware `ForceArraySessionInCloud` añadido al grupo de rutas `web` para evitar que se guarde una sessión cada vez que el cloud hace una petición a la ruta `/health` y asi evitar que se llene la tabla `sessions`. Se han añadido las siguientes variables de entorno:
  * `KALION_WEB_MIDDLEWARE_FORCE_ARRAY_SESSION_IN_CLOUD_ACTIVE`
  * `KALION_WEB_MIDDLEWARE_FORCE_ARRAY_SESSION_IN_CLOUD_CLOUD_USER_AGENT_VALUE`
* Nuevas variables de entorno para configurar las rutas de las imágenes `logo.svg` y `favicon.ico`:
  * `KALION_LAYOUT_ASSET_PATH_LOGO`
  * `KALION_LAYOUT_ASSET_PATH_FAVICON`

### Changed

* (refactor) Añadir return `static` en el trait `WithIdsAndToArray` en vez de usar los tipos genéricos de PHPDoc
* Añadir la ruta `welcome` en el método `defaultRedirectUri()` de la clase `Redirector` por si no existieran las rutas `dashboard` y `home`
* (refactor) Mejorar la importación de la directiva `@vite()` en el componente `layout/app.blade.php` usando un if ternario para obtener la extension del JS
* Cambios en el comando `kalion:start`:
  * (internal) Cambios internos en los métodos del `StartCommandService` para mejorar el control del flujo:
  * Desacoplar el comando `kalion:start` de NPM para no depender del entorno de Nodejs:
    * Añadir las dependencias de NPM manualmente al `package.json` en vez de hacer el install (hacer una petición al registro de `npmjs` para obtener la última versión de cada dependencia)
    * Añadir todos los archivos que generaban en con el comando `npx kalion-js` en los `stubs`
  * Añadir el comando `composer dump-autoload` a la cadena de ejecuciones
  * Hacer que en `developMode` se añadan las dependencias al archivo `composer.json` manualmente sin ejecutar el comando `composer require`
  * (breaking) Eliminar el parámetro `$simple` el comando `kalion:start` ya que las configuraciones del js son necesitaras (eliminado método que añadía el import de flowbite al bootstrap.js)
  * Añadir mensaje en `developMode` para dar feedback aunque no se ejecute el método
  * Saltar las acciones largas (instalaciones y llamadas a la api) en `developMode`
  * Mover los mensajes al inicio de cada método (adaptar contenido indicando que está iniciando) y añadir uno o varios mensajes durante y al final (con más sangria y de color verde) para dar feedback de como está yendo el proceso
* <u>**¡¡¡(breaking)!!!**</u> Reestructurar las excepciones base para poder dividir las excepciones del paquete entre las `LogicException` y las `RuntimeException`:
    * Excepciones eliminadas:
      * `BasicException`
      * `BasicHttpException`
      * `KalionException`
  * Cambiar las referencias de la antigua excepción `KalionException` a la nueva interfaz `KalionException`
  * Cambiar las referencias de la antigua excepción `BasicHttpException` a la nueva `KalionHttpException`
* (breaking) Excepciones modificadas:
  * Hacer `public` y `readonly` la propiedad $title del `ExceptionContextDo` y eliminar el método `getTitle()`
  * Eliminar el método `getStatusCode()` del `ExceptionContextDo` y usar la propiedad publica `statusCode`
  * Mover el parámetro `$code` del constructor de la clase `BasicHttpException` detrás del `$previous` para igualar el orden con la clase `BasicException`
* (breaking) Renombrar tabla `states` a `statuses` y el modelo de `State` a `Status` (renombradas las clases entidad colección y repository)
* Renombrar configuraciones y variables de entorno:
  * (breaking) `kalion.enable_preferences_cookie` => `kalion.web_middlewares.add_preferences_cookies.active`
  * (breaking) `KALION_ENABLE_PREFERENCES_COOKIE` => `KALION_WEB_MIDDLEWARE_ADD_PREFERENCES_COOKIES_ACTIVE`
  * `kalion.force_array_session_in_cloud` => `kalion.web_middlewares.force_array_session_in_cloud.active`
  * `KALION_FORCE_ARRAY_SESSION_IN_CLOUD` => `KALION_WEB_MIDDLEWARE_FORCE_ARRAY_SESSION_IN_CLOUD_ACTIVE`
* Hacer configurable las rutas de las imágenes `logo.svg` y `favicon.ico` en los componentes con las nuevas variables de entorno `KALION_LAYOUT_ASSET_PATH_LOGO` y `KALION_LAYOUT_ASSET_PATH_FAVICON`
* Mejoras en los componentes de la layout:
  * Mejorar estilos botón `logout` para dar un feedback al usuario cuando se ha clicado
  * Mejorar estilos `sidebar` cuando está colapsado (centrar texto cuando hay saltos de línea):
    * Botón del dropdown: Permitir saltos de línea y centrar texto [eliminar: `whitespace-nowrap`, añadir: `sc:text-center`]
    * Enlace: Centrar texto de primer nivel cuando no tiene counter [añadir: `'text-center' => (!isset($counter) && $level === '0')`]

### Fixed

* (fix) startCommand: Prevenir error en la ejecución del `composer require` y en ese caso hacer que se añadan las dependencias al archivo `composer.json` manualmente
* (fix) startCommand: Guardar todos los archivos `stubs` al generar el `kalion.lock` en el método `saveLock()` incluidos los que empiezan por `.`
* (fix) startCommand: Prevenir errores al ejecutar el método `execute_Process()` de la clase `StartCommandService`

## [v0.26.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.25.1-beta.0...v0.26.0-beta.0) - 2025-05-01

### Added

* Nueva ruta `/` llamada `index` que redirige a la ruta por defecto (`default_url()`)
* Nuevas Facades `RedirectDefaultPath` y `RedirectAfterLogin` para acceder de forma estática al método `::redirectTo()` de las clases que extienden de `Redirector`
* Nuevo método `redirectDefaultPathTo()` en la clase `Kalion` para poder configurar la ruta por defecto de la aplicación en el `ServiceProvider`
* Nueva clase `RedirectDefaultPath` (extiende de `Redirector`) para centralizar la lógica de la url por defecto
* Nueva clase abstracta `Redirector` con la lógica genérica de la clase `RedirectAfterLogin` para mejorar reutilización y mantener consistencia en redirecciones
* Nueva configuración `kalion.default_path` para configurar la ruta por defecto de la aplicación

### Changed

* (stubs) Número del método `getMessageCounter()` de la clase `LayoutData` modificado para diferenciar fácilmente si se aplica esta clase
* (breaking) Clases `Layout` renombradas a `LayoutData` (interfaz, clase, fachada y clase en los stubs)
* Archivo `README.md` actualizado
* Se previno error si no existe la ruta con el nombre `index` en las blades usando el helper `safe_route()` (en caso de que se añada la ruta `/` en la aplicación con otro nombre)
* (breaking) Nuevo parámetro `$default` añadido al helper `safe_route()` para poder devolver una url por defecto. Comportamiento modificado: Si no recibe este parámetro ahora devuelve `null`, para seguir devolviendo `#` tiene que recibirlo como parámetro
* (breaking) Parámetro `$route` del helper `safe_route()` renombrado a `$name` y tipado con `string|null`
* (breaking) Helper `get_url_from_route()` renombrado a `safe_route()`
* (breaking) Clase `KalionController` renombrada a `TestController`
* (breaking) El método `redirectTo()` de la clase `Redirector` ahora siempre devuelve la url completa
* (breaking) El método `redirectTo()` de las clases de redirección (`extends Redirector`) deja de ser estático. Ahora se usan las fachadas para acceder al método (`::redirectTo()`).
* (breaking) Las siguientes clases ahora pasan a ser internas del paquete (`@internal`) por lo que, a partir de esta versión, pueden no mantener compatibilidad:
    <details>
    <summary>Mostrar</summary>

    * `src\Application\GetIconsUseCase`
    * `src\Domain\Contracts\Services\CurrentUserContract`
    * `src\Domain\Contracts\Services\LoginContract`
    * `src\Domain\Contracts\Services\PasswordResetContract`
    * `src\Domain\Contracts\Services\RegisterContract`
    * `src\Domain\Objects\DataObjects\ExceptionContextDo`
    * `src\Domain\Objects\DataObjects\LoginFieldDto`
    * `src\Domain\Objects\DataObjects\SubRelationDataDo`
    * `src\Domain\Services\Repository\UserAccessChecker`
    * `src\Domain\Services\PermissionParser`
    * `src\Domain\Services\Relation`
    * `src\Domain\Services\TailwindClassFilter`
    * `src\Domain\Traits\Singelton`
    * `src\Infrastructure\Http\Controllers\Web\TestController`
    * `src\Infrastructure\Services\Auth\CurrentUser`
    * `src\Infrastructure\Services\Auth\Login`
    * `src\Infrastructure\Services\Auth\PasswordReset`
    * `src\Infrastructure\Services\Auth\Register`
    * `src\Infrastructure\Services\Commands\PublishAuthCommandService`
    * `src\Infrastructure\Services\Commands\StartCommandService`
    * `src\Infrastructure\Services\Config\Redirect\DefaultPath`
    * `src\Infrastructure\Services\Config\Redirect\RedirectAfterLogin`
    * `src\Infrastructure\Services\Config\Redirect\Redirector`
    * `src\Infrastructure\Traits\InteractsWithComposerPackages`

    </details>
* Mejorada la lógica helper `default_url()`:
  * Usar la nueva clase `RedirectDefaultPath::redirectTo()` en vez de concatenar los valores de las configuraciones `app.url` y `kalion.default_route`
  * Prevenir redirección masiva lanzando una excepción si no se ha encontrado una url por defecto en el helper `default_url()`
* (refactor) Clase `RedirectAfterLogin` refactorizada extrayendo lógica común a la clase abstracta `Redirector` para mejorar reutilización y mantener consistencia en redirecciones
* Helper `app_url()` mejorado: Se reemplaza `config('app.url')` por `url('/')` para mayor consistencia con la URL generada por Laravel

### Fixed

* (fix) Se corrigió el nombre del paquete en el `README.md`

### Removed

* (breaking) Eliminada ruta de test `/kalion/sessions`
* (breaking) Eliminado método `root` del Controller `Kalion`
* (breaking) Eliminada ruta `kalion.root` (modificados los enlaces que la usaban para usar a la nueva ruta `index`)
* (breaking) (stubs) Eliminada ruta `/` de las rutas de los `stubs` (ya que se ha movido al paquete)
* (breaking) Eliminado helper `default_route()`
* (breaking) Eliminada configuración `kalion.default_route_name`
* (breaking) Eliminada configuración `kalion.default_route`

## [v0.25.1-beta.0](https://github.com/kalel1500/kalion/compare/v0.25.0-beta.0...v0.25.1-beta.0) - 2025-04-30

### Added

* Nueva clase `RedirectAfterLogin` para centralizar la lógica de redirección tras el `login` (si no está configurado, busca si existen las rutas `dashboard` y `home` y si no existen redirige a la `/`)
* Nuevas opciones de configuración de la ruta a la que redirigir tras el login:
  * En el archivo de configuración `kalion.auth.redirect_after_login` (con la variable de entorno `KALION_AUTH_REDIRECT_AFTER_LOGIN`)
  * En el método `register()` del `AppServiceProvider` usando la clase `Kalion` (`Kalion::redirectAfterLoginTo('home')`) 

### Changed

* Modificar la propiedad `engines` añadida al `package.json` en el comando `kalion:start`:
  * Ya no se añade la propiedad `npm` (en el método `modifyFile_PackageJson_toAddEngines()`)
  * Modificar el valor por defecto de la configuración `kalion.version_node` de `^20.11.1` a `>=20.11.1` para restringir solo la version `minima` y permitir instalar versiones de Node superiores a la 20
* (stubs) Actualizar archivos de `stubs/original` para coincidir con la última version de Laravel 12 (`stubs/original/resources/css/app.css`)

### Fixed

* (fix) Añadir la opción `reset` en el método `saveLock()` para borrar el archivo `kalion.lock` al hacer el `reset` si existe
* (fix) Arreglar redirección errónea después del login cuando no existe la ruta `dashboard` incorporando lógica en la nueva clase `RedirectAfterLogin`

### Docs

* Añadir una pequeña documentación sobre el comando `kalion:start` en el `README.md`
* (fix) Arreglar el comando de instalación del `README.md` añadiendo el `@beta` (`composer require kalel1500/kalion:@beta`)

## [v0.25.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.24.0-beta.0...v0.25.0-beta.0) - 2025-04-25

### Changed

* Modificar comando `kalion:start` (StartCommandService) 
  * Guardar un archivo `kalion.lock` durante el comando `kalion:start` con la version del paquete y los `stubs` generados por si en futuras versiones del paquete se realizan cambios en el comando (que rompen compatibilidad) y se quisieran terminar de borrar archivos que el `--reset` ha dejado de contemplar
  * Nuevo método `deleteLastVersionFiles()` en el comando `kalion:start` por si en el futuro queremos borrar archivos que el `--reset` ha dejado de contemplar cuando se actualiza el paquete (por ahora el método no se usa)
* Actualizar dependencia `@kalel1500/kalion-js` a la versión `^0.9.0-beta.0` y adaptar el `app.css` para importar `flowbite`
* Refactorizar archivos de los ejemplos (stubs):
  * Modificar todas las referencias a `Admin` por `Tags`
  * Modificar todas las referencias a `Dashboard` por `Posts`
  * Modificar todas las referencias a `Default` por `Home`
  * Hacerlo con las carpetas, controllers, casos de uso, data objects, rutas, vistas, links y también en el JS
  * Carpeta `app` del Js renombrada a `config`

## [v0.24.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.23.1-beta.0...v0.24.0-beta.0) - 2025-04-22

### Added

* (stubs) Variables de entorno añadidas al `.env.save.local`:
  * `KALION_AUTH_BLADE_FAKE=kal::pages.auth.landing`
  * `KALION_PACKAGES_TO_SCAN_FOR_JOBS=`
* Nuevos archivos de traducciones `lang/en/text.php` y `lang/es/text.php`
* Nuevo valor `text_align` añadido a la propiedad `$specials` de la clase `TailwindClassFilter`
* Nuevos componentes:
  * Nuevo componente `input.label`
  * Nuevo componente `input` (con borde rojo si el campo que recibe contiene algún error)
  * Nuevo componente `input.full.checkbox`
  * Nuevo componente `form.button`
  * Nuevo componente `form.question-link`
  * Nuevo componente `input.error`
  * Nuevo componente `form.checkbox-terms`
* Añadidas traducciones al inglés
* Nuevo sistema de `Auth` con login y registro reales con estilos de Flowbite y el código backend del paquete `laravel/breeze` 
  * Nuevo componente `layout/guest` (con estilos tailwind de Flowbite)
  * Nueva vista `login`
  * Nuevo `register` (vista, ruta y controlador)
  * Nuevo `password reset` (vista, ruta y controlador)
  * Nuevas configuraciones `auth.disable_register` y `auth.disable_password_reset` para poder ocultar los enlaces del `login`
  * Nuevo servicio `Login` con el código de Laravel para iniciar y cerrar sessión (extraído del paquete `laravel/breeze`)
  * Nuevo servicio `Register` con el código de Laravel para hacer el registro 
  * Nuevo servicio `PasswordReset` con el código de Laravel para resetear la contraseña 
  * Hacer que los controller `Auth` solo llamen a los servicios anteriores mediante la fachada `Auth`
  * Hacer configurables todos los servicios de `Auth` utilizando el `Service Container`, `Facades`, `Interfaces` y la configuración para que se puedan sobreescribir desde la aplicación

### Changed

* Mejorar valores de las configuraciónes `kalion.auth.available_fields.id`
* Mejorar estilos mensaje de error en la blade `pages.auth.landing`
* (refactor) Cambiar la forma en que se carga el `singleton` `layoutService`. Usar el método `alias` para enlazar con la interfaz y definir otro `singleton` para esa interfaz
* Hacer que el `LayoutService` (ahora `Layout`) de la aplicación extienda del `LayoutService` del paquete y mover la lógica del método `getUserInfo` al `LayoutService` del paquete
* Hacer que el `LayoutService` (ahora `Layout`) se pueda configurar desde la configuración de Laravel para no tener que definirlo en el `DependencyServiceProvider` de la aplicación
* Gran refactor de los nombres y ubicaciones de varias clases y métodos
  * <u>**¡¡¡(breaking)!!!**</u> Renombrar clase `WebsocketsService` a `Broadcast`
  * <u>**¡¡¡(breaking)!!!**</u> Renombrar clase `QueueService` a `Queue`
  * Renombrar clase `CookieService` a `Cookie`
  * Renombrar clase `AuthService` a `CurrentUser` y moverla dentro de la carpeta `Auth`
  * Renombrar `AuthService::userEntity()` a `Auth::user()` y hacer que la fachada apunte al nuevo servicio `AuthManager` (de esta forma se podrán ir añadiendo más servicios de `auth` que serán publicados por el `AuthManager`)
  * Renombrar método `userEntity()` de la clase `CurrentUser` a `entity()`
  * <u>**¡¡¡(breaking)!!!**</u> Renombrar helper `userEntity()` a `user()`
  * Renombrar `LayoutService` a `Layout` y mover de la carpeta `RepositoryServices` a la carpeta `Repository`
  * Mover `TagTypeService` de la carpeta `RepositoryServices` a la carpeta `Repository`
  * Renombrar `AuthorizationService` a `UserAccessChecker` y mover a la carpeta `Repository`
* Añadir el `@see` en la documentación de las `facades` para indicar la clase que implementa los métodos de la fachada
* Archivos de `lang` (traducciones) actualizados: 
  * Pasar literales de los componentes a traducciones
  * Usar traducciones al definir el `label` de los `fields` en la configuración `kalion.auth.available_fields`
  * Mejorar traducción `auth.user_not_found`
* Componentes modificados:
  * (breaking) componentes `select` y `textarea` movidos de `form` a `input`
  * (breaking) Simplificar componente `input.select`
  * (breaking) Simplificar componente `input.textarea`
  * Añadir clase `font-medium` al componente `link`
  * Añadida la propiedad `value` al componente `link` para poder pasar el texto como propiedad
  * Añadida la propiedad `type` al componente `button`
  * Añadido el valor `blue-form` a la propiedad `color` del componente `button`
  * Componente `form` rehecho con nuevas clases y nuevos parámetros `method` y `action`
  * Comentar línea innecesaria en el componente `messages`, ya que la variable `$errors` ya está disponible por defecto
* Modificar condición al sobreescribir la `config('auth.providers.users.model')` en el `Kalion::setAuthApiGuards()` para que se sobreescriba solo si tiene el valor por defecto (asi no es obligatorio declarar la variable de entorno `AUTH_MODEL`)
* (refactor) Eliminar parámetro mensaje del `NotFoundHttpException` en el método `KalionController::sessions()`
* Paquete `@kalel1500/kalion-js` actualizado a la version `^0.7.0-beta.2`
* Componentes modificados:
  * (refactor) Componente `layout/auth/landing.blade.php` movida fuera de la carpeta `auth`
  * (refactor) Blade `pages/auth/fake.blade.php` renombrada a `pages/auth/landing.blade.php`
  * Mover el JS para cargar el `darkMode` a un nuevo componente `js/dark-mode.blade.php`
  * Ordenar y comentar el `head` del componente `layout/app.blade.php`
  * Mejora componente `dark-mode.blade.php` para que busque el `theme` en el `localStorage` si no lo encuentra en el `html`
  * (stubs) Usar el componente `js/dark-mode` en la blade `welcome.blade.php` de los stubs
  * Añadir atributo `type` en el `<link rel='icon'>` del componente `layout/app`
* Repositorios modificados:
  * Hacer heredables todos los Repositorios (quitar la palabra reservada `final` de las clases y hacer `protected` las propiedades)
  * (refactor) Renombrar las propiedades `$model` de los repositorios
  * (refactor) Establecer el valor de las propiedades `$model` de los Repositorios directamente en la propiedad en vez de en el constructor
* Mejoras en las clases de `jobs`: 
  * Inyectar `JobRepositoryContract` en el `AjaxJobsController` (añadir `singleton` en el `KalionServiceProvider`)
  * Inyectar los `UseCases` en el `AjaxJobsController` en vez de instanciarlos y pasarle el repository
  * Devolver directamente los `$jobs` en el parámetro `$data` del `response_json()` en el `AjaxJobsController`
* <u>**¡¡¡(breaking)!!!**</u> (refactor) Mover todos los Repositorios dentro de la carpeta `Eloquent` y renombrarlos para quitar el sufijo `Eloquent` del nombre
* Comando `kalion:publish-auth` modificado
  * (refactor) Método `publishConfigKalionUser()` renombrado a `publishConfigKalionAndUpdateClasses()` en la clase `PublishAuthCommandService`
  * Añadir nuevo parámetro `--onlyUpdate` al comando `kalion:publish-auth` para no publicar la configuración `config/kalion.php`
  * Si se reciben los dos parámetros `--reset` y `--onlyUpdate` hacer que se restaure el contenido en vez de borrar el archivo `config/kalion.php`
* Sistema de `Auth` mejorado:
  * (refactor) Usar el `route('dashboard', absolute: false)` en vez de `'/dashboard'` al redirigir tras hacer el login
  * Regenerar el id de sessión tras hacer login
  * Renombrar el `AuthController` a `LoginController`
  * Mover el `LoginController` a la carpeta `Auth`
  * (breaking) Archivo `config/kalion_user.php` eliminado y configuraciones movidas al archivo `config/kalion.php`
    * Configuraciones de entorno renombradas: `kalion_user.` -> `kalion.auth`
    * Variables de entorno renombradas:
      * `KALION_USER_ENTITY_WEB` -> `KALION_AUTH_ENTITY_WEB`
      * `KALION_USER_REPOSITORY_WEB` -> `KALION_AUTH_REPOSITORY_WEB`
* Mover las clases `UserFactory` y `UserSeeder` de la aplicación (`stubs`) al paquete e indicar la `UserFactory` en el modelo `User` del paquete
* Modificar migraciones de roles y permisos
  * Añadir campo `description` en las tablas `roles` y `permissions`
  * Añadir índice `unique` en los campos `name` de las tablas `roles` y `permissions`
* (refactor) Usar el método `disableFor()` en vez del `except()` de la clase `EncryptCookies` (con el `afterResolving`) para evitar el encriptado de las cookies de las preferencias del usuario
* Archivos de stubs modificados: 
  * Pasar campo `$other_field` de la clase `UserEntity` a `promoted property`
  * Eliminar código genérico modelo `User` de la aplicación (`stubs`) y extender del modelo del paquete
  * Mover el enlace a la vista `welcome` debajo de un separador (en la configuración `config/kalion_links.php`)

### Fixed

* (fix) Corregido error al instanciar el repositorio del usuario en los métodos `userHasPermission()` y `userHasRole()` de la clase `AuthorizationService` (faltaba el `new`)
* (fix) Corregido error al comprobar los roles del usuario en el middleware `UserHasRole` (se usaba el método `can` que es para permisos en vez del `is` ()
* (fix) Añadir parámetro `$guard` en la definición del método `userEntity` de la interfaz `CurrentUserContract` (antes llamada `AuthServiceContract`)
* (fix) Corregido error en la clase `TailwindClassFilter` al filtrar las clases de la propiedad `$specials` (se filtraban solo cuando las especiales estaban en origen y ahora también cuando son las custom) + Nuevos tests añadidos para comprobar que funciona
* (fix) Reinstalar `phpunit/phpunit` para poder pasar los tests (se desinstalo al eliminar el `orchestral/testbench`)
* (fix) Devolver `null` en el método `getUserInfo()` de la clase `LayoutService` si `userEntity()` es `null` para evitar errores al entrar a una blade con el layout `layout/app` que este fuera del middleware `auth`
* (fix) Auth: Añadir `->withInput()` en el `redirect()` del `LoginController` para mostrar el valor antiguo en el formulario
* (fix) Arreglar orden migraciones en el comando `kalion:start` (`StartCommandService`)
* (fix) Limitar la query de usuarios a 10 en los seeders de `Post` y `Comment` para asegurar que no se insertan miles de registros
* (fix) Arreglar métodos `down()` de las migraciones para poder ejecutar el `rollback` sin errores
* (fix) stubs: Usar dos `\` en las clases definidas en el `.env.save.local`

### Removed

* Eliminar el `@template` del `PHPDoc` para indicar el tipo `UserEntity`

## [v0.23.1-beta.0](https://github.com/kalel1500/kalion/compare/v0.23.0-beta.0...v0.23.1-beta.0) - 2025-04-10

### Added

* Nuevo trait `HasGuard` para guardar la guard en las entidades de usuario
* Api: Nueva migración `api` con las tablas:
  * api_users
  * api_role_user
  * api_logs

### Changed

* Modificar la clase `PublishAuthCommandService` del comando `PublishAuth`:
  * (refactor) Eliminar `\` inicial en las clases del archivo `config/kalion_user.php`
  * Modificar método `publishConfigKalionUser()` para que tras publicar la configuración `kalion_user.php` la modifique para añadir las clases por defecto de la aplicación
  * (fix) Corregir método `modifyFile_ConfigAuth_toUpdateModelAndAddApi()` para que solo añada el `guard` y el `provider` si no existen
* Obtener la clase del `UserRepository` de la configuración `Kalion::getClassUserRepository($guard)` en vez de instanciar el `UserRepositoryContract` en la clase `AuthorizationService` para poder pasar el `$guard` y que se instancie el repository que toque
* Pasar el parámetro `$guard` en el helper `userEntity()` para pasarlo al `AuthService` para guardarlo al instanciar la entidad

### Fixed

* (fix) Corregir nombre clase usuario de la variable de entorno `AUTH_MODEL` en el `.env.save.local`
* (fix) corregir nombre campo `name` en el método `toArrayProperties()` de la clase `ApiUserEntity`

### Removed

* Eliminar la interfaz `UserRepositoryContract`, que ya no se usa (eliminarlo también de los `stubs`)

## [v0.23.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.22.0-beta.0...v0.23.0-beta.0) - 2025-03-30

### Changed

* Eliminar las comprobaciones `Schema::hasTable` en las migraciones
* Mover la migración `create_permission_tables.php` de los `stubs` al paquete (`database/migrations`), ya que no es una migración de ejemplo, sino que pertenece al paquete (comando `start` modificado para copiar también las migraciones que hay en la carpeta `database/migrations`)
* (refactor) `StartCommandService.php` movido a la carpeta `commands`
* (refactor) stubs: eliminado archivo `web_php_old.php` (comando `start` modificado)
* stubs: Nuevo archivo de helpers `helpers_domain.php` (comando `start` modificado para añadirlo al `composer.json`)
* (refactor) Helpers renombrados `DomainHelpers.php` a `helpers_domain.php` y `InfrastructureHelpers.php` a `helpers_Infrastructure.php`
* (refactor) Renombrar método `configure()` a `mergeConfig()` en el `KalionServiceProvider`
* (refactor) Mover el seteo de la configuración al método `boot()` para asegurar de que ya esté todo cargado
* Nueva funcionalidad `Api Auth` para poder hacer login con Laravel desde la API: 
  * Nuevos modelos `User` y `ApiUser`
  * Sobreescribir la configuración de `auth` en el `KalionServiceProvider` para añadir la nueva guard `guards.api` y el nuevo provider `providers.api_users` (nuevo método `setAuthApiGuards()`)
  * (breaking) Modificar configuraciones para permitir multiples `guards`
  * Nuevas clases `ApiUserEntity` y `ApiUserRepository`
  * Añadir parámetro `$guard` al método `userEntity()` del `AuthService`
  * (breaking) (stubs) Actualizar el archivo de configuración `kalion_user.php` de los stubs
  * Quitar el return type del helper `userEntity()` y ponerlo como PHPDoc para no forzar el tipo
  * (refactor) Eliminar el `returnType` del método `AuthService::userEntity()`
  * Añadir nuevas variables de entorno para poder configurar las clases de usuario más fácilmente:
    * `KALION_USER_ENTITY_WEB`
    * `KALION_USER_ENTITY_API`
    * `KALION_USER_REPOSITORY_WEB`
    * `KALION_USER_REPOSITORY_API`
  * Quitar la publicación del `config/kalion_user.php`, ya que ahora se configura en el `.env`
  * Mover el helper `userEntity()` de los `stubs` de la aplicación al `heplers_domain.php` del paquete
  * Mover los métodos `publishConfigKalionUser()` y `modifyFile_ConfigAuth_toUpdateModel()` del comando `KalionStart` al nuevo comando `PublishAuth`
  * Modificar el método `modifyFile_ConfigAuth_toUpdateModel()` del comando `PublishAuth` para que también añada los arrays `api` en `guards` y `providers`

### Fixed

* (fix) corregir nombre campo `name` en los métodos `toArray` del `UserEntity`
* (fix) Permitir el tipo `Illuminate\Support\Collection` en el parámetro `$data` del método `fromData()` de la clase `ContractCollectionEntity`

## [v0.22.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.21.0-beta.0...v0.22.0-beta.0) - 2025-03-25

### Added

* Nuevo método `flatMap()` en la clase `ContractCollectionBase`

### Changed

* (refactor) Modificar método `collapse()` de la clase `ContractCollectionBase` para usar el `collect()->collapse()` de Laravel
* (breaking) Igualar comportamiento del método `collapse()` de la clase `ContractCollectionBase` al `collapse()` de Laravel:
  * No eliminar valores `null`
  * Eliminar valores que no sean arrays
* (breaking) Eliminar funcionalidad del `EnumDynamic`, ya que no termina de funcionar

### Fixed

* (fix) Arreglar el método collapse del `ContractCollectionBase`, ya que devolvía todos los items dentro de arrays

## [v0.21.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.20.0-beta.0...v0.21.0-beta.0) - 2025-03-25

### Changed

* (refactor) Usar la nueva sintaxis de `arrow function [fn()]` en los callbacks de la clase `ContractCollectionBase`
* (breaking) Varios helpers no tan genéricos movidos a métodos estáticos de clases del paquete:
  * |                                      |        |                                           |
    |--------------------------------------|--------|-------------------------------------------|
    | `get_shadow_classes()`               | &rarr; | `Kalion::getShadowClasses()`              |
    | `get_login_field_data()`             | &rarr; | `Kalion::getLoginFieldData()`             |
    | `get_sub_with()`                     | &rarr; | `Relation::getNextRelation()`             |
    | `get_info_from_relation_with_flag()` | &rarr; | `Relation::getInfoFromRelationWithFlag()` |
    | `broadcasting_is_active()`           | &rarr; | `Kalion::broadcastingEnabled()`           |
    | `get_class_user_model()`             | &rarr; | `Kalion::getClassUserModel()`             |
    | `get_class_user_entity()`            | &rarr; | `Kalion::getClassUserEntity()`            |
    | `get_class_user_repository()`        | &rarr; | `Kalion::getClassUserRepository()`        |
* (breaking) Mover las configuraciones del `KalionServiceProvider` de los métodos estáticos de la clase `Kalion` a las nuevas configuraciones:
  * |                                                                          |        |                                              |
    |--------------------------------------------------------------------------|--------|----------------------------------------------|
    | `Kalion::runMigrations()`/`Kalion::shouldRunMigrations()`                | &rarr; | `config('kalion.run_migrations')`            |
    | `Kalion::publishMigrations()`/`Kalion::shouldPublishMigrations()`        | &rarr; | `config('kalion.publish_migrations')`        |
    | `Kalion::ignoreRoutes()`/`Kalion::shouldRegistersRoutes()`               | &rarr; | `config('kalion.register_routes')`           |
    | `Kalion::enablePreferencesCookie()`/`Kalion::enabledPreferencesCookie()` | &rarr; | `config('kalion.enable_preferences_cookie')` |

### Removed

* Eliminar dependencia de desarrollo `orchestra/testbench`
* Eliminar todos los helpers relacionados con las colecciones (`coll_`) y lógica movida a la propia clase `ContractCollectionBase`:
  * `coll_first`
  * `coll_last`
  * `coll_where`
  * `coll_where_in`
  * `coll_contains`
  * `coll_unique`
  * `coll_filter`
  * `coll_sort_by`
  * `coll_sort`
  * `coll_sort_desc`
  * `coll_group_by`
  * `coll_select`
  * `coll_flatten`
  * `coll_take`
* Eliminar método `stubsCopyFile_AppServiceProvider()` del comando `KalionStart`, ya que ahora no hace falta modificarlo (archivo `AppServiceProvider` eliminado de los `stubs`)

## [v0.20.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.19.0-beta.1...v0.20.0-beta.0) - 2025-03-21

### Changed

* (breaking) Mover el segundo parámetro `$logChannel` del helper log_if_fail() al final como tercer parámetro después del `$callback`
* (breaking) Renombrar helper `save_execute` a `log_if_fail()`
* Permitir que el parámetro `$logChannel` del helper `save_execute()` pueda ser `null`
* (refactor) Extraer lógica del `shouldRenderJsonWhen()` en el método estático `shouldRenderJson()` del `ExceptionHandler.php` para evitar tener que escribirla varias veces

### Fixed

* (fix) Añadir comprobación `self::shouldRenderJson()` al renderizar los `ModelNotFoundException` en el `ExceptionHandler` para evitar que todas las excepciones `ModelNotFoundException` devuelvan siempre una blade si se debe devolver un `json`

## [v0.19.0-beta.1](https://github.com/kalel1500/kalion/compare/v0.19.0-beta.0...v0.19.0-beta.1) - 2025-03-19

### Changed

* Optimizar comando `JobDispatch` al escanear las para que se salte las carpetas ocultas y si en los paquetes encuentra la carpeta `src` busque directamente dentro y se salte las demás

### Fixed

* (fix) Definir las rutas que se deben escanear en un array `$pathsToScan` y llamar al `findJobDirsOnPath()` con un `array_map()`. Asi se arregla el error con la llamada `$this->findJobDirsOnPath(...$packages)` ya que no funcionaba y además evitamos llamar al `findJobDirsOnPath()` multiples veces
* (fix) Usar `DIRECTORY_SEPARATOR` y `normalize_path()` en las rutas que se le pasan al `findJobDirsOnPath()` en el comando `JobDispatch`, ya que cuando se ejecuta en Linux falla el `scandir()` si tiene `\`

## [v0.19.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.18.1-beta.0...v0.19.0-beta.0) - 2025-03-18

### Added

* Añadir nuevos comandos de Git en el `docs/git/git-commands.md`
* Ampliar funcionalidad del Auth:
    * (refactor) Nuevo Helper `get_class_user_repository()` obtener la clase `UserRepository` de la configuración
    * Nuevo componente layout `components.layout.auth.landing`
    * Nuevas configuraciones para poder configurar las blades del `login` y `register` desde la aplicación
      * `kalion.auth.blades.fake`
      * `kalion.auth.blades.login`
      * `kalion.auth.blades.register`

### Changed

* Comandos renombrados: Prefijo `kalion` añadido a los comandos del paquete:
  * `clear:all`&rarr;`kalion:clear-all`
  * `job:dispatch`&rarr;`kalion:job-dispatch`
  * `logs:clear`&rarr;`kalion:logs-clear`
  * `service:check`&rarr;`kalion:service-check`
* Rehacer por completo el comando `LogsClear`
  * Comprobar si existe la carpeta `Logs`
  * Vaciar todos los logs de la carpeta en vez de solo el `laravel.log`
  * Usar el Filesystem (`File::put()`) en vez de ejecutar el `echo '' > logs/laravel.log`
  * Ajustar permisos solo en Linux, ya que en Windows no hace falta y asi evitar el fallo que daba en windows
  * Usar el `shell_exec` en vez del `exec` para ejecutar el comando `chmod`
  * Asignar permisos `775` en vez de `777`
  * Dejar de guardar Logs con el resultado tanto `try` como en el `catch`
* (refactor) Actualizar Comandos a la última version de Laravel
* Líneas `$this->info()` eliminadas del comando `ClearAll`, ya que basta con la última
* Ampliar funcionalidad del Auth:
  * (refactor) Usar el nuevo Helper `get_class_user_repository()` en el `KalionServiceProvider` para obtener la clase `UserRepository`
  * (refactor) Mover blade de `pages.login.fake.index` a `pages.auth.fake` 
  * Simplificar la blade `pages.auth.fake` con el `components.layout.auth.landing`
  * Hacer que el campo del `Fake Login` sea configurable:
    * Nuevas configuraciones `kalion_auth.login.field` y `kalion_auth.login.fields` (con varias configuraciones por defecto y una custom que se configura en el `.env`)
    * Nueva clase `LoginFieldDto`
    * Nuevo helper `get_login_field_data()`
    * Hacer que tanto la blade `pages.login.fake` como el método `AuthController::store()` obtengan el `field` dinámicamente con el helper `get_login_field_data()`
  * Modificar propiedad `lang` del html de la layout `layout.login.landing` para que la obtenga dinámicamente
  * Mover el mensaje que aparece cuando no se encuentra el usuario en el `AuthController` a la traducción `k::auth.user_not_found`
  * Archivo de configuraciones `kalion_auth.php` renombrado a `kalion_user.php`
  * Configuraciones movidas de `kalion_layout.php` a `kalion.php`
  * (breaking) Configuraciones renombradas
    * `kalion.fake_login_active`&rarr;`kalion.auth.fake` (`KALION_FAKE_LOGIN_ACTIVE`&rarr;`KALION_AUTH_FAKE`)
    * `kalion_auth.entity_class`&rarr;`kalion_user.entity`
    * `kalion_auth.user_repository_class`&rarr;`kalion_user.repository`
    * `kalion_auth.load_roles`&rarr;`kalion.auth.load_roles`
    * `kalion_auth.display_role_in_exception`&rarr;`kalion.auth.display_role_in_exception`
    * `kalion_auth.display_permission_in_exception`&rarr;`kalion.auth.display_permission_in_exception`
    * `kalion_layout.theme`&rarr;`kalion.layout.theme`
    * `kalion_layout.active_shadows`&rarr;`kalion.layout.active_shadows`
    * `kalion_layout.sidebar_collapsed`&rarr;`kalion.layout.sidebar_collapsed`
    * `kalion_layout.sidebar_state_per_page`&rarr;`kalion.layout.sidebar_state_per_page`
    * `kalion_layout.blade_show_main_border`&rarr;`kalion.layout.blade_show_main_border`
  * Usar la nueva configuración `kalion.auth.blades.fake` en el método `AuthController::create()`
* Mejoras en el comando JobDispatch: 
  * Usar `app()->makeWith($class, $options)` al ejecutar el `dispatch_sync` para permitir la inyección de dependencias
  * Modificar parámetros del comando `job:dispatch` para permitir pasar un array `{--p=*}` en vez de tener 3 parámetros fijos `{--param1=} {--param2=} {--param3=}` y pasar todo el array al Job recibido (de esta forma se pueden pasar tantos parámetros como requiera el job)
  * Añadir descripciones a los argumentos del `job:dispatch`
* (breaking) renamePackage: renombrar prefijo traducciones de `h` a `k`
* Modificar version de laravel en los literales de las blades
* Nuevos Value Objects para los Enums `nullables`: 
  * Renombrar clase `ContractEnumVo` a `ContractBaseEnumVo`
  * Crear las nuevas clases `ContractEnumVo` y `ContractEnumNullVo` que extienden de esta base (para poder indicar si los Enums son nullables o no sin tener que ponerlo en cada Enum)
  * Modificar la clase `EnumDynamicVo` para establecerla como `$nullable = false` y crear la nueva clase `EnumDynamicNullVo` para cuando pueda ser nullable
* (breaking) Clase `EnvVo` renombrada a `Env`
* (breaking) Añadir parámetro `active` al componente `x-kal::sidebar.item` en vez de usar el `isRouteActive()`
* <u>**¡¡¡(breaking)!!!**</u> Eliminar los helpers del `env` del archivo `InfrastructureHeplers.php` y mover toda la lógica a la clase `EnvVo`
* <u>**¡¡¡(breaking)!!!**</u> Clase `MyCarbon` renombrada a `Date` y movida de `Infrastructure\Helpers` a `Infrastructure\Services`
* <u>**¡¡¡(breaking)!!!**</u> Helpers renombrados en `DomainHeplers.php`:
    <details>
    <summary>Mostrar</summary>
    
    * `strToCamelCase`&rarr;`str_camel`
    * `strTurncate`&rarr;`str_truncate`
    * `verifyEmail`&rarr;`validate_email`
    * `splitAtUpperCase`&rarr;`explode_by_uppercase`
    * `abortC_if`&rarr;`abort_d_if`
    * `isValidBoolean`&rarr;`is_valid_bool`
    * `isDomainException`&rarr;`is_kalion_exception`
    * `collectAny`&rarr;`collect_any`
    * `objectToArray`&rarr;`object_to_array`
    * `arrayToObject`&rarr;`array_to_object`
    * `cloneObject`&rarr;`obj_clone`
    * `arrayKeepKeys`&rarr;`array_keep`
    * `arrayDeleteKeys`&rarr;`array_delete`
    * `array_diff_assoc_recursive`&rarr;`array_diff_assoc_deep`
    * `getSubWith`&rarr;`get_sub_with`
    * `getInfoFromRelationWithFlag`&rarr;`get_info_from_relation_with_flag`
    * `soIsWindows`&rarr;`so_is_windows`
    * `strContainsHtml`&rarr;`str_contains_html`
    
    </details>
* <u>**¡¡¡(breaking)!!!**</u> Helpers renombrados en `InfrastructureHeplers.php`:
    <details>
    <summary>Mostrar</summary>

    * `defaultUrl`&rarr;`default_url`
    * `defaultRoute`&rarr;`default_route`
    * `appUrl`&rarr;`app_url`
    * `getHtmlLaravelDebugStackTrace`&rarr;`get_html_laravel_debug_stack_trace`
    * `getClassUserEntity`&rarr;`get_class_user_entity`
    * `getClassUserModel`&rarr;`get_class_user_model`
    * `getUrlFromRoute`&rarr;`get_url_from_route`
    * `broadcastingIsActive`&rarr;`broadcasting_is_active`
    * `arrAllValuesAreArray`&rarr;`array_has_only_arrays`
    * `collTake`&rarr;`coll_take`
    * `collFlatten`&rarr;`coll_flatten`
    * `collSelect`&rarr;`coll_select`
    * `collGroupBy`&rarr;`coll_group_by`
    * `collSortDesc`&rarr;`coll_sort_desc`
    * `collSort`&rarr;`coll_sort`
    * `collSortBy`&rarr;`coll_sortby`
    * `collFilter`&rarr;`coll_filter`
    * `collUnique`&rarr;`coll_unique`
    * `collContains`&rarr;`coll_contains`
    * `collWhereIn`&rarr;`coll_where_in`
    * `collWhere`&rarr;`coll_where`
    * `collLast`&rarr;`coll_last`
    * `collFirst`&rarr;`coll_first`
    * `strToSnake`&rarr;`str_snake`
    * `urlContainsAjax`&rarr;`url_contains_ajax`
    * `getGoodEmailsFromArray`&rarr;`filter_valid_emails`
    * `debugIsActive`&rarr;`debug_is_active`
    * `appIsInDebugMode`&rarr;`debug_is_active`
    * `dropdownIsOpen`&rarr;`dropdown_is_open`
    * `responseJson`&rarr;`response_json`
    * `responseJsonWith`&rarr;`response_json_with`
    * `responseJsonError`&rarr;`response_json_error`

    </details>
* (refactor) Quitar tryCatch al `firstOrFail()` del `StateEloquentRepository` ya que ahora se encarga el ExceptionHandler
* <u>**¡¡¡(breaking)!!!**</u> Migrar todo el código para usar las características de PHP 8.2 (promoted properties, static return type, type multiple, ...)
* <u>**¡¡¡(breaking)!!!**</u> Dejar de soportar las versiones de PHP `^7.4|^8.0|^8.1` y las versiones de laravel `^7.0|^8.0`

### Removed

* Archivo de configuración `kalion_layout.php` eliminado (se han movido al `kalion.php`)
* (breaking) Eliminar clase `MyLog` y mover el código de los métodos estáticos a los nuevos helpers `log_error()`, `log_error_on()`, `log_error_on_queues()`, `log_error_on_loads()`
* (breaking) Eliminar clase `MyJob` y mover código `MyJob::launchSimple()` al nuevo helper `save_execute()`
* (breaking) Eliminar clase `MyDebug`
* <u>**¡¡¡(breaking)!!!**</u> Helpers eliminados en `DomainHeplers.php`:
    <details>
    <summary>Mostrar</summary>

    * `dashesToCamelCase`
    * `strToSlug`
    * `remove_accents`
    * `getFirstMessageIfIsArray`
    * `stringHtmlOfArrayMessages`
    * `strContains`
    * `arrayContains`
    * `arrayFirstWhere`
    * `clearArrayToIntegers`
    * `arrayToString`
    * `anyToBoolean`
    * `strStartsWith`
    * `strEndsWith`
    * `arrayHasDupes`
    * `buildForeignKeyName`
    * `addMessagesSeparator`
    * `getSrcNamespace`
    * `getRelationCollection`
    * `stringToArray`
    * `stringToObject`
    * `isBlank`
    * `clearWith`
    * `mapToLabelStructure`
    * `arrFormatIsEntity`
    * `arrFormatIsCollection`

    </details>
* <u>**¡¡¡(breaking)!!!**</u> Helpers eliminados en `InfrastructureHeplers.php`:
    <details>
    <summary>Mostrar</summary>

    * `getIconFullAttributes`
    * `getOtherAttributes`
    * `getIconClasses`
    * `myCollect`
    * `arrSort`
    * `dbTransaction`
    * `myOptional`
    * `isValidationException`
    * `formatArrayOfEmailsToSendMail`
    * `myCarbon`
    * `collectionContains`
    * `collectE`
    * `compareDates`
    * `formatStringDatetimeTo`
    * `createRandomString`
    * `routeContains`
    * `getRouteInput`
    * `currentRouteNamed`
    * `isRouteActive`
    * `showActiveClass`
    * `envIsTest`
    * `envIsNotLocal`
    * `envIsNotPre`
    * `envIsNotPorduction`
    * `envIsLocal`
    * `envIsPre`
    * `envIsPorduction`
    * `getEnvironmentReal`
    * `getEnvironment`

    </details>

### Fixed

* (fix) Solucionar error en el comando `JobDispatch` cuando la configuración `kalion.packages_to_scan_for_jobs` es `null`

## [v0.18.1-beta.0](https://github.com/kalel1500/kalion/compare/v0.18.0-beta.0...v0.18.1-beta.0) - 2025-03-06

### Added

* Nuevo Helper `Instantiable` con una función estática `new` para instanciar clases de forma estática
* Nuevo helper `get_class_from_file($filePath)` que a partir de la ruta de un archivo devuelve la clase (namespace + name)

### Changed

* Añadir el Trait `Instantiable` en la clase `TailwindClassFilter` para poder llamar al filter mas fácilmente y eliminar el helper `filterTailwindClasses()`
* Comando JobDispatch (`job:dispatch`) modificado:
  * Código refactorizado para mejorar la legibilidad
  * Hacer el método `scanJobDirsProject()` más flexible y que busque la carpeta `Jobs` en cualquier sitio y no solo dentro de `Infrastructure`
  * Al buscar la carpeta Jobs en la aplicación, hacer que busque también en la carpeta `app` además de en `src`
  * Método `scanJobDirsProject()` renombrado a `findJobDirsOnPath()`
  * Dejar de calcular el `namespace` transformando el `path` y usar el helper `get_class_from_file()`
  * Variable de configuración `job_paths_from_other_packages` renombrada a `packages_to_scan_for_jobs`
  * Nueva variable de entorno `KALION_PACKAGES_TO_SCAN_FOR_JOBS` para poder pasarle los paquetes en un string desde el `.env`
  * Cambiar el contenido de la configuración `packages_to_scan_for_jobs` para guardar el nombre de los paquetes en vez de guardar el `namespace` (y adaptar el comando `JobDispatch`)
  * Comprobar si la carpeta Jobs ya existe en directamente en la ruta que se está escaneando (hasta ahora solo se buscaba la carpeta Jobs dentro de cada carpeta que hay en la ruta que se escanea)
  * (refactor) Modificar flujo para obtener todas las rutas donde buscar Jobs (kalion, paquetes configurados y app) y después escanearlas todas y llamar a la ejecución
  * !!! Cambiar lógica para que en vez de ejecutar el primer job que encuentre `(según el orden de búsqueda: kalion, otros paquetes, app.scr y app.app)`, devuelva un mensaje con la lista de jobs que se han encontrado con el nombre recibido y que se pueda seleccionar el que se quiera ejecutar

### Fixed

* (fix) Nuevo helper `str_contains()` para que funcione en versiones anteriores de PHP8
* (fix) Varios errores arreglados en el comando JobDispatch (`job:dispatch`): 
  * Arreglar la recursividad del método `scanJobDirsProject()`, ya que no estaba guardando el resultado cuando se llamaba a sí mismo
  * Cambiar el `dispatch` por el `dispatch_sync`, ya que a partir de Laravel 11 la conexión por defecto es `database`

### Removed

* Eliminar método `tryDispatchJobFromPath()` (el que antes se llamaba `tryExecJobInNamespace()`) y mover la lógica dentro del `handle()`

## [v0.18.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.17.1-beta.0...v0.18.0-beta.0) - 2025-03-06

### Changed

* <u>**¡¡¡(breaking)!!!**</u> Paquete de Js renombrado de `@kalel1500/laravel-ts-utils` a `@kalel1500/kalion-js`
* <u>**¡¡¡(breaking)!!!**</u> Repositorio renombrado de `laravel-hexagonal-and-ddd-architecture-utilities` a `kalion`

### Fixed

* (fix) Solucionado error con el `dark_theme` en el `ExamplesController.ts` (se cambió por `theme` y se convirtió en string y aquí se quedó igual)

## [v0.17.1-beta.0](https://github.com/kalel1500/kalion/compare/v0.17.0-beta.0...v0.17.1-beta.0) - 2025-03-06

### Changed

* Mejoras en el comando de inicio `kalion:start` para evitar tener que mantener las versiones de los paquetes de NPM manualmente en la configuración
  * Añadir parámetro `$show_number` en el método `line` del `StartCommandService` (para poder evitar mostrar el número en ocasiones)
  * No mostrar el número del paso en el mensaje de inicio de un proceso (método `execute_Process()` del `StartCommandService`)
  * Añadir parámetro `$show_number` en el método `execute_Process` del `StartCommandService` (para poder evitar mostrar el número en ocasiones)
  * Nuevo método `execute_NpmInstallDependencies()` para instalar las dependencias de NPM
  * Cambiar los métodos `modifyFile_PackageJson_toAddNpmDevDependencies()` y `modifyFile_PackageJson_toAddNpmDependencies()` por el nuevo `execute_NpmInstallDependencies()` para no tener que mantener las versiones de los paquetes manualmente en el archivo de configuración
  * Mover el método `modifyFile_PackageJson_toAddEngines()` debajo del `execute_NpmInstallDependencies()` para que los `engines` siempre se añadan después de las `dependencies`
  * Nuevas variables de entorno `KALION_VERSION_NODE` y `KALION_VERSION_NPM` para que las versiones de `node` y `npm` sean configurables sin tener que publicar la configuración del paquete (`config/kalion.php`)
* Actualizar el archivo `git-flow-commands.md` con más comandos

### Removed

* config: Eliminar las configuraciones de las versiones de las dependencias de NPM que ya no se usan (`config/kalion.php`)

## [v0.17.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.16.0-beta.0...v0.17.0-beta.0) - 2025-03-06

### Added

* docs: Nuevos archivos `git-commands.md` y `git-flow-commands.md` con todos los comandos de GIT necesarios para la gestión de las ramas
* docs: Nuevo archivo `package-documentation.md` con información sobre el prefijo `kal`
* Nueva funcionalidad del DarkTheme para obtener la configuración del sistema:
  * Nueva clase `ThemeVo` para guardar los valores del Tema (`dark`, `light` y `system`)
  * Modificar el componente `theme-toggle.blade.php` para pintar varios botones en vez de varios iconos y facilitar la gestión en el JS
  * Nuevo componente `x-hexagonal::icon.indeterminate` para establecer el tema del sistema
  * Asignar cada icono a su color y cambiar los textos (y las acciones del Js) (igual que Laravel)
  * Añadir atributos `data-theme` y `color-theme` en el html para poder leerlos mas adelante
  * `<script>` en el HTML para cargar el DarkMode rápidamente (sirve para evitar ver saltos de color cuando la conexión es lenta y el `theme` es `system`, ya que el código compilado tarda más en cargar)
  * `<script>` en el HTML para cargar el DarkMode en la `welcome.blade.php`
* Añadir el `.editorconfig` de Laravel
* Nuevos helpers `appUrl()`, `defaultRoute()` y `defaultUrl()`
* Nuevas variables de configuración `default_route` y `default_route_name`

### Changed

* stubs: Dejar en el archivo de configuración de los stubs `kalion_auth.php` solo los valores que no se configuran con variables de entorno
* Eliminar las variables de entorno `KALION_AUTH_ENTITY_CLASS` y `KALION_AUTH_ENTITY_CLASS`, ya que es mejor que se configuren en el propio archivo de configuración `kalion_auth.php`
* Actualizar paquete `@kalel1500/laravel-ts-utils` a la version `^0.6.0-beta.0` (composer y config start command)
* <u>**¡¡¡ (breaking) !!! Renombrar nombre corto del paquete de `Hexagonal` a `Kalion` (provider, service, command, constants, prefixes, paths, cookie, roues, config, exceptions, controller, env and namespaces)**</u>
* (breaking) layout: 
  * (refactor) Renombrar brakepoint `vsm` a `xs` (en el paquete de JS)
  * (refactor) Shadows personalizadas renombradas en el paquete de JS
  * Deprecar helpers `getIconClasses()`, `getOtherAttributes()` y `getIconFullAttributes()`
  * (refactor) Dejar de usar los helpers `getIconClasses()` y `getOtherAttributes()` para usar `{{ $attributes->mergeTailwind('size-6') }}` en los componentes de los iconos
  * <u>**¡¡¡(breaking)!!!**</u> Renombrar prefijo blades de `hexagonal` a `kal`
* layout: Nuevos parámetros `tag` y `underline` en el componente `hexagonal::link` para hacer que por defecto este subrayado y poder cambiar el tag `a`
* (breaking) darkTheme: Renombrar las variables `dark_theme` a `theme` y convertir de `null` a `string` (`cookie` y `config`)
* Migrar proyecto a Laravel 12
* stubs: Renombrar archivo `.env.local` a `.env.save.local` para que Vite no sobreescriba las variables del `.env`
* stubs: Usar el nuevo Helper `defaultUrl()` en el `redirect` del la ruta base (`/`)
* Migrar proyecto y Tailwindcss 4
  * Actualizar dependencias `flowbite` y `tailwindcss`, instalar `@tailwindcss/postcss` y eliminar `autoprefixer`
  * Ejecutar `npx @tailwindcss/upgrade`
  * Utilizar las nuevas configuraciones de tailwind (imports del paquete `laravel-ts-utils`)
  * Archivo `postcss.config.js` eliminado y cambiado por el plugin `tailwindcss()` en vite.config.js
  * (stubs) Modificar los archivos de stubs para la migración a Flowbite 4
  * hexagonalStart: eliminar `copy` y `delete` del archivo `tailwind.config.ts` en el comando `hexagonal:start`

### Fixed

* (fix) stubs: arreglar `app.css` original
* (fix) layout: Mover la clase `hidden xs:flex` del `left-side` al `brand` para que siempre muestre el icono hamburguesa y lo que se esconda es el logo
* (fix) fixMergeTailwind: Corregir la Macro `mergeTailwind`, ya que no combinaba bien las clases con las variantes
  * Nuevo helper `filterTailwindClasses()`
  * Nueva clase `tests/Unit/ComponentsTests.php` para testear el helper `filterTailwindClasses()`
  * Mejorar el helper `filterTailwindClasses()` ya que no contemplaba las clases que no tienen prefijo (aún hace falta definirlas todas)
  * (refactor) Extraer código del helper `filterTailwindClasses` a la nueva clase `TailwindClassFilter` para mejorar la legibilidad
  * Prevenir casuística de que una `$specialClass` esté en una variante en las `$custom_class`
  * Nueva propiedad `$groups` para poder forzar a qué grupo pertenece una clase independientemente de los guiones que tenga (por ejemplo para que `bg-white` pueda reemplazar a `bg-blue-500`)
* (fix) Comprobar `is_null` antes del `strtolower` en el método `checkPermittedValues()` de la clase `ContractEnumVo` para evitar error cuando la propiedad `$caseSensitive` es `false`
* (fix) Añadir el `{!! Renderer::css() !!}` en la vista `pages/login/fake/index.blade.php` para que renderice el css del propio paquete en lugar de usar la url hacia `tailwindcss@2.2.19`
* (fix) corregido el helper `get_shadow_classes()` (ruta errónea de la variable `active_shadows`)
* (fix) Cambiar los `redirect('/')` del `AuthController.php y HexagonalController.php` por `redirect(appUrl())` para que se pueda redirigir la petición correctamente a la base de la aplicación incluso cuando esta esté dentro de un `path`

## [v0.16.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.15.0-beta.0...v0.16.0-beta.0) - 2025-02-27

### Added

* permission: !!!Nueva funcionalidad para poder pasarle parámetros a los métodos `is()` y `can()` del `UserEntity` para los roles que son querys y requieran recibir parámetros
* (refactor) Exceptions: Mover el renderizado de la vista de errores de Laravel al nuevo helper `getHtmlLaravelDebugStackTrace()`
* permission: Nuevos Middlewares para poder comprobar los Permisos y Roels en las rutas con los alias `userCan:` y `userIs:` (nueva excepción `UnauthorizedException`)
* permission: Nuevo método `is()` en el trait `EntityHasPermissions.php` para poder comprobar si un usuario tiene un rol
* permission: Nueva funcionalidad de Roles y Permisos (primera version -> migraciones, modelos, entidades, colecciones, repositorios, traits)

### Changed

* (breaking) Exceptions: !!!Modificar `$exceptions->render(HexagonalException)` para que con el `DEBUG=true`, en las `AbortException` renderice siempre la `getHtmlLaravelDebugStackTrace()` y solo deje a Laravel encargarse de renderizar cuando sea diferente de `BasicHttpException`. De esta forma nuestras BasicHttpException se renderizan con nuestra vista `hexagonal::pages.exceptions.error`
* Exceptions: Mejorar estilos de la layout de errores `minimal.blade.php`
* Exceptions: Añadir el texto del `StatusCode` como `$title` y mover el mensaje debajo del código como un subtítulo (se renderizan los estilos propios)
* Exceptions: Igualar la blade de las Excepciones con la que tiene Laravel internamente (con su misma layout)
* (breaking) (refactor) Exceptions: Mover y renombrar `resources/views/pages/custom-error.blade.php` a `resources/views/pages/exceptions/error.blade.php`
* Exceptions: Hacer que el `->render(HexagonalException)` solo deje renderizar a Laravel si es Debug o si la Excepción no es `BasicHttpException` (para que las `BasicHttpException` siempre usen nuestra vista `hexagonal::pages.custom-error`)
* (refactor) Exceptions: Ordenar métodos del `ExceptionHandler` en el orden en que Laravel los ejecuta para que se lea más claramente
* (refactor) Exceptions: Mover la lógica de del manejo de una excepción Http de la clase `AbortException` a la nueva clase `BasicHttpException` para que otras puedan extender de ella y devolver excepciones Http que extiendan de nuestra clase base `HexagonalException`
* (refactor) ServiceProvider: cambiar el `$kernel->appendMiddlewareToGroup()` por el `$router->pushMiddlewareToGroup()`
* (refactor) Cambiar el `returnType` fijo del método `AuthService::userEntity()` por un tipo genérico para facilitar la detección de tipos
* (refactor) Usar nombre completo de las clases en el `$singletons` del `HexagonalServiceProvider.php` en vez de usar los imports para una mejor lectura
* Auth: Cargar la relación de `roles` en el método `AuthService::userEntity()` (configurable con la nueva variable `hexagonal_auth.load_roles`)
* Auth: Tipar las clases `AuthService` (incluyendo la Interfaz y la Fachada) para indicar que puede devolver `null`
* Auth: Hacer que el método `AuthService::userEntity()` devuelva `null` si `auth()->user()` devuelve `null`
* Auth: Modificar clase `UserEntity.php` para que sea fácilmente heredable
* (breaking) Modificar el método `->contains()` de las colecciones (`ContractCollectionBase.php`) si recibe un callback le pase la instancia del `$item` original y no un `object` de PHP

### Fixed

* (fix) stubs: Cambiar el color del texto cuando es `dark` en la `home.blade.php`
* (fix) Layout: eliminado el `Content-Security-Policy` del `head` (lo que hace es poner HTTPS automáticamente en las rutas)
* (fix) Quitar la referencia al modelo `Src\Shared\Infrastructure\Models\User` en el `AuthController` (ahora se usa el helper `getUserClass()` que obtiene la clase de la configuración)

## [v0.15.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.14.1-beta.1...v0.15.0-beta.0) - 2025-02-17

### Added

* hexagonalStart: Nuevo método `modifyFile_PackageJson_toAddEngines()` para añadir la sección `engines` en el `package.json` y asi limitar las versiones necesarias
* !!! Añadir nuevo `$exceptions->render()` en el `ExceptionHandler.php` para renderizar manualmente los `ModelNotFoundException` para que todos los `findOrFail()` en local muestren la vista `trace` y en PRO muestren nuestra vita `custom-error` sin tener que envolverlos en un `tryCatch`
* Nuevo helper `concat_fields_with()`
* Nuevas traducciones añadidas
* layout: Nuevo parámetro `size` en el componente `hexagonal::button`
* layout: Nuevo componente `hexagonal::tabulator.buttons`
* layout: Nuevo método `get_shadow_classes()` que hace la comprobación de la configuración `hexagonal.active_shadows` (si están desactivadas en el componente `hexagonal::section` poner un borde)
* layout: Añadir configuración `hexagonal.active_shadows` para activar o no las sombras grandes en la `layout`
* layout: Añadir el color `gray` en el componente `hexagonal::button`
* layout: Nuevos componentes de iconos (`icon.pencil-square, icon.plus-circle, icon.x-circle`)
* Nuevo helper `getIconFullAttributes()` que concatena el `getIconClasses()` y `getOtherAttributes()` para no repetir tanto código en los componentes
* !!! Nueva funcionalidad en el método `createFromArray()` de la clase `ContractDataObject.php` para poder pasarle al `::fromArray()` un array con valores primitivos y que los tipos de los parámetros se instáncien automáticamente usando el `ReflectionClass` (por ahora se debe activar manualmente en cada DTO con la constante `REFLECTION_ACTIVE`)
* Nueva excepción genérica `AppException`
* layout: Nuevos componentes `hexagonal::tab` y `hexagonal::tab.item`
* layout: Nuevos iconos
* hexagonalStart: (example) Nuevo método `stubsCopyFolder_ResourcesFront()` para generar los archivos TS del front (después del `execute_NpxLaravelTsUtils()`)
* hexagonalStart: indicar en amarillo cuando es DEVELOP
* layout: Nuevos componentes `select, badge, heading, link y text`
* hexagonalStart: (example) Nuevo método `stubsCopyFiles_Config()` para generar las configuraciones iniciales
* Nuevos `ValueObjects` para guardar las fechas con formato `Timestamp` en las Entidades
* hexagonalStart: (example) Añadir el código para hacer la inversa del `modifyFile_ComposerJson_toAddHelperFilePath()` cuando el `$this->isReset()` es `true`
* hexagonalStart: (example) Nuevo método `modifyFile_ComposerJson_toAddHelperFilePath()` para añadir el helper
* hexagonalStart: Nuevo parámetro `$resourcesFolderRestored` para controlar que no se ejecute dos veces el mismo código.
* hexagonalStart: (example) Nuevo método `stubsCopyFolder_Seeders()` para generar los Seeders
* hexagonalStart: (example) Nuevo método `stubsCopyFolder_Factories()` para generar las Factorias
* hexagonalStart: (example) Nuevo parámetro `$keepMigrationsDate` en el `stubsCopyFiles_Migrations()` para poder mantener los nombres de las migraciones en la plantilla (se añade nueva variable en la config `hexagonal.keep_migrations_date`)
* hexagonalStart: (example) Añadida la opción `$reset` en el método `stubsCopyFiles_Migrations()`
* hexagonalStart: (example) Nuevo método `stubsCopyFiles_Migrations()` para generar las migraciones sin ejecutar el `vendor:publish`
* Stubs example: Crear unos ejemplos básicos para mostrar como funciona la arquitectura hexagonal (lista de Posts con Tags y administración de Tags)
  * Migraciones
  * Modelos
  * Entidades
  * Repositorios
  * Controllers
  * Vistas
  * Todo el código del front en TS (filtro + Tabulator editable)
* hexagonalStart: nuevo método `modifyFile_ConfigAuth_toUpdateModel()` para modificar el modelo de usuario para la autenticación
* hexagonalStart: Nuevo método `modifyFile_BootstrapApp_toAddMiddlewareRedirect()` para añadir `$middleware->redirectUsersTo('home');` en el `->withMiddleware`
* hexagonalStart: Actualizar el `DependencyServiceProvider.php` con los nuevos repositorios de los ejemplos
* hexagonalStart: Método `deleteDirectory_Models()` descomentado para borrar y restaurar la carpeta `app/Models` (añadido modelo `User` a los `stubs`)
* hexagonalStart: Nuevo método `stubsCopyFolder_Lang()` al comando `hexagonal:start` 
* hexagonalStart: Hacer que el comando `hexagonalStart` publique las nuevas configuraciones
* Auth: Nueva `Facade` `AuthService` para obtener el `userEntity` dinámicamente de la configuración
* Auth: Nueva config `config/hexagonal_auth.php` para configurar la entidad del usuario
* Auth: Nueva clase `UserEntity`
* Auth: Nueva vista `Landing Page` para hacer el login
* Auth: Nueva funcionalidad `fake login` para poder hacer Login con el `email`

### Changed

* public: new build
* Actualizar paquete `@kalel1500/laravel-ts-utils` a la version `^0.5.0-beta.0`
* (refactor) `package.json`: script `build-check` renombrado a `ts-build`
* dependencias de NPM actualizadas
* tsUtilsDevelop: actualizar archivos iniciales del front (`@kalel1500/laravel-ts-utils`)
* (breaking) Añadir validación para que todas las excepciones del dominio deban recibir un mensaje obligatoriamente
* (breaking) Mover las traducciones que se definían con `keys` a sus propios archivos de arrays (`art.php`, `database.php`, `error.php`, `field.php`, `service.php`) y dejar en el json las traducciones que si son frases
  * <details>
    <summary>Traducciones modificadas</summary>

      * `serverError`&rarr;`Server Error`
      * `database_notFoundRecords`&rarr;`deleted`
      * `database_notFoundRecordOfModel`&rarr;`deleted`
      * `database_notFoundRecordsOfModel`&rarr;`deleted`
      * `websockets_serviceInactive`&rarr;`k::service.websockets.inactive`
      * `websockets_failedActionMessage`&rarr;`k::service.websockets.failed_action_message`
      * `websockets_failedActionBladeMessage`&rarr;`k::service.websockets.failed_action_blade_message`
      * `queues_ServiceActive`&rarr;`k::service.queues.active`
      * `queues_ServiceInactive`&rarr;`k::service.queues.inactive`
      * `error_featureUnavailable`&rarr;`k::error.feature_unavailable`

    </details>
* config: Mover las configuraciones de los enlaces del `Navbar` y el `Sidebar` al nuevo archivo `hexagonal_links.php` para poder publicarlo de forma independiente
* config: Añadir el prefijo `HEXAGONAL_LAYOUT_` a las variables de entorno del archivo de configuración `hexagonal_layout.php`
* Añadir constructor a la excepción `HasRelationException` para recibir parámetros y setear un mensaje
* (refactor) layout: poner en minúscula las keys de los colores del componente `hexagonal::button`
* (breaking) !!!Cambio de clase base en `HexagonalException`: ahora extiende `Exception` en lugar de `DomainException`
* layout: Añadir sombras al `Navbar`, al `Sidebar` y al `Footer`
* layout: cambiar las sombras manuales `shadow-[0_0_5px_2px_rgba(0,0,0,0.3)]` por alias `shadow-h-2xl` (se configura en la nueva versión del paquete `laravel-ts-utils`
* hexagonalStart: (example) No ejecutar el comando `vendor:publish --tag 'hexagonal-config-auth'` si `$developMode===true` (se ha movido a los stubs el nuevo archivo de configuración `hexagonal_auth.php`)
* (refactor) hexagonalStart: mover todos los stubs a las carpetas `generate/simple` y `generate/front`
* layout: Intensificar sombra del componente `section`
* (refactor) Cambiar el método deprecado `appIsInDebugMode()` por el nuevo `debugIsActive()`
* stubs: `.env.local` actualizado
* stubs: Cambiar la ruta `/` de un `get` con callback al método `Route::redirect`
* stubs: Proteger rutas con el middleware `auth`
* (refactor) hexagonalStart: Extraer la lógica de restaurar los resources en el nuevo método `restoreResources()` y llamarlo también en el `stubsCopyFolder_Resources()`
* (refactor) hexagonalStart: mover validación de Laravel 11 del método estático `configure` al constructor para que se lance siempre
* (breaking) (refactor) serviceProvider: renombrar métodos de la clase `Version` para mejorar la legibilidad
* (refactor) serviceProvider: hacer ternario el `if` de las traducciones
* (refactor) serviceProvider: hacer las migraciones clases anónimas (ya que solo se ejecutan en versiones de laravel 9 o superiores)
* (refactor) serviceProvider: renombrar migración `states` a la fecha en la que se creó, ya que no es una original del framework
* hexagonalStart: Modificar el `publishHexagonalConfig()` para que se publique el config/hexagonal_auth.php` incluso en modo develop
* (breaking) hexagonalStart: Traducciones movidas del paquete a los `stubs` para facilitar el acceso a los mensajes de errores
  * <details>
    <summary>Traducciones que se han de definir en la aplicación</summary>

      * `E-Mail Address`
      * `Password`
      * `Remember Me`
      * `Login`
      * `Forgot Your Password?`
      * `Register`
      * `Name`
      * `Confirm Password`
      * `Reset Password`
      * `Reset Password Notification`
      * `You are receiving this email because we received a password reset request for your account.`
      * `This password reset link will expire in :count minutes.`
      * `If you did not request a password reset, no further action is required.`
      * `Please confirm your password before continuing.`
      * `Regards`
      * `Whoops!`
      * `Hello!`
      * `If you’re having trouble clicking the \':actionText\' button, copy and paste the URL below\ninto your web browser: [:actionURL](:actionURL)`
      * `If you’re having trouble clicking the \':actionText\' button, copy and paste the URL below\ninto your web browser: [:displayableActionUrl](:actionURL)`
      * `If you’re having trouble clicking the \':actionText\' button, copy and paste the URL below\ninto your web browser:`
      * `Send Password Reset Link`
      * `Logout`
      * `Verify Email Address`
      * `Please click the button below to verify your email address.`
      * `If you did not create an account, no further action is required.`
      * `Verify Your Email Address`
      * `A fresh verification link has been sent to your email address.`
      * `Before proceeding, please check your email for a verification link.`
      * `If you did not receive the email`
      * `click here to request another`
      * `All rights reserved.`

    </details>
* (breaking) config: Mover las configuraciones relacionadas con los enlaces del `Navbar` y el `Sidebar` al nuevo archivo `hexagonal_links.php`
* (breaking) config: Mover las configuraciones relacionadas con la `Layout` al nuevo archivo `hexagonal_layout.php`
* config: Añadir enlace al `Log Out` en el navbar
* layout: Pasar nueva variable `:is_post` en el componente `x-hexagonal::navbar.dropdown.link` para indicar que el item es un formulario y no un enlace
* (breaking) web: Meter las rutas en un grupo con el middleware `auth`
* (refactor) ServiceProvider: Mover los prefijos `hexagonal` del `registerRoutes()` de `HexagonalServiceProvider` a cada ruta para poderlo configurar a nivel de ruta

### Removed

* hexagonalStart: Eliminar método `modifyFile_DatabaseSeeder_toCommentUserFactory()`, ya que el archivo `DatabaseSeeder.php` ahora se genera desde los stubs
* Comentar la funcionalidad en el `HexagonalServiceProvider` que actualiza la fecha de las migraciones publicadas en versiones anteriores a Laravel 11

### Fixed

* (fix) añadir carpeta `stubs` en el `exclude` del tsconfig.json para que no compruebe esa carpeta durante el build
* (fix) layout: arreglar estilos componente `hexagonal::icon.user-profile` para que tenga un `with` fijo de 6, pero que se pueda sobreescribir (antes se definía solo en el link del dropdown y en otros sitios no se mostraba bien)
* (fix) compatibilityLaravel7: sol. error en el método `from()` de la clase `ContractModelId.php`, ya que en PHP 7.4 no se puede concatenar el acceso a una variable estática con la llamada a un método estático (asi: `static::MY_CONST::anyMethod()`)
* (fix) serviceProvider: solucionar error al renombrar las migraciones + renombrar solo las nuestras
* (fix) compatibilityLaravel7: cambiar el `$command->fail()` por el `$command->error()` en el `__construct` del `StartCommandService` ya que el método `fail()` solo existe en Laravel 11
* (fix) compatibilityLaravel7: no publicar migraciones en las versiones anteriores a Laravel 9 (ya que son clases anónimas)
* (fix) compatibilityLaravel7: Crear nuestro propio trait `InteractsWithComposerPackages` para no utilizar el de `Illuminate\Foundation` que en versiones antiguas no existe + adaptarlo para que acepte el parámetro `$isRemove`
* (fix) compatibilityLaravel7: no llamar al método `Blade::componentNamespace()` antes de la version de Laravel9
* (fix) solucionar error con los enlaces simples del navbar (no se seteaba el link aunque se configurara el nombre de la ruta)

### Deprecated

* (deprecate) Deprecar helper `appIsInDebugMode()` y crear el nuevo `debugIsActive()`

## [v0.14.1-beta.1](https://github.com/kalel1500/kalion/compare/v0.14.1-beta.0...v0.14.1-beta.1) - 2025-01-29

### Added

* Nuevos métodos `publishMigrations()` y `shouldRunMigrations()` en la clase `Hexagonal` para separar la lógica en el `HexagonalServiceProvider` y asi poder configurar las dos acciones por separado.

### Changed

* Renombrar migración de `CreateStatesTable` (se ha cambiado la fecha)
* Hexagonal:
  * (refactor) Tipar las propiedades de la clase `Hexagonal` y cambiar los `static::` por `self::`, ya que es `final`
  * (refactor) renombrar propiedades de la clase `Hexagonal` y formatear código
  * (refactor) ordenar métodos de la clase `Hexagonal`
  * (refactor) eliminar comentarios para simplificar la clase
* Renombrar migración de `Sessions` a `Users` y añadir la creación de `users` y `password_reset_tokens`
* Renombrar las migraciones de `Cache` y `Jobs` como vienen en `Laravel 11`

## [v0.14.1-beta.0](https://github.com/kalel1500/kalion/compare/v0.14.0-beta.0...v0.14.1-beta.0) - 2025-01-29

### Added

* Nuevo helper `normalize_path()`
* Nuevo método `updateNameOfMigrationsIfExist()` en el `HexagonalServiceProvider` para actualizar la fecha de las migraciones publicadas en versiones anteriores a `Laravel 11`

### Changed

* (literal) Nombre del paquete `@kalel1500/laravel-ts-utils` corregido en el string del comando de inicio
* README.md: Títulos mejorados + espacios eliminados + textos traducidos
* README.md: Añadida la información para publicar los archivos del paquete
* (refactor) Método `removeProviderFromBootstrapFile()` movido al principio de la clase `HexagonalServiceProvider`

## [v0.14.0-beta.0](https://github.com/kalel1500/kalion/compare/v0.13.0-beta.3...v0.14.0-beta.0) - 2025-01-28

### Added

* Nuevo trait `CountMethods` para contar los métodos que tiene una clase
* Nueva clase `Version` para centralizar todas las comparaciones de versiones (tanto de laravel como PHP)

### Changed

* hexagonalStart:
  * actualizar dependencia `@kalel1500/laravel-ts-utils` a la versión `^0.4.0-beta.10`
  * configurar las versiones de las dependencias de NPM en la configuración (`config/hexagonal`)
* Dependencias de NPM actualizadas
* layout:
  * Establecer un ancho y alto fijos a la imagen del logo de la App para prevenir salto de imagen (por si tarda en cargar)
  * (refactor) simplificar lógica extension del Javascript en el `welcome.blade.php`
  * cambiar origen logo Flowbite a local (con la directiva `@viteAsset()`) en vez de apuntar a internet
* stubs:
  * actualizar archivos a la version 11.6 de `laravel/laravel`
  * guardar las imágenes en el paquete `hexagonal` en lugar de en el `@kalel1500/laravel-ts-utils`
* hexagonalStart:
  * Nuevo método `modifyFile_PackageJson_toAddNpmDependencies()` para instalar el paquete `@kalel1500/laravel-ts-utils` en `dependencies` + añadir condición para eliminar propiedad si queda un array vacío
  * Nuevo parámetro `$simple` para poder limitar la instalación a solo lo necesario para un backend o una api
  * Separar método `execute_NpmInstallAndNpmRunBuild()` en dos (`execute_NpmInstall()` y `execute_NpmRunBuild()`)
  * Extraer el código repetido de `execute_NpmInstall()` y `execute_NpmRunBuild()` al método `execute_Process()`
  * Automatizar lógica de los números para no tener que pasarlo por parámetro en la ejecución de cada método
  * Propiedad `$packageInDevelop` renombrada a `$developMode`
  * Nuevo método `execute_NpxLaravelTsUtils()`
  * Quitar condición `&& !$this->reset` para cortar la ejecución en `developMode` del método `stubsCopyFile_AppServiceProvider()`
  * Añadir condición `$developMode` en el método `execute_ComposerRequire_toInstallComposerDependencies()` (para que no se instale cada vez)
  * Documentar y tipar métodos privados
  * Pintar mensaje inicial del método `execute_Process()` solo si no es `null`
  * Nuevo método `execute_gitAdd()`
  * Mejorar método `createEnvFiles()` para que el `reset` solo elimine el `.env.local` y regenere el `.env` y el `.env.example` en base al archivo que ahora se guarda en `stubs/original/.env.example` y después genere la key
  * Usar el nuevo trait `CountMethods` para contar los pasos del `StartCommandService` en vez de pasarlo manualmente por el constructor
  * Añadir las condiciones del parámetro `$this->simple` para no ejecutar los métodos relacionados con el paquete `@kalel1500/laravel-ts-utils` cuando se pasa el parámetro `--simple`
  * Obtener la configuración `hexagonal.package_in_develop` de la nueva variable de entorno `env('HEXAGONAL_PACKAGE_IN_DEVELOP', false)`
  * No sobreescribir el archivo `.env` si el parámetro `$this->developMode` es `true` para poder configurarlo en la variable `HEXAGONAL_PACKAGE_IN_DEVELOP` del `.env`
  * Nuevo método `stubsCopyFolder_Images()`
  * Unificar métodos `stubsCopyFolder_Views()` y `stubsCopyFolder_Images()` en `stubsCopyFolder_Resources()`
  * Añadir condición ` || $this->simple` al deshacer los métodos del front para que se pueda lanzar el `--simple` después del full y que siga funcionando:
    * -`modifyFile_PackageJson_toAddNpmDevDependencies`
    * -`modifyFile_PackageJson_toAddNpmDependencies`
    * -`modifyFile_PackageJson_toAddScriptTsBuild`
    * -`execute_NpxLaravelTsUtils`
  * Nuevo método privado `isReset($isFront)` para poder definir que métodos pertenecen al front y mover la lógica del `$this->simple` dentro de este nuevo método
  * Añadir el archivo `resources/js/app.js` a los stubs con la compilación de las imágenes
* development-tips: añadida información del `composer.json` para instalar la versión `dev-master` del paquete con un enlace durante el desarrollo
* tsUtilsDevelop: instalado el nuevo paquete `@kalel1500/laravel-ts-utils` y ejecutado el comando `npx laravel-ts-utils` (se han actualizado los imports de los archivos `.ts`)
* (breaking) Dejar de soportar la version `7.2.5` de PHP (ahora como mínimo la `7.4`)
* hexagonalStartReset:
  * (refactor) mejorar método `createEnvFiles()` (para facilitar el borrado)
  * (refactor) mejorar método `modifyFile_DatabaseSeeder_toCommentUserFactory()` (hacerlo mas genérico)
  * Añadir código para revertir cada método (cuando recibamos el parámetro `--reset`)
  * (refactor) mejorar método `modifyFile_JsBootstrap_toAddImportFlowbite()` (hacerlo mas genérico)
  * Métodos reordenados
  * (refactor) mejorar método `modifyFile_ComposerJson_toAddSrcNamespace()` (para facilitar el borrado y eliminar orden)
  * Identar los mensajes y añadir prefijo con el número de la tarea y el total de tareas
  * Comentar los métodos que no se utilizan en vez de llamarlos y comentar el contenido
  * Renombrar propiedad `$skipHarmlessMethods` por `$packageInDevelop` y añadir la configuración en el `config/hexagonal.php`
  * Desactivar los siguientes métodos cuando se ha configurado a true la variable $packageInDevelop en la config` ->
    * -`publishHexagonalConfig()`
    * -`stubsCopyFile_AppServiceProvider()`
    * -`modifyFile_Gitignore_toDeleteLockFileLines()`
    * -`execute_NpminstallAndNpmRunBuild()`
* hexagonalStartReset:
  * Añadir parámetro `--reset` al comando `hexagonal:start`
  * (refactor) Mejorar estructura rutas archivos para evitar repeticiones
* hexagonalStartRelaunch:
  * `publishHexagonalConfig()` -> forzar republicación de la configuración eliminando la actual
  * Cambiar `addCommentIgnoreMigrationsInAppServiceProvider()` por `stubsCopyAppServiceProvider()` ya que es más fácil tener el archivo creado en `stubs` que hacer el regex
  * (fix) arreglar método `addHexagonalExceptionHandlerInBootstrapApp()` (no funcionaba siempre)
  * Añadir validación de la versión de Laravel 11 en los métodos `addDependencyServiceProviderToBootstrapFile()` y `addHexagonalExceptionHandlerInBootstrapApp()`
  * No permitir lanzar el comando en versiones de Laravel inferiores a Laravel 11
  * (fix) prevenir error al relanzar el método `commentUserFactoryInDatabaseSeeder()`
  * Métodos renombrados con `_` para separar los conceptos
  * (fix) Prevenir error al relanzar el método `modifyFile_JsBootstrap_toAddImportFlowbite()`
  * (fix) Sol. error al ejecutar el método `$this->command->requireComposerPackages()` desde el servicio (se ha movido al comando, ya que el trait no se pasa con el $this)
  * Prevenir `execute_ComposerRequire_toInstallComposerDependencies()` para que no se ejecute si ya está instalado
  * Añadir propiedad `$skipHarmlessMethods` para poder saltar los comandos de instalación durante el desarrollo
  * Nuevo método `restoreFilesModifiedByPackageLaravelTsUtils()` en el `HexagonalStart.php` para deshacer el comando `npx laravel-ts-utils` por si se relanza el `hexagonal:start` después del npx del paquete de JS
  * (refactor) Usar las rutas con los métodos `stubsPath()` y `originalStubsPath()` en vez de concatenarlas
* hexagonalStartReset:
  * Mover los archivos de `stubs` a la carpeta `stubs/generate`
  * Añadir los archivos originales en la carpeta `stubs/original`
* hexagonalStartRoutes: Comprobar la versión de php para las rutas
* Tags de las versiones renombrados

### Fixed

* (fix) añadir validaciones `!$this->app->runningInConsole() && !empty(config('app.key'))` al registrar el middleware `AddPreferencesCookies` en el `HexagonalServiceProvider` (para solucionar error cuando la variable `APP_KEY=` está vacía y en el `AppServiceProvider` se llama a `Hexagonal::configure()->enablePreferencesCookie()`)
* (fix) sol. error en la macro `@mergeTailwind()` cuando las clases tienen espacios (se ha añadido `array_filter` después del `explode`)
* (fix) eliminar tipado del parámetro $code de la clase `ExceptionContextDo.php`, ya que puede ser string (en las excepciones de eloquent)
* (fix) sol. error en el método `translatedValue()` de la clase `ContractEnumVo` cuando el valor del `enum` es `null`

## [v0.13.0-beta.3](https://github.com/kalel1500/kalion/compare/v0.13.0-beta.2...v0.13.0-beta.3) - 2025-01-13

### Changed

* Nuevo método `getResponse()` en la `HexagonalException` para poder definir la respuesta completa en cada `Exception` (nuevo parámetro `$custom_response` en el `ExceptionContextDo` para usarlo en el `toArray()`)
* Refactor: renombrar método `toArrayForDebug()` de `ExceptionContextDo` a `arrayDebugInfo()` y hacer que solo devuelva la info del debug para mergearlo después y ahorrar código
* Refactor: Mover todo el código de la clase `HexagonalStart` al nuevo servicio `StartCommandService` y llamar a los métodos en cadena en el método `handle()`
* Nueva Macro `mergeTailwind` en la clase `ComponentAttributeBag` para poder usar el `$attributes->mergeTailwind(...)` en los componentes

## [v0.13.0-beta.2](https://github.com/kalel1500/kalion/compare/v0.13.0-beta.1...v0.13.0-beta.2) - 2024-11-26

### Changed

* Paquete `laravel-ts-utilities` actualizado a la version `1.3.0-beta.7` 
  * (se ha añadido la funcionalidad de rotar las flechas de los dropdowns del sidebar)
  * (se ha corregido error cuando no hay sidebar)
* enlaces: ajustar estilos del sidebar collapsed para visualizar mejor los dropdowns
* enlaces: rotar flecha de los dropdowns cuando están abiertos
* enlaces: reorganizar enlaces iniciales
* enlaces: permitir varios niveles de dropdowns
* Añadir el `$attributes->merge(['class' => ...])` en el componente `<section>` para poder añadirle clases al componente desde cada vista
* Refactor: `NavigationItem` movida a `...Objects\DataObjects\Layout\Contracts`
* (breaking) Refactor: Colecciones movidas de `Src\Domain\Objects\Collections` a sus respectivas carpetas:
  * `Src\Domain\Objects\Entities\Collections` (`Entities`)
  * `Src\Domain\Objects\ValueObjects\EntityFields\Collections` (`ModelId`)
  * `Src\Domain\Objects\ValueObjects\Primitives\Collections` (`Vo`)
  * `Src\Domain\Objects\DataObjects\Layout\Collections` (`Items layout`)
* Hacer clase `NavigationItem` abstracta
* Paquete `laravel-ts-utilities` actualizado a la versión `1.3.0-beta.5` (se ha solucionado el warning de Vite de la compilación)

### Fixed

* (fix) Cambiar los `new self()` por `new static()` en los métodos `createFromArray()` de las entidades para evitar errores en las relaciones al extender las entidades
* (fix) Quitar el `final` de todos los Modelos, Entidades, Colecciones y Repositorios para poder extenderlos desde la aplicación
* (fix) arreglar error en la directiva `@viteAsset`
* (fix) comprobar si el objeto es de tipo `Enum` en el `fromArray()` de la clase `ContractCollectionDo`

## [v0.13.0-beta.1](https://github.com/kalel1500/kalion/compare/v0.12.0-beta.1...v0.13.0-beta.1) - 2024-11-26

### Added

* docs: Nuevo archivo `todo-list.md` con las siguientes tareas del paquete
* stubs:
  * añadir nuevo `web_php_old.php` adaptado al `PHP < 8` (en el futuro se añadirá una condición en el comando `hexagonal:start`)
  * añadir blade `welcome.blade.php`, ya que tras las instalaciones hay que comprobar la extension del archivo JS al usar la directiva `@vite()`
* cookies:
  * Nuevo Middleware `AddPreferencesCookies.php` que genera las cookies (si no existen) con las preferencias del usuario por defecto 
  * Añadir código para registrar el middleware en el `HexagonalServiceProvider.php`
  * Nuevas variables de configuración para las cookies y las preferencias del usuario
  * Nuevo servicio `CookieService` con la lógica de la creación de la cookie para poder reutilizarla desde la aplicación
  * Nueva ruta `/cookie/update` (controller `AjaxCookiesController`) para actualizar la cookie por ajax
  * Nueva clase `CookiePreferencesDo` para simplificar el código y el flujo de la clase `CookieService`
  * Hacer que por defecto el `sidebarCollapsed` del `Layout/App` se configure globalmente (`config('hexagonal.sidebar_collapsed_default')`) y solo usar los items si `config('hexagonal.sidebar_state_per_page') === true`
  * Nueva variable $darkMode en `Layout/App` (`hexagonal.dark_mode_default`) para configurar por defecto el modo oscuro
  * Añadir nueva lógica en `Layout/App` para establecer las variables `$darkMode` y `$sidebarCollapsed` según las cookies recibidas (si están habilitadas)
  * Leer variables de configuración de las cookies del archivo `.env`
  * (fix) comprobar la config del dark-mode al pintar los iconos `theme-toggle`, ya que por defecto estaban ocultos a la vez
  * Nueva vista de ejemplo `example/modify-cookie` con botones para modificar la cookie desde el front (código TS)

### Changed

* Paquete `laravel-ts-utilities` actualizado a la version `1.3.0-beta.4`
* docs: archivo `development-tips.md` actualizado con el regex para excluir carpetas al comparar dos proyectos
* Layout:
  * (refactor) ordenar head del componente `layout/app`
  * Modificar font-weight de los enlaces del sidebar cuando está colapsado
  * Componente `icon.user` renombrado a `icon.user-profile`
  * icons: 
    * Creados nuevos componentes para los iconos
    * Nueva ruta `example/icons` con la vista de todos los iconos disponibles
    * Modificar los iconos para que reciban los `$attributes`, las propiedades `strokeWidth`, `flowbite` y `outline` y estructurarlos para poder añadir los tres tipos de iconos
    * Cambiar todos los iconos de SVG a los nuevos componentes (nuevo componente `<x-render-icon>` para poder renderizar por el componente, el nombre, o el nombre con la clase separados por `;`
  * Nuevos enlaces añadidos al Sidebar con todas las rutas definidas hasta ahora
  * (fix) Corregir títulos de las páginas
  * stubs: Ponerle nombre a la ruta `welcome` (para poder acceder a ella desde el sidebar)
* stubs: Cambios ruta `/home` 
  * renombrar y mover controller de `Src\Home\Infrastructure\HomeController` a `Src\Shared\Infrastructure\Http\Controllers\DefaultController` 
  * renombrar método de `index` a `home` 
  * renombrar y mover vista de `pages.home.index` a `pages.default.home` 
  * renombrar nombre de ruta de `home.index` a `home` 
  * Añadir texto `Hola mundo` en la vista `home.blade.php`
* Añadir validación en la migración `create_states_table` para comprobar que no exista la tabla `states` antes de crearla
* Nuevos métodos `fromJson()` `toJson()` y `__toString()` en la clase `ContractDataObject.php` + hacer que implemente la interfaz `Jsonable`
* Cambios servicio `Hexagonal.php`:
    * (breaking) Modificar clase `Hexagonal.php` para hacer que sea configurable en cadena
    * (breaking) Establecer valor `$runsMigrations` por defecto a `false` para que por defecto no se ejecuten las migraciones del paquete y haya que activarlas manualmente desde la aplicación
    * Añadir configuración en la clase `Hexagonal` para activar las Cookies de las preferencias que por defecto están desactivadas
* (breaking) Mover la carpeta `Controllers` dentro de `Http`
* Cambios en el `HexagonalServiceProvider`:
  * Añadir nueva publicación en el `registerPublishing()` del `HexagonalServiceProvider.php` para permitir publicar el componente `layout/app` de forma independiente con el tag `hexagonal-view-layout`, ya que es el componente que más se puede querer editar
  * (fix) Cambiar validación `shouldRegistersRoutes()` por `shouldRunMigrations()` al publicar las migraciones
* Comando `hexagonal:start`
  * Modificar el comando `hexagonal:start` para que no elimine la carpeta `app/Models`
  * (fix) Añadir la ruta completa a la clase `Hexagonal` al añadir la línea `Hexagonal::ignoreMigrations()` al `AppServiceProvider` en el comando `hexagonal:start` para no tener que importar la clase
  * Descomentar la línea `Hexagonal::ignoreMigrations()` en el comando `hexagonal:start` para que por defecto se ignoren las migraciones del paquete
  * (fix) Añadir las clases de los componentes al publicar las vistas en el comando `hexagonal:start`
  * adaptar escritura del `AppServiceProvider` a la nueva forma de configuración del paquete (y hacer que por defecto esté comentada)

### Fixed

* (fix) Arreglar directiva blade `@viteAsset`, ya que debe ejecutar el código en la vista y no al declarar la directiva (funcionaba solo porque le pasaba un parámetro estático)
* (fix) Definir manualmente los archivos en los que tailwind tiene que buscar las clases al compilar el css
* stubs: (fix) sol. error en la ruta del import `DefaultController`
* (fix) solucionar error vite poniendo el `publicDir` a `false` (ya que coincide con el `outDir`)
* stubs: (fix) corregir nombre ruta /home (`home.index`) para que sea coherente con el paquete del front

## [v0.12.0-beta.1](https://github.com/kalel1500/kalion/compare/v0.11.0-beta.2...v0.12.0-beta.1) - 2024-11-11

### Added

* Añadidas las traducciones en español (del paquete `Laraveles/spanish`)
* Publicadas las traducciones de laravel en el paquete

### Changed

* (breaking) Renombrar propiedad `$allowNull` por `$nullable` y método `checkAllowNull()` por `checkNullable()` (en todas las clases que los usan)
* (breaking) Eliminar helpers innecesarios `HTTP_...()` ya que son constantes que están definidas en la clase `Symfony\Component\HttpFoundation\Response`
* (breaking) Eliminar propiedades `$reasonNullNotAllowed`, `$mustBeNull` y `$reasonMustBeNull` y simplificar lógica `checkAllowNull()` de la clase `ContractValueObject` (se ha movido la lógica a la aplicación que la usa, ya que es un caso concreto de esa aplicación)
* (phpdoc) Añadir el tipo de retorno `null` en el PhpDoc del método `CollectionEntity::fromArray()`
* (breaking) Modificar parámetro `$isFull` de las entidades para que se pueda pasar un `string` con el nombre del método que queramos usar para obtener las propiedades calculadas de la entidad al hacer el `toArray()`
* Añadir la propiedad `$datetime_eloquent_timestamps = 'Y-m-d\TH:i:s.u\Z'` en el helper `MyCarbon`
* Añadir el `->setTimezone()` en el método `carbon()` de la clase `ContractDateVo` (por si es una fecha UTC) y guardar en la propiedad `$valueCarbon` para evitar hacer el cálculo varias veces
* Nuevo método `from()` en la clase `ContractDateVo` para poder crear las fechas con formato `timestamp` (de Eloquent) que se formatean con el timezone UTC en el `toArray()`
* (phpdoc) simplificar return types en los PhpDoc (cambiar varios `@return T` por `@return static` o `@return $this`)
* Añadir `@stack('css-variables')` y `@stack('styles')` en el componente `layout/app.blade.php` para poder añadir CSS adicional en cada página

### Fixed

* (fix) Prevenir error si el método `CollectionEntity::fromArray()` recibe un `null`
* (fix) Sobreescribir método `new()` en la clase `ContractDateVo` para pasar el parámetro `$formats` al constructor

## [v0.11.0-beta.2](https://github.com/kalel1500/kalion/compare/v0.11.0-beta.1...v0.11.0-beta.2) - 2024-11-11

### Added

* docs: `code-of-interest` -> código interesante para añadir limitaciones a las peticiones por API (`limit-api-action.md`)
* stubs: Nueva carpeta `stubs` con todos los archivos necesarios en el comando `HexagonalStart`
* Nuevo comando (`HexagonalStart`) creado para crear los archivos iniciales en la aplicación
  <details>
  
    - creados: 
      - crear provider `app/Providers/DependencyServiceProvider.php`
      - crear vista `resources/views/pages/home/index.blade.php`
      - crear controlador `src/Home/Infrastructure/HomeController.php`
      - crear servicio `src/Shared/Domain/Services/RepositoryServices/LayoutService.php`
      - crear envs `.env`, `.env.local` y `APP_KEY` generada
      - publicar configuración `config/hexagonal.php` generada
    - eliminados:
      - eliminar los archivos `.lock` del `.gitignore`
      - eliminar carpeta `app/Http`
      - eliminar carpeta `app/Models`
      - eliminar archivo `CHANGELOG.md`
    - modificados: 
      - añadir `DependencyServiceProvider` en `/bootstrap/providers.php`
      - añadir `ExceptionHandler` en `/bootstrap/app.php`
      - añadir dependencias de NPM en el `package.json`
      - añadir script `ts-build` en el `package.json`
      - instalar `tightenco/ziggy`
      - añadir namespace `Src` en el `composer.json`
      - añadir rutas iniciales en `routes/web.php`
      - añadir configuración inicial en `tailwind.config.js`
      - comentar User factory en `database/seeders/DatabaseSeeder`
      - importar `flowbite` in `resources/js/bootstrap.js`
      - añadir comentario `HexagonalService::ignoreMigrations()` en el `app/Providers/AppServiceProvider.php`
    - otros:
      - añadir comandos `composer dump-autoload`, `npm install` y `npm run build`

  </details>

### Changed

* docs: `development-tips.md` -> añadir comandos para eliminar un tag
* Nuevo método estático `fromId()` en el trait `WithIdsAndToArray` para poder instanciar un `BackedEnum` a partir del `Id`
* Rutas: Añadir la ruta `hexagonal.root` en el componente `navbar.brand`
* Rutas: Añadir las rutas `hexagonal.queues.queuedJobs` y `hexagonal.queues.queuedJobs` en la configuración del `sidebar`
* Rutas: Cambiar `route('default')` de la vista `jobs.blade.php` por `route('hexagonal.root')` para no depender de que la aplicación tenga creada la ruta `default`
* Rutas: Crear nueva ruta `/root` que hace una redirección hacia `/`
* Rutas: Clase `TestController` renombrada a `HexagonalController`
* Añadir middleware `web` en las rutas del paquete

### Fixed

* (fix) añadir el icono al breadcrumb del example2.blade.php (que se perdió en algún momento)
* (fix) Sol. error al obtener los `$links` para comprobar `$this->sidebarCollapsed` -> cambiar `hexagonal.sidebar_links` por `hexagonal.sidebar.items`
* (fix) Prevenir errores cuando en la configuración no hay `navbar.items`, `sidebar.items` o `sidebar.footer`

### Removed

* renderer: eliminar ruta y vista `testVitePackage`, ya que ahora se hace de otra forma y ya está funcionando en el Layout

## [v0.11.0-beta.1](https://github.com/kalel1500/kalion/compare/v0.10.0-beta.2...v0.11.0-beta.1) - 2024-11-06

### Changed

* Añadir parámetro $formats en el constructor de la clase `DateVo`
* Adaptar el método `checkFormat()` de la clase `MyCarbon` para validar zeros y Crear nuevo método `checkFormats()` para validar un array de formatos
* !!! Añadir propiedad `$allowZeros` para poder pasarle fechas con zeros.
* !!! (breaking) Modificar propiedad `$formats` de `ContractDateVo` de `String` a `Array` para que acepte varios formatos
* (breaking) Eliminar formateo de fecha en el constructor de la clase `ContractDateVo` para mantener la integridad de los datos
* Añadir nuevo formato `$datetime_startYear_withoutSeconds` en la clase `MyCarbon`
* Poner un valor por defecto a la propiedad `$format`
* !!! (breaking) Modificar segundo parámetro constructor de `ContractDateVo` para recibir el formato

## [v0.10.0-beta.2](https://github.com/kalel1500/kalion/compare/v0.10.0-beta.1...v0.10.0-beta.2) - 2024-11-06

### Changed

* Renombrar migraciones y validar que no existan antes de crearlas para evitar conflictos con las migraciones del proyecto
* Mover la directiva @routes encima de los scripts
* !!!Renderer: Insertar CSS y JS compilado en el `layout` en lugar de usar directive `@vitePackage` para no tener que generar una ruta laravel que sirva los archivos

### Fixed

* (fix) Prevenir error al llamar al `favicon.ico` con `Vite::asset` en el `layout` usando la nueva directiva `@viteAsset` que contiene un tryCatch
* (fix) Prevenir error al llamar al JS con `@vite()` en el `layout` comprobando que exista un archivo `.ts` en el proyecto (usar extension `.js` si no existe)

## [v0.10.0-beta.1](https://github.com/kalel1500/kalion/compare/v0.9.0-beta.3...v0.10.0-beta.1) - 2024-11-05

### Changed

* <u>**¡¡¡(breaking)!!!**</u> Permitir que los ValueObjects que no son NULL, estén vacíos (`empty()`) para mantener la integridad de los datos
* <u>**¡¡¡(breaking)!!!**</u> Dejar de limpiar el value en la clase `ContractStringVo` para mantener la integridad de los datos
* comentarios añadidos en el método `checkAllowNull()` de la clase `ContractValueObject`
* (phpdoc) añadir tipos dinámicos en PhpDoc con `@template` en las clases de las colecciones
* (refactor) eliminar condición innecesaria en `ContractCollectionEntity::fromData()`
* (refactor) ordenar código validaciones del método `ContractCollectionEntity::fromData()`

### Removed

* eliminar código comentado
* eliminar código duplicado en la clase `ContractModelId`

### Fixed

* (fix) prevenir errores al añadir validaciones en los métodos `fromData()` de las colecciones para validar que las constantes siempre tengan un valor definido
* (fix) Prevenir error cuando se crea un StringVo con el valor `''` (añadida propiedad `protected $allowNull = false` en los ValueObjects que no deban permitir null)

## [v0.9.0-beta.3](https://github.com/kalel1500/kalion/compare/v0.9.0-beta.2...v0.9.0-beta.3) - 2024-11-05

### Added

* Nuevas clases `UnsignedInt` (tanto primitivas como de Entidad) para tener un ValueObject que solo acepte números positivos

### Changed

* Actualizar dependencia de npm `laravel-ts-utilities` a la versión `1.3.0-beta.1` + actualizar identación archivos
* Permitir que la clase `ContractIntVo` tenga números negativos (quitar de la validación el `$value < 0`)

### Fixed

* (fix) incluir la validación `checkAllowNull()` en el método `ensureIsValidValue` de la clase `ContractModelId`
* (fix) adaptar método `ensureIsValidValue()` de `ContractModelId` a la clase padre haciendolo `protected` y renombrando la variable `$id` por `$value`

## [v0.9.0-beta.2](https://github.com/kalel1500/kalion/compare/v0.9.0-beta.1...v0.9.0-beta.2) - 2024-11-04

### Added

* Nuevos Value Objects `ModelIdZero` y `ModelIdZeroNull` para poder crear ids permitiendo que el valor sea igual a `0`

### Changed

* Actualizar PhpDoc del método `ContractModelId::from()` con un `@return T` (de la template definida en la clase -> `@template T of ContractModelId`)
* Adaptar código de `PHP 8` a `PHP 7.2.5` (cambiar `match` en los componentes y arrow function en trait `WithIdsAndToArray`)
* !!!Rollback versiones mínimas de `PHP` y `Laravel`. Volver a añadir las versiones (`^7.2.5|^8.0|^8.1`) de php y las versiones (`^7.0|^8.0`) de laravel
* Añadir variable `protected $minimumValueForModelId` en la clase `ContractModelId` para poder sobreescribirla desde fuera creando otras clases que extiendan de ella. Por defecto se mantiene el valor de la configuración `config('hexagonal.minimum_value_for_model_id')`
* Usar las variables estáticas para obtener la clase al hacer el new `ModelId...()` en el método `ContractModelId::from()` para poder crear otras clases que extiendan de `ContractModelId`
* Añadir configuración `hexagonal.minimum_value_for_model_id` para establecer el valor mínimo permitido en el value object `ModelId`
* config: Comentario Layout terminado en `config/hexagonal.php`
* docs: Añadido código interesante para formatear los logs como JSON

### Fixed

* (fix) corregir gramática comentario
* (fix) corregir error al pasar el antiguo parámetro HTTP_CODE en el constructor de la clase `UnsetRelationException`

## [v0.9.0-beta.1](https://github.com/kalel1500/kalion/compare/v0.8.0-beta.1...v0.9.0-beta.1) - 2024-10-31

### Added

* Nuevo Enum `EnumWIthIdsContract` y Nuevo Trait `WithIdsAndToArray` para los ValueObject de tipo Enum
* public: new build
* Nueva vista con código js para comparar dos bloques HTML
* Nuevas vistas (blades) con ejemplos de Tailwind
* Crear y compilar todo el JS y CSS necesario para las vistas internas del paquete (con nueva directiva `@vitePackage()`)
* Instalar paquete `laravel-ts-utilities` para poder compilar js y css propios del paquete
* Docs: Nuevos archivos con código interesante
* Nueva interfaz `LayoutServiceContract` (para que al crear el servicio en la aplicación, tenga todos los métodos)
* Nuevos componentes para crear una Layout inicial en tailwind:
  * Componente Layout
  * Componente Navbar
  * Componente Sidebar
  * Componente Footer
  * Enlaces Navbar y Sidebar definidos en la configuración `config/hexagonal.php`
* Nuevos componentes blade reutilizables en Tailwind

### Changed

* Establecer la variable de entorno `HEXAGONAL_BROADCASTING_ENABLED` por defecto a `false`
* <u>**¡¡¡ (breaking) !!! Subir versiones mínimas de `PHP` y `Laravel` a `^8.2` y `^11.0` respectivamente**</u>
* (refactor) Se utiliza el método `toArrayDynamic()` en los métodos `toArrayDb()` y `toArrayWith()` de la clase `ContractCollectionEntity`
* Se ha añadido el método `toArrayDynamic()` en la clase `ContractCollectionBase` para facilitar la creación de otros métodos `toArray...()` en otras entidades y colecciones
* Se han añadido las propiedades `$primaryKey` e `$incrementing` en la clase `ContractEntity` para controlar el `id` en el método `toArrayDb`
* (breaking) Hacer que `HexagonalException` extienda de `DomainException` en vez de `RuntimeException`
* (refactor) Renombrar `DomainException` a `HexagonalException`
* Añadir método `toArrayVo()` en la clase `ContractDataObject`
  <hr/>
* (refactor) Ordenar Rutas en el `routes/web.php`
* (refactor) importar los controllers en las Rutas en el `routes/web.php`
* (refactor) Mover vistas a la carpeta `pages` (para separarlas de los componentes)
* Cambiar los imports por rutas absolutas en el `web.php`
* Separar los Controllers en las carpetas `Ajax` y `Web`
* Hacer que la clase `AbortException` extienda de la interfaz `HttpExceptionInterface` para que Laravel la trate como una excepción Http
* (breaking) Renombrar el helper `abortC` a `abort_d` ya que es el abort del dominio
* (breaking) Renombrar la clase `GeneralException` a `AbortException` ya que se entiende mejor su propósito
* Añadir la constante `MESSAGE` en la clase `BasicException` para poder definir un mensaje por defecto en cada excepción que herede de esta clase

### Fixed

* (fix) Quitar prefijo `hexagonal` de la ruta de test ya que el paquete ya lo añade automáticamente
* (fix) Prevenir error del helper `getUrlFromRoute()` cuando la ruta no existe
* (fix) Añadir modo estricto en la interfaz `Relatable`

## [v0.8.0-beta.1](https://github.com/kalel1500/kalion/compare/v0.7.0-beta.1...v0.8.0-beta.1) - 2024-10-25

### Added

* Nueva ruta `LayoutController@public` para servir los assets del paquete (y asi poder compilarlo internamente)
* Nueva ruta (y vista) `test` para probar como compila el @vite desde el paquete
* Nuevo método `each` en la Colección Base
* nuevos helpers: `getUrlFromRoute()`, `strToSlug()`
* nuevos helpers: `isRouteActive()`, `dropdownIsOpen()`, `currentRouteNamed()`

### Changed

* (breaking) modificar comportamiento del método `Collection::fromArray()` para que si recibe null devuelva null, en lugar de una colección vacía (en todas las colecciones)
* varios helpers marcados como deprecados + PhpDoc helper actualizado
* componentes: nueva variable (config) para el componente <x-layouts.app>
* componentes: nueva traducción para el componente <x-messages>

### Removed

* eliminar helpers antiguos

## [v0.7.0-beta.1](https://github.com/kalel1500/kalion/compare/v0.6.0-beta.1...v0.7.0-beta.1) - 2024-09-10

### Added

* Nuevos métodos `toNoSpaces()` y `toCleanString()` en `ContractValueObject`.
* Nuevos métodos `formatToSpainDatetime()` y `carbon()` en `ContractDateVo`
* Nuevos métodos `toNull()` y `toNotNull()` en `ContractValueObject` (y nuevas constantes para guardar las clases y hacer el cálculo).
* Nuevo método `toCamelCase()` en `ContractValueObject`.
* Nuevo método `toArrayCalculatedProps` en `ContractEntity` para poder sobreescribirlo y definir las propiedades calculadas.
* Nuevo método `clearString` en la clase `ContractStringVo` para hacer que si se recibe un string vacío, se asigne el valor `null`.
* Registrar en el `ServiceProvider` la relación entre la interfaz del StateRepository y su implementación (en el array de `$singletons`) para no tener que hacerlo en la aplicación.
* Nuevo método `from()` en la clase `ContractModelId` + utilizarlo en lugar del `new ModelIdNull` en las entidades.

### Changed

* Sobreescribir método `new()` en el ArrayTabulatorFiltersVo para poder pasarle todos los parámetros que tiene el constructor.
* Permitir que al definir las relaciones, si son asociativas, la key pueda tener varias con punto. Ej: `[relOne.SubRel1 => [SubRel2, SubRel3]`.
* Ordenar y documentar las variables de entorno del archivo de configuración del paquete.
* Rediseño completo de la gestión de errores:
    * Ordenar y documentar código del `ExceptionHandler`.
    * Mover renderizado de las excepciones del dominio al `ExceptionHandler`.
    * Añadir información previous al `toArrayForDebug`.
    * Permitir que el $message y el `$code` sean opcionales en el `DomainBaseException`.
    * No hacer que el `previous` sobreescriba la información de la excepción actual.
    * Modificar mensajes de error de las excepciones.
    * Implementar bien la Hexagonal.
    * Excepciones ordenadas y renombradas.
    * Parámetros ordenados y simplificados.
    * Nuevo parámetro `$statusCode` en las excepciones para no usar el `$code` que no es para eso.
    * Los códigos HTTP se definen en las excepciones en lugar de pasarlo cada vez (asi por cada ex se controla su code).
    * Lógica `getExceptionData()` y `getExceptionMessage()` movida al DTO `ExceptionContextDo`.
    * Clase `CustomException` renombrada a `GeneralException`.
    * `ExceptionHandler` mejorado con el `getStatusCode()` del contexto.
    * Nuevo código comentado en el `ExceptionHandler` para en un futuro poder sobreescribir otras excepciones (database).
    * Nuevo código comentado en el `ExceptionHandler` para en un futuro poder sobreescribir el renderizado de la vista de errores (por si se quiere pasar una excepción previa).
    * Ahora el `responseJsonError()` ya no hace falta para las excepciones de dominio (y para las otras casi tampoco).
* Mejorar método `MyCarbon::parse()` para que no devuelva `null`.
* Hacer que el método `createFromObject()` de la clase `ContractEntity` no sea obligatorio.
* Modificar métodos `toUppercase()` y `toLowercase()` de `ContractValueObject`.
* No permitir ni devolver null en el `fromArray()` y `fromObject()`.
* Rediseño completo del funcionamiento de las Entidades y sus relaciones:
  * Una entidad solo tiene que tener sus propiedades en el constructor (ni relaciones ni propiedades calculadas en eloquent).
  * En lugar de recibir los cálculos de eloquent, se definirán en la entidad utilizando las relaciones definidas también en la entidad.
  * Se ha creado el nuevo método `toArrayCalculatedProps()` para separar los campos de las propiedades calculadas y poder decidir si traerlas o no al crear las entidades y relaciones.
  * Nuevos métodos `getRelation()` y `setRelation()` `ContractEntity` para poder definir mejor las relaciones en las entidades y no tener que definir una propiedad para cada relación.
  * Al crear las entidades y colecciones se podrá pasar el parámetro `$isFull` para indicar si se tiene que traer las propiedades calculadas.
  * Al crear las entidades y colecciones, en las relaciones se podrá añadir un flag para indicar si son full o no. Ej.: `OneEntityCollection::fromArray($data, ['relOne:f', 'relTwo:s', 'relThree:f.subRelOne:s'])`.
  * Se ha definido la variable de entorno `HEXAGONAL_ENTITY_CALCULATED_PROPS_MODE` para definir si como se comportan las relaciones por defecto cuando no se indica el flag.
* Mejorar la lógica del método `pluck()` de la clase `ContractCollectionBase`.
* Utilizar las nuevas interfaces en el método `getItemToArray()` y hacer el código más legible.
* Renombrar método `toArrayWithAll` por `toArrayForBuild` en la clase `ContractDataObject` (nueva interfaz `BuildArrayable` para indicar que la clase debe contener el método `toArrayForBuild()`).
* Renombrar interfaces: `MyArrayableContract` a `Arrayable` y `ExportableEntityC` a `ExportableEntity`.
* Modificar firma métodos de `ContractCollectionEntity` y `ContractEntity`, para permitir que se pueda recibir un string en lugar de un array en el parámetro `$with`.
* Dejar que se cree la relación vacía si no hay datos en el método `with()` de la clase `ContractEntity`.
* Cambiar el `new ModelIdNull(...)` de las entidades por el `ModelId::from(...)` para que solo se cree la instancia `ModelIdNull` si el valor recibido es null y de lo contrario se cree la instancia de `ModelId`.

### Removed

* Eliminar método `toArrayForJs()` de la clase `ContractDataObject`.
* Eliminar `FindStateByCodeUseCase` de infraestructura y mover lógica a `StateDataService` en el dominio.
* Eliminar el método `toModelId` de la clase `ModelIdNull`.

### Fixed

* Solucionado error en el método `fromArray()` cuando recibimos una paginación (no se estaba setenado bien el `$data` tras guardar los datos de la paginación).
* Solucionar error de tipo en el método `flatten()` de `ContractCollectionBase`.
* Quitar lógica duplicada:
  * Quitar parámetro `$last` método `setFirstRelation()` de la clase `ContractEntity` y no pasarlo al método `$setRelation()` de cada entidad (ya que de esto se encarga el método `setLastRelation()`).
  * Quitar parámetro `$with` método `fromRelationData()` de la clase `ContractCollectionEntity`, ya que, los métodos `set...()` de las entidades que llaman a este método ya no reciben en `$with`.

## [v0.6.0-beta.1](https://github.com/kalel1500/kalion/compare/v0.5.0-beta.3...v0.6.0-beta.1) - 2024-08-16

### Added

* Nuevo archivo `development-tips.md` para guardar los comandos de git recurrentes

### Changed

* Renombrar método `items()` a `all()`
* Mover propiedad `$item` encima de `$allowNull`
* Permitir que sea `null` el parámetro `$relationName` del helper `getSubWith()`
* Método `toBase()` simplificado y hecho privado
* Sacar transformaciones de la función `$getItemValue` y crear una llamada `$clearItemValue` en el método `pluck()` para poder añadir más adelante el `setPreviousClass`
* Mejora método `collapse()`: Unir el `$item->toArray()` en el mismo `if()` mirando la instancia `MyArrayableContract`
* Método `->values()` de la clase `ContractCollectionBase.php` modificado para que sea como el de Laravel, ya que antes no hacía nada util
* Mejoras `@PHPDoc`

## [v0.5.0-beta.3](https://github.com/kalel1500/kalion/compare/v0.5.0-beta.2...v0.5.0-beta.3) - 2024-08-16

### Added

* Nuevo método `pluckTo()` en la clase `ContractCollectionBase.php` (para que tras hacer el `pluck`, haga directamente el `toCollection`)
* Nueva versión de la imagen del título del `README.md`
* Indicar con `@phpdoc` que el método `toCollection()` devuelve una instancia de la clase que recibe como argumento

### Changed

* Pasar el `$pluckField` al `toBase()` en lugar del `$with` y calcular el `getWithValue()` dentro
* Método `getWithValue()` simplificado

### Removed

* Eliminados svgs del `README.md` que no se utilizan
* Eliminar método `getWithValue()` y mover lógica al `toBase()`
* Quitar lógica `isInstanceOfRelatable()` y `isClassRelatable()` de `DomainHeplers.php` y hacer que las clases con relaciones implementen la interfaz `Relatable`

## [v0.5.0-beta.2](https://github.com/kalel1500/kalion/compare/v0.5.0-beta.1...v0.5.0-beta.2) - 2024-08-12

### Added

* Añadir CHANGELOG.md con todos los cambios de cada version (todos los tags renombrados por nuevos tags beta)
* composer.json: Añadir `minimum-stability` y `prefer-stable`

## [v0.5.0-beta.1](https://github.com/kalel1500/kalion/compare/v0.4.0-beta.2...v0.5.0-beta.1) - 2024-07-19

### Changed

!!!Gran refactor de la gestión de errores (mejorada y simplificada):
* `BasicException` -> parámetros null y valores por defecto
* `DomainHelpers` -> parámetros abort
* `DomainHelpers::getExceptionData()` -> trasladar estructuras al objeto `DataExceptionDo` y simplificar método
* `ContractDataObject` -> `toArray()` de los métodos cambiados por el `toArrayVisible()` para que no afecta cuando se cambie uno
* `DomainBaseException` -> simplificar estructura con el getExceptionData()
* `ExceptionHandler` -> cambiar orden del array
* `responseJsonError()` -> simplificar código con el `getExceptionData()`

## [v0.4.0-beta.2](https://github.com/kalel1500/kalion/compare/v0.4.0-beta.1...v0.4.0-beta.2) - 2024-07-19

### Fixed

* Mejora método `pluck` de la `CollectionBase` para que funcione con las propiedades readonly en PHP 8.2

## [v0.4.0-beta.1](https://github.com/kalel1500/kalion/compare/v0.3.0-beta.1...v0.4.0-beta.1) - 2024-07-17

### Changed

* `HexagonalServiceProvider`: mover `mergeConfigFrom()` del `register()` a su método especifico `configure()`
* `HexagonalServiceProvider`: meter prefijo `__DIR__.'/../../` de las rutas a la variable `HEXAGONAL_PATH`
* `HexagonalServiceProvider`: Eliminar método `addNewConfigLogChannels()` y meter código en `HexagonalService::setLogChannels()` para dejar el provider más limpio
* `HexagonalServiceProvider`: Mover método `HexagonalService::setLogChannels()` del `boot()` al `register()` (configure)
* Clase `HexagonalService` movida de `rc/Domain/Services` a `src/Infrastructure/Services`, ya que ahora utiliza el método `config()` de laravel
* Clase `HexagonalService` renombrada a `Hexagonal`
* `HexagonalServiceProvider`: registrar y publicar vistas
* Reestructurar vistas: Mover vista jobs.blade.php de `/views/queues/` a `/views/`

### Removed

* Quitar referencia vista externa `pages.errors.custom-error` en `DomainBaseException` trayendo el html a la vista `hexagonal::custom-error`

## [v0.3.0-beta.1](https://github.com/kalel1500/kalion/compare/v0.2.0-beta.4...v0.3.0-beta.1) - 2024-06-28

### Added

* Clase `MyJob`: Añadir parámetro `$logChannel` en los métodos para indicar donde guardar el Log
* Configurar los canales `queues` y `loads` para los Logs
* Clase `MyLog`: nuevos métodos `errorOnLoads` y `errorOn`

### Changed

* Clase `MyLog`: método `onQueuesError` renombrado a `errorOnQueues`

### Removed

* Clase `MyJob`: Quitar `echo` del mensaje de error
* Clase `MyJob`: Quitar fecha del mensaje, ya que el log ya pone la fecha

### Fixed

* Sol. error en la forma de mergear la configuracion de los nuevos canales de Logs

## [v0.2.0-beta.4](https://github.com/kalel1500/kalion/compare/v0.2.0-beta.3...v0.2.0-beta.4) - 2024-06-26

### Fixed

* Sol. error: columna `class` renombrada a `code` en la migración de la tabla `states` y eliminar restricción `class_type_unique`

### Removed

* Quitar dependencia del paquete `laravel-ts-utilities` del `composer.json` y el `README.md`

## [v0.2.0-beta.3](https://github.com/kalel1500/kalion/compare/v0.2.0-beta.2...v0.2.0-beta.3) - 2024-06-19

### Added

* Añadir las rutas `queues.checkService` y `websockets.checkService` al paquete
* Crear nuevas rutas ajax para obtener los Jobs y los Jobs Fallidos (`getJobs` y `getFailedJobs`)
* Nuevas rutas `queues.queuedJobs` y `queues.failedJobs` que solo devuelven una vista html con un id para tabulator
* Navbar añadido en la vista de Jobs
* `composer.json`: Añadir scripts `post-install` y `post-update` para que se instale el paquete de NPM `laravel-ts-utilities` (ya que es necesario para las vistas de los Jobs)
* `README`: Añadir información paquete laravel-ts-utilities
* `README`: Cambiar enlace del paquete laravel-ts-utilities del de NPM al de Github

### Removed

* Quitar el prefijo de las rutas `hexagonal` en la configuración

## [v0.2.0-beta.2](https://github.com/kalel1500/kalion/compare/v0.2.0-beta.1...v0.2.0-beta.2) - 2024-06-13

### Removed

* Quitar condición `runningInConsole()` al registrar los comandos para poder usarlos desde el código con `Artisan:call()`

## [v0.2.0-beta.1](https://github.com/kalel1500/kalion/compare/v0.1.0-beta.2...v0.2.0-beta.1) - 2024-06-13

### Changed

* Hacer finales todas las clases que no se van a extender
* Cambio de la Licencia del proyecto por `GNU General Public License v3.0`

### Removed

* Quitar el throws del PhpDoc del método `emitEvent()` ya que tiene un `tryCatch`

## [v0.1.0-beta.2](https://github.com/kalel1500/kalion/compare/v0.1.0-beta.1...v0.1.0-beta.2) - 2024-05-23

### Added

* Nuevo `ExceptionHandler.php` con el método `getUsingCallback()` para pasar como callback en el método `withExceptions()` al crear la aplicación en `/bootstrap/app.php -> Application::configure()->withExceptions(callback())`. Es para que todas las excepciones que devuelvan un Json tengan la estructura `['success' => ..., 'message' => '...', 'data' => []]`

### Removed

* Eliminar puntos y coma innecesarios

## v0.1.0-beta.1 - 2024-05-23

Primera versión funcional del paquete
