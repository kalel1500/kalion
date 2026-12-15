<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\Collections\Concerns;

use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Abstracts\AbstractCollectionBase;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Collection;

/**
 * Creación de las colecciones resultantes de cada operación.
 *
 * - Si la operación conserva los items originales (`filter`, `where`, `sortBy`, `slice`...), se devuelve una
 *   instancia de la misma clase (`static`) con el mismo estado (`with`/`isFull`...). Ver `fromItems()`.
 * - Si genera valores nuevos (`keys`, `pluck`, `flatten`...), se devuelve una `Collection` genérica. Ver `callOnBase()`.
 * - Si los valores pueden ser o no items (`map`, `merge`, `concat`...), se devuelve `static` cuando todos son
 *   del tipo de la colección y una `Collection` en caso contrario (igual que `Eloquent\Collection`). Ver `deriveOrBase()`.
 * - Si agrupa los items (`groupBy`, `chunk`, `partition`...), se devuelve una `Collection` cuyos grupos son `static`.
 *
 * @internal This trait is intended for internal package usage only (AbstractCollectionBase).
 */
trait DerivesCollections
{
    /**
     * Crea una nueva instancia de la colección a partir de items ya construidos (entidades, DTOs, VOs...),
     * sin pasar por `from()` ni por el constructor: los items no se serializan ni se reconstruyen, por lo que se
     * conserva su identidad (mismas instancias, valores `computed` cacheados, estado interno...).
     *
     * Se usa `clone` para conservar el estado de la colección (`with` e `isFull` en las colecciones `Relatable` o
     * cualquier propiedad que añadan las clases hijas). Los items no se revalidan, por lo que solo debe usarse
     * con items que ya sean del tipo de la colección.
     *
     * Por defecto la información de paginación no se conserva, ya que deja de corresponderse con los items
     * resultantes. Los métodos que solo reordenan o reindexan la página actual (`values`, `reverse`, `sort*`...)
     * pasan `$keepPagination = true` para conservarla.
     *
     * @param array<array-key, TItem> $items
     */
    private function fromItems(array $items, bool $keepPagination = false): static
    {
        $new        = clone $this;
        $new->items = $items;

        if (! $keepPagination) {
            $new->clearPagination();
        }

        return $new;
    }

    /**
     * Crea una nueva instancia con los items originales correspondientes a las claves de `$result`, respetando
     * su orden. Permite calcular un resultado sobre las representaciones de los items y devolver después las
     * instancias originales. Solo es válido si la operación usada para obtener `$result` conserva las claves.
     */
    private function fromResultKeys(array $result, bool $keepPagination = false): static
    {
        $items = [];
        foreach (array_keys($result) as $key) {
            $items[$key] = $this->items[$key];
        }

        return $this->fromItems($items, $keepPagination);
    }

    /**
     * `static` si todos los valores son del tipo de la colección y `Collection` en caso contrario.
     */
    private function deriveOrBase(array $items): static|Collection
    {
        return $this->acceptsItems($items) ? $this->fromItems($items) : $this->newCollection($items);
    }

    /**
     * Crea una `Collection` genérica conservando `with` e `isFull` (para poder volver después a una colección
     * de entidades con `toCollection()`).
     */
    private function newCollection(array $items): Collection
    {
        $collection = new Collection($items);

        if (($relationOptions = $this->relationOptions()) !== null) {
            $collection->with(...$relationOptions);
        }

        return $collection;
    }

    /**
     * Ejecuta la implementación de Laravel del método sobre una `Collection` genérica con los mismos items (o con
     * sus representaciones, si `$representations` es `true`), para que pueda crear libremente colecciones con
     * valores que no son del tipo de los items. Las colecciones resultantes conservan `with` e `isFull`.
     */
    private function callOnBase(string $method, array $arguments = [], bool $representations = false): mixed
    {
        $base   = $this->newCollection($representations ? $this->representations() : $this->items);
        $result = $base->callParent($method, $arguments);

        return ($result instanceof Collection && $result !== $base) ? $base->fromItems($result->all()) : $result;
    }

    /**
     * `static` o `Collection` (ver `deriveOrBase()`) con el resultado de la implementación de Laravel.
     */
    private function deriveFromBase(string $method, array $arguments = []): static|Collection
    {
        return $this->deriveOrBase($this->callOnBase($method, $arguments)->all());
    }

    /**
     * Convierte cada grupo (una `Collection` con items originales) en una instancia de esta colección. Con
     * `$onlyIfItems`, los grupos que contengan valores que no son items se quedan como `Collection`.
     */
    private function toTypedGroups(Collection $groups, bool $onlyIfItems = false): Collection
    {
        return $groups->fromItems(array_map(
            fn(AbstractCollectionBase $group) => $onlyIfItems ? $this->deriveOrBase($group->all()) : $this->fromItems($group->all()),
            $groups->all(),
        ));
    }

    private function callParent(string $method, array $arguments): mixed
    {
        return parent::$method(...$arguments);
    }

    /**
     * Hook para descartar la información de paginación de una colección derivada. Por defecto no hace nada;
     * `AbstractCollectionEntity` lo sobrescribe, que es la única que guarda datos de paginación.
     */
    protected function clearPagination(): void
    {
        //
    }

    /**
     * Hook con las opciones de las relaciones (`[$with, $isFull]`) de las colecciones `Relatable`.
     *
     * @return array{0: string|array|null, 1: bool|string|null}|null
     */
    protected function relationOptions(): ?array
    {
        return null;
    }
}
