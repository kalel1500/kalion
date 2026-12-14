<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Contracts;

interface Relatable
{
    /**
     * Guarda las relaciones (`with`) e `isFull` y, si hay datos, las aplica:
     * - Entidades: carga las relaciones a partir de sus datos.
     * - Colecciones de entidades: las aplica a cada uno de sus items.
     * - Colección genérica: solo las guarda (para conservarlas al volver a una colección de entidades con `toCollection()`).
     */
    public function with(string|array|null $relations = null, bool|string|null $isFull = null): static;
}
