<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Auth\Domain\Objects\Entities\Concerns;

use Thehouseofel\Kalion\Core\Domain\Exceptions\RequiredDefinitionException;
use Thehouseofel\Kalion\Core\Domain\Objects\Entities\Attributes\Computed;
use Thehouseofel\Kalion\Core\Domain\Objects\Entities\Attributes\RelationOf;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\AbilityCatalog;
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
 * - A query role is granted when it is assigned to the user and the QueryAbilityResolver passes (with the role).
 * - A permission is granted when the user has a static role with "all_permissions" or that grants it. If the user
 *   only has it through query roles, the QueryAbilityResolver is called with the permission (or with the role, if
 *   the query role has "all_permissions").
 *
 * @mixin \Thehouseofel\Kalion\Core\Domain\Objects\Entities\AbstractEntity
 */
trait HasAbilities
{
    protected ?QueryAbilityResolver $queryAbilityResolver = null;

    protected ?AbilityCatalog $abilityCatalog = null;

    public function setQueryAbilityResolver(?QueryAbilityResolver $resolver): static
    {
        $this->queryAbilityResolver = $resolver;
        return $this;
    }

    public function setAbilityCatalog(?AbilityCatalog $catalog): static
    {
        $this->abilityCatalog = $catalog;
        return $this;
    }

    /*----------------------------------------------------------------------------------------------------------------*/
    /*--------------------------------------------------- Abilities --------------------------------------------------*/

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

        return ! is_null($role) && (! $role->isQuery() || $this->resolveQueryAbility($role, $params));
    }

    protected function hasPermission(string $name, array $params): bool
    {
        $grantingRoles = $this->roles()->filter(fn(RoleEntity $role) => $role->hasAllPermissions() || $role->grants($name));

        if ($grantingRoles->contains(fn(RoleEntity $role) => ! $role->isQuery())) {
            return true;
        }

        // The user only has the permission through query roles
        $permission = $this->permissions()->first(fn(PermissionEntity $permission) => $permission->name->value === $name);

        if (! is_null($permission) && $this->resolveQueryAbility($permission, $params)) {
            return true;
        }

        return $grantingRoles->contains(fn(RoleEntity $role) => $role->hasAllPermissions() && $this->resolveQueryAbility($role, $params));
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
    /*------------------------------------------------- Serialization ------------------------------------------------*/

    public function toArrayWithAbilities(): array
    {
        return [...$this->toArray(), ...$this->staticAbilities()];
    }

    /**
     * @return array{is: array<string, bool>, can: array<string, bool>}
     */
    protected function staticAbilities(): array
    {
        if (! kalion()->config()->abilitiesEnabled()) {
            return ['is' => [], 'can' => []];
        }

        if (is_null($this->abilityCatalog)) {
            throw new RequiredDefinitionException(sprintf(
                'The entity "%s" has no AbilityCatalog. Get the user with "user()" or call "setAbilityCatalog()".',
                static::class,
            ));
        }

        $is = [];
        foreach ($this->abilityCatalog->roles() as $role) {
            /** @var RoleEntity $role */
            if (! $role->isQuery()) {
                $is[$role->name->value] = $this->hasStaticRole(fn(RoleEntity $userRole) => $userRole->name->value === $role->name->value);
            }
        }

        $can = [];
        foreach ($this->abilityCatalog->permissions() as $permission) {
            /** @var PermissionEntity $permission */
            $name       = $permission->name->value;
            $can[$name] = $this->hasStaticRole(fn(RoleEntity $userRole) => $userRole->hasAllPermissions() || $userRole->grants($name));
        }

        return ['is' => $is, 'can' => $can];
    }

    protected function hasStaticRole(callable $matches): bool
    {
        return $this->roles()->contains(fn(RoleEntity $role) => ! $role->isQuery() && $matches($role));
    }

    /*----------------------------------------------------------------------------------------------------------------*/
    /*----------------------------------------------------- Props ----------------------------------------------------*/

    #[Computed]
    public function hasAllPermissions(): bool
    {
        if (! kalion()->config()->abilitiesEnabled()) {
            return false;
        }

        return $this->computed(fn() => $this->hasStaticRole(fn(RoleEntity $role) => $role->hasAllPermissions()));
    }

    /**
     * Permissions of all the roles of the user (without duplicates). It is calculated from "roles.permissions"
     * (instead of being a relation) because the checks need to know which role grants each permission.
     */
    #[Computed]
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

    /*----------------------------------------------------------------------------------------------------------------*/
    /*--------------------------------------------------- Relations --------------------------------------------------*/

    #[RelationOf(RoleCollection::class)]
    public function roles(): RoleCollection
    {
        return $this->getRelation();
    }
}
