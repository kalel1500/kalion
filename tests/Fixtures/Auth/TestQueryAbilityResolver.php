<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Fixtures\Auth;

use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\AuthenticatableEntity;
use Thehouseofel\Kalion\Features\Auth\Domain\Support\AbstractQueryAbilityResolver;

class TestQueryAbilityResolver extends AbstractQueryAbilityResolver
{
    public const IMPORTANT_GROUP = 7;

    public static array $lastParams = [];

    public function isImportantGroup(AuthenticatableEntity $user, int $groupId = 0): bool
    {
        return $groupId === self::IMPORTANT_GROUP;
    }

    /**
     * Each parameter can be a group id or a list of group ids ("admin_tags:1,2,3;4,5,6" => [1, 2, 3], [4, 5, 6]).
     */
    public function admin_tags(AuthenticatableEntity $user, int|array ...$groups): bool
    {
        static::$lastParams = $groups;

        return in_array(self::IMPORTANT_GROUP, array_merge([], ...array_map(fn($group) => (array) $group, $groups)), true);
    }

    public function query_admin(AuthenticatableEntity $user, int $groupId = 0): bool
    {
        return $this->isImportantGroup($user, $groupId);
    }

    public function see_logs(AuthenticatableEntity $user, int $groupId = 0): bool
    {
        return $this->isImportantGroup($user, $groupId);
    }
}
