<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Contracts;

interface Resolvable
{
    /**
     * Crea la instancia de la clase adecuada según el valor (por ejemplo, la variante nullable si el valor es null),
     * por lo que no tiene por qué devolver una instancia de `static`.
     */
    public static function resolve($value): object;
}
