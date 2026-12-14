<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Contracts;

interface Relatable
{
    /**
     * Guarda las relaciones (`with`) e `isFull` de la colección. En las colecciones de entidades, además,
     * se aplican a cada uno de sus items.
     */
    public function with(string|array|null $relations = null, bool|string|null $isFull = null): static;
}
