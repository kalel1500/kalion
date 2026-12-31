<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Auth\Domain\Objects\Entities\Concerns;

use Thehouseofel\Kalion\Core\Domain\Exceptions\RequiredDefinitionException;
use Thehouseofel\Kalion\Core\Domain\Objects\Entities\Attributes\RelationOf;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\AbilityEntity;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\QueryAbilityResolver;
use Thehouseofel\Kalion\Features\Auth\Domain\Objects\Entities\Collections\PermissionCollection;
use Thehouseofel\Kalion\Features\Auth\Domain\Objects\Entities\Collections\RoleCollection;
use Thehouseofel\Kalion\Features\Auth\Domain\Objects\Entities\PermissionEntity;
use Thehouseofel\Kalion\Features\Auth\Domain\Objects\Entities\RoleEntity;
use Thehouseofel\Kalion\Features\Auth\Domain\Support\AbilityParser;

/**
 * Implementation of AuthenticatableEntity. The entity must be created with the "roles.permissions" relation.
 *
 * - A static role (without "is_query") is granted when it is assigned to the user.
 * - A query role is granted when it is assigned to the user and the QueryAbilityResolver passes.
 * - A permission is granted when the user has a role with "all_permissions" or a role that grants it. If the user
 *   only has it through query roles, the QueryAbilityResolver is called with the permission.
 *
 * @mixin \Thehouseofel\Kalion\Core\Domain\Objects\Entities\AbstractEntity
 */
trait HasAbilities
{
    protected ?QueryAbilityResolver $queryAbilityResolver = null;

    public function setQueryAbilityResolver(?QueryAbilityResolver $resolver): static
    {
        $this->queryAbilityResolver = $resolver;
        return $this;
    }

    public function is(string|array $roles, ...$params): bool
    {
        return $this->checkAbilities($roles, $params, all: true, check: $this->hasRole(...));
    }

    public function isAny(string|array $roles, ...$params): bool
    {
        return $this->checkAbilities($roles, $params, all: false, check: $this->hasRole(...));
    }

    public function can(string|array $permissions, ...$params): bool
    {
        return $this->checkAbilities($permissions, $params, all: true, check: $this->hasPermission(...));
    }

    public function canAny(string|array $permissions, ...$params): bool
    {
        return $this->checkAbilities($permissions, $params, all: false, check: $this->hasPermission(...));
    }

    public function hasAllPermissions(): bool
    {
        if (! kalion()->config()->abilitiesEnabled()) {
            return false;
        }

        return $this->computed(fn() => $this->roles()->contains(
            fn(RoleEntity $role) => $role->hasAllPermissions() && $this->passes($role, [])
        ));
    }

    public function staticAbilities(RoleCollection $roles, PermissionCollection $permissions): array
    {
        $is  = [];
        $can = [];

        foreach ($roles as $role) {
            /** @var RoleEntity $role */
            if (! $role->isQuery()) {
                $is[$role->name->value] = $this->hasStaticAbility(fn(RoleEntity $userRole) => $userRole->name->value === $role->name->value);
            }
        }

        foreach ($permissions as $permission) {
            /** @var PermissionEntity $permission */
            $name = $permission->name->value;
            $can[$name] = $this->hasStaticAbility(fn(RoleEntity $userRole) => $userRole->hasAllPermissions() || $userRole->grants($name));
        }

        return ['is' => $is, 'can' => $can];
    }

    protected function checkAbilities(string|array $abilities, array $params, bool $all, callable $check): bool
    {
        if (! kalion()->config()->abilitiesEnabled()) {
            return false;
        }

        $abilities = (new AbilityParser)->parse($abilities, $params);
        $callback  = fn(array $params, int|string $name) => $check((string) $name, $params);

        return $all ? $abilities->every($callback) : $abilities->contains($callback);
    }

    protected function hasRole(string $name, array $params): bool
    {
        $role = $this->roles()->first(fn(RoleEntity $role) => $role->name->value === $name);

        return ! is_null($role) && $this->passes($role, $params);
    }

    protected function hasPermission(string $name, array $params): bool
    {
        if ($this->hasAllPermissions()) {
            return true;
        }

        $grantingRoles = $this->roles()->filter(fn(RoleEntity $role) => $role->grants($name));

        if ($grantingRoles->isEmpty()) {
            return false;
        }

        if ($grantingRoles->contains(fn(RoleEntity $role) => ! $role->isQuery())) {
            return true;
        }

        $permission = $this->permissions()->first(fn(PermissionEntity $permission) => $permission->name->value === $name);

        return $this->resolveQueryAbility($permission, $params);
    }

    protected function hasStaticAbility(callable $roleMatches): bool
    {
        if (! kalion()->config()->abilitiesEnabled()) {
            return false;
        }

        return $this->roles()->contains(fn(RoleEntity $role) => ! $role->isQuery() && $roleMatches($role));
    }

    protected function passes(RoleEntity $role, array $params): bool
    {
        return ! $role->isQuery() || $this->resolveQueryAbility($role, $params);
    }

    protected function resolveQueryAbility(AbilityEntity $ability, array $params): bool
    {
        if (is_null($this->queryAbilityResolver)) {
            throw new RequiredDefinitionException(sprintf(
                'The ability "%s" is a query ability, but the entity "%s" has no QueryAbilityResolver. Define the "query_ability_resolver" of the guard in "kalion.auth.guards".',
                $ability->name->value,
                static::class,
            ));
        }

        return $this->queryAbilityResolver->resolve($this, $ability, $params);
    }

    /*----------------------------------------------------------------------------------------------------------------*/
    /*--------------------------------------------------- Relations -------------------------------------------------*/

    #[RelationOf(RoleCollection::class)]
    public function roles(): RoleCollection
    {
        return $this->getRelation();
    }

    /**
     * Permissions of all the roles of the user (without duplicates).
     */
    public function permissions(): PermissionCollection
    {
        return $this->computed(function () {
            $permissions = [];
            foreach ($this->roles() as $role) {
                /** @var RoleEntity $role */
                foreach ($role->permissions() as $permission) {
                    $permissions[$permission->name->value] ??= $permission;
                }
            }
            return new PermissionCollection(array_values($permissions));
        });
    }
}
