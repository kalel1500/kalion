<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Concerns;

trait HasTryFrom
{
    /**
     * Igual que `from()`, pero devuelve `null` en lugar de lanzar una excepción si no se puede crear la instancia.
     */
    public static function tryFrom($value): ?static
    {
        try {
            return static::from($value);
        } catch (\Throwable) {
            return null;
        }
    }
}
