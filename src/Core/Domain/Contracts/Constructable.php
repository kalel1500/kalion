<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Contracts;

interface Constructable
{
    public static function fromArray(?array $data): ?static;
}
