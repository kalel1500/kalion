<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Contracts;

interface BuildArrayable
{
    /**
     * Datos para reconstruir el objeto con `from()` (con las fechas en el formato que acepta `from()`).
     */
    public function toBuildArray(): array;
}
