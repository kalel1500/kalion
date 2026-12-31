<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Auth\Domain\Support;

use Thehouseofel\Kalion\Core\Domain\Exceptions\RequiredDefinitionException;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\AbilityEntity;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\AuthenticatableEntity;
use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\QueryAbilityResolver;

/**
 * Resolves each query ability with the method of the class named after the ability. The method receives the user
 * followed by the parameters of the check. The method can have the exact name of the ability ("is_important_group")
 * or its camelCase version ("isImportantGroup"); the exact name has priority.
 *
 * Example (the class can make the queries itself or receive repositories in the constructor):
 * ```
 * class AppQueryAbilityResolver extends AbstractQueryAbilityResolver
 * {
 *     public function __construct(private GroupRepository $groups) {}
 *
 *     public function is_important_group(UserEntity $user, array $groupIds = []): bool
 *     {
 *         return $this->groups->isImportant($user->id, $groupIds);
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
            // The methods of this base class ("resolve", "methodFor") can never be used as an ability.
            if (method_exists($this, $method) && ! method_exists(self::class, $method)) {
                return $method;
            }
        }

        throw new RequiredDefinitionException(sprintf(
            'The query ability "%s" has no method in %s. Define the method "%s()".',
            $ability,
            static::class,
            $ability,
        ));
    }
}
