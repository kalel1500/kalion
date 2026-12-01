<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu;

final class UserInfo
{
    public function __construct(
        public readonly int|string $id,
        public readonly string     $name,
        public readonly ?string    $email = null,
    )
    {
    }
}
