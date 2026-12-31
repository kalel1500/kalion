<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Auth\Domain\Contracts;

/**
 * Checks the query abilities: roles with "is_query" and the permissions that the user only has through them.
 * Their result is not stored in the database, it is calculated on each check (usually with a query).
 */
interface QueryAbilityResolver
{
    /**
     * @param AbilityEntity $ability The RoleEntity or PermissionEntity to check.
     * @param array $params Parameters of the check (e.g. "can('edit_post', 1)" => [1]).
     */
    public function resolve(AuthenticatableEntity $user, AbilityEntity $ability, array $params): bool;
}
