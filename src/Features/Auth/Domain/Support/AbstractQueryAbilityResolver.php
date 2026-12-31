<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Auth\Domain\Support;

use Thehouseofel\Kalion\Core\Domain\Exceptions\RequiredDefinitionException;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\AbilityEntity;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\AuthenticatableEntity;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\QueryAbilityResolver;

/**
 * Resolves each query ability with a method of the class named after the ability (the exact name or its camelCase
 * version: "is_important_group" => "is_important_group()" or "isImportantGroup()"). The method receives the user
 * followed by the parameters of the check.
 *
 * Example:
 * ```
 * class AppQueryAbilityResolver extends AbstractQueryAbilityResolver
 * {
 *     public function __construct(private GroupRepository $groups) {}
 *
 *     public function isImportantGroup(UserEntity $user, int $groupId): bool
 *     {
 *         return $this->groups->isImportant($user->id, $groupId);
 *     }
 * }
 * ```
 */
abstract class AbstractQueryAbilityResolver implements QueryAbilityResolver
{
    public function resolve(AuthenticatableEntity $user, AbilityEntity $ability, array $params): bool
    {
        $method = $this->methodFor($ability->name->value);

        return (bool) $this->{$method}($user, ...$params);
    }

    protected function methodFor(string $ability): string
    {
        $camel = lcfirst(str_replace(' ', '', ucwords(preg_replace('/[^a-zA-Z0-9]+/', ' ', $ability))));

        foreach ([$ability, $camel] as $method) {
            if (method_exists($this, $method) && ! method_exists(self::class, $method)) {
                return $method;
            }
        }

        throw new RequiredDefinitionException(sprintf(
            'The query ability "%s" has no method in %s. Define the method "%s()".',
            $ability,
            static::class,
            $camel,
        ));
    }
}
