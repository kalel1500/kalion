<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Auth\Infrastructure;

use Illuminate\Contracts\Auth\Factory as LaravelAuthFactory;
use Illuminate\Contracts\Auth\Guard as LaravelGuard;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\Eloquent\Model;
use Thehouseofel\Kalion\Core\Domain\Exceptions\RequiredDefinitionException;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\AuthenticatableEntity;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\Guard;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\QueryAbilityResolver;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\Repositories\PermissionRepository;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\Repositories\RoleRepository;
use Thehouseofel\Kalion\Features\Auth\Domain\Objects\DataObjects\LoginFieldDto;

/**
 * Wraps a Laravel guard and returns the authenticated user as an entity (configured in "kalion.auth.guards.{name}").
 */
class EntityGuard implements Guard
{
    protected ?AuthenticatableEntity $user = null;

    /**
     * Laravel user from which the cached entity was built (to rebuild it when the authenticated user changes).
     */
    protected ?object $resolvedFrom = null;

    public function __construct(
        protected string             $name,
        protected LaravelAuthFactory $auth,
        protected Container          $container,
    )
    {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function user(): ?AuthenticatableEntity
    {
        $model = $this->laravelGuard()->user();

        if (is_null($model)) {
            $this->user = $this->resolvedFrom = null;
            return null;
        }

        if ($this->user !== null && $model === $this->resolvedFrom) {
            return $this->user;
        }

        $this->user         = $this->buildEntity($model);
        $this->resolvedFrom = $model;

        return $this->user;
    }

    public function check(): bool
    {
        return $this->laravelGuard()->check();
    }

    public function guest(): bool
    {
        return $this->laravelGuard()->guest();
    }

    public function id(): int|string|null
    {
        return $this->laravelGuard()->id();
    }

    /**
     * Map of the static roles and permissions of the authenticated user (see AuthenticatableEntity::staticAbilities()).
     * Useful to share the abilities with the frontend: `[...user()->toArray(), ...kauth()->staticAbilities()]`.
     *
     * @return array{is: array<string, bool>, can: array<string, bool>}
     */
    public function staticAbilities(): array
    {
        $user = $this->user();

        if (is_null($user) || ! kalion()->config()->abilitiesEnabled()) {
            return ['is' => [], 'can' => []];
        }

        return $user->staticAbilities(
            $this->container->make(RoleRepository::class)->all(),
            $this->container->make(PermissionRepository::class)->all(),
        );
    }

    public function loginField(): LoginFieldDto
    {
        $key   = $this->config('login_field') ?? 'email';
        $field = config("kalion.auth.available_fields.{$key}")
            ?? throw new RequiredDefinitionException(sprintf('The login field "%s" of the guard "%s" is not defined in "kalion.auth.available_fields".', $key, $this->name));

        return new LoginFieldDto(
            name       : $field['name'],
            label      : $field['label'],
            type       : $field['type'],
            placeholder: $field['placeholder'],
        );
    }

    /**
     * @return class-string<Model&\Illuminate\Contracts\Auth\Authenticatable>
     */
    public function modelClass(): string
    {
        return $this->config('model') ?? throw $this->missingConfig('model');
    }

    /**
     * @return class-string<AuthenticatableEntity>
     */
    public function entityClass(): string
    {
        $class = $this->config('entity') ?? throw $this->missingConfig('entity');

        if (! is_a($class, AuthenticatableEntity::class, true)) {
            throw new RequiredDefinitionException(sprintf(
                'The entity "%s" of the guard "%s" must implement %s (use the HasAbilities trait).',
                $class,
                $this->name,
                AuthenticatableEntity::class,
            ));
        }

        return $class;
    }

    protected function laravelGuard(): LaravelGuard
    {
        return $this->auth->guard($this->name);
    }

    protected function buildEntity(object $model): AuthenticatableEntity
    {
        if (! $model instanceof Model) {
            throw new RequiredDefinitionException(sprintf(
                'The guard "%s" must return an Eloquent model to build the user entity, but returned "%s".',
                $this->name,
                get_debug_type($model),
            ));
        }

        $with = null;
        if (kalion()->config()->abilitiesEnabled()) {
            $with = ['roles.permissions'];
            $model->loadMissing($with);
        }

        $entityClass = $this->entityClass();

        return $entityClass::from($model->toArray())
            ->with($with)
            ->setQueryAbilityResolver($this->queryAbilityResolver());
    }

    protected function queryAbilityResolver(): ?QueryAbilityResolver
    {
        $class = $this->config('query_ability_resolver');

        if (is_null($class)) {
            return null;
        }

        $resolver = $this->container->make($class);

        if (! $resolver instanceof QueryAbilityResolver) {
            throw new RequiredDefinitionException(sprintf(
                'The query ability resolver "%s" of the guard "%s" must implement %s.',
                $class,
                $this->name,
                QueryAbilityResolver::class,
            ));
        }

        return $resolver;
    }

    protected function config(string $key): mixed
    {
        return config("kalion.auth.guards.{$this->name}.{$key}");
    }

    protected function missingConfig(string $key): RequiredDefinitionException
    {
        return new RequiredDefinitionException(sprintf('The key "kalion.auth.guards.%s.%s" is not defined.', $this->name, $key));
    }
}
