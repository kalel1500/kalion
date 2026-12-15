<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\DataObjects\Collections;

use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Attributes\CollectionOf;
use Thehouseofel\Kalion\Core\Domain\Objects\DataObjects\TabulatorFilterDto;

#[CollectionOf(TabulatorFilterDto::class)]
class TabulatorFilterCollection extends TabulatorDataCollection
{
    public function getByField(string $field): ?TabulatorFilterDto
    {
        return $this->first(fn(TabulatorFilterDto $f) => $f->field === $field);
    }

    public function hasField(string $field): bool
    {
        return $this->getByField($field) !== null;
    }

    /**
     * Filtros cuyo campo no es ninguno de los indicados. (`except()` es el de Laravel, que excluye por clave).
     */
    public function exceptFields(string ...$fields): static
    {
        return $this->whereNotIn('field', $fields, true);
    }
}
