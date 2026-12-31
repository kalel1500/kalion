<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Fixtures\Auth;

use Thehouseofel\Kalion\Features\Auth\Domain\Contracts\AuthenticatableEntity;
use Thehouseofel\Kalion\Features\Auth\Domain\Support\AbstractQueryAbilityResolver;

class TestQueryAbilityResolver extends AbstractQueryAbilityResolver
{
    public const IMPORTANT_GROUP = 7;

    public function isImportantGroup(AuthenticatableEntity $user, int $groupId = 0): bool
    {
        return $groupId === self::IMPORTANT_GROUP;
    }

    public function admin_tags(AuthenticatableEntity $user, int $groupId = 0): bool
    {
        return $this->isImportantGroup($user, $groupId);
    }
}
