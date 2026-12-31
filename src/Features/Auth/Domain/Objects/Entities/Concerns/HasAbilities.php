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
 * - A permission is granted when a static role of the user gives it (see RoleEntity::hasPermission()) or, if the
 *   permission has "has_all_roles", when the user has any static role. If only query roles give it, the
 *   QueryAbilityResolver decides (see checkPermission()).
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
        return $this->checkAbilities($roles, $params, all: true, check: $this->checkRole(...));
    }

    public function isAny(string|array $roles, ...$params): bool
    {
        return $this->checkAbilities($roles, $params, all: false, check: $this->checkRole(...));
    }

    public function can(string|array $permissions, ...$params): bool
    {
        return $this->checkAbilities($permissions, $params, all: true, check: $this->checkPermission(...));
    }

    public function canAny(string|array $permissions, ...$params): bool
    {
        return $this->checkAbilities($permissions, $params, all: false, check: $this->checkPermission(...));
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

    protected function checkRole(string $name, array $params): bool
    {
        $role = $this->roles()->first(fn(RoleEntity $role) => $role->name->value === $name);

        // The user does not have the role
        if (is_null($role)) {
            return false;
        }

        // A static role is enough, a query role is decided by the resolver ("is_important_group($user, ...$params)")
        return ! $role->isQuery() || $this->resolveQueryAbility($role, $params);
    }

    protected function checkPermission(string $name, array $params): bool
    {
        // 1. Roles of the user that give the permission (assigned in "permission_role" or with "has_all_permissions")
        $roles = $this->roles()->filter(fn(RoleEntity $role) => $role->hasPermission($name));

        // 2. A static role gives it: granted without asking the resolver
        if ($roles->contains(fn(RoleEntity $role) => ! $role->isQuery())) {
            return true;
        }

        // 3. A permission with "has_all_roles" is given by every role of the user
        $permission = $this->findPermission($name);

        if ($permission?->hasAllRoles()) {
            $roles = $this->roles();
        }

        if ($roles->isEmpty()) {
            return false;
        }

        // 4. A static role gives it through "has_all_roles": granted without asking the resolver
        if ($roles->contains(fn(RoleEntity $role) => ! $role->isQuery())) {
            return true;
        }

        // From here on, only query roles give it, so the resolver decides.

        // 5. The permission is assigned to a query role (or has "has_all_roles"): resolved with the permission
        //    ("admin_tags($user, ...$params)")
        if (! is_null($permission) && $this->resolveQueryAbility($permission, $params)) {
            return true;
        }

        // 6. A query role with "has_all_permissions" gives it: resolved with the role ("query_admin($user, ...$params)"),
        //    because the resolver can't have a method for every permission
        return $roles->contains(fn(RoleEntity $role) => $role->hasAllPermissions() && $this->resolveQueryAbility($role, $params));
    }

    /**
     * Permission assigned to the roles of the user or, if it is not assigned to them, the permission of the catalog
     * when it has "has_all_roles" (without a catalog these permissions are not taken into account).
     */
    protected function findPermission(string $name): ?PermissionEntity
    {
        $matches = fn(PermissionEntity $permission) => $permission->name->value === $name;

        return $this->permissions()->first($matches)
            ?? $this->abilityCatalog?->permissions()->first(fn(PermissionEntity $permission) => $matches($permission) && $permission->hasAllRoles());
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
            $can[$name] = $permission->hasAllRoles()
                ? $this->hasStaticRole(fn() => true)
                : $this->hasStaticRole(fn(RoleEntity $userRole) => $userRole->hasPermission($name));
        }

        return ['is' => $is, 'can' => $can];
    }

    protected function hasStaticRole(callable $matches): bool
    {
        return $this->roles()->contains(fn(RoleEntity $role) => ! $role->isQuery() && $matches($role));
    }

    /*----------------------------------------------------------------------------------------------------------------*/
    /*----------------------------------------------------- Props ----------------------------------------------------*/

    /**
     * Whether the user has every permission without conditions (a static role with "has_all_permissions"). A query role
     * with "has_all_permissions" is not taken into account because it depends on the parameters of each check (can()).
     */
    #[Computed]
    public function hasAllPermissions(): bool
    {
        if (! kalion()->config()->abilitiesEnabled()) {
            return false;
        }

        return $this->computed(fn() => $this->hasStaticRole(fn(RoleEntity $role) => $role->hasAllPermissions()));
    }

    /**
     * Permissions assigned to the roles of the user (without duplicates). It is calculated from "roles.permissions"
     * instead of being a relation because the checks need the roles with their permissions (to know if a static or a
     * query role gives each permission), so a "permissions" relation would load the same data again.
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
