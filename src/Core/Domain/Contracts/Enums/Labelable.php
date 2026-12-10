<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Contracts\Enums;

interface Labelable
{
    public static function labels(): array;

    public function label(bool $ucfirst = false): string;
}
