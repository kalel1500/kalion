<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\Collections\Concerns;

use Illuminate\Contracts\Support\Arrayable as IlluminateArrayable;
use Thehouseofel\Kalion\Core\Domain\Contracts\MakeArrayable;
use Thehouseofel\Kalion\Core\Domain\Contracts\Relatable;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Abstracts\AbstractCollectionBase;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\AbstractValueObject;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\IntVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\JsonVo;
use Thehouseofel\Kalion\Core\Domain\Support\Internal\Serialization;

/**
 * Conversiones propias del paquete (no existen en la colección de Laravel).
 *
 * @internal This trait is intended for internal package usage only (AbstractCollectionBase).
 */
trait HasConversions
{
    public function countInt(): IntVo
    {
        return new IntVo($this->count());
    }

    /**
     * Extrae un campo de cada item (ver `pluck()`) y crea con los valores una colección de la clase indicada.
     *
     * @template T of AbstractCollectionBase
     *
     * @param class-string<T> $to
     * @return T
     */
    public function pluckTo(string $field, string $to): AbstractCollectionBase
    {
        return $this->pluck($field)->toCollection($to);
    }

    /**
     * Crea una colección de la clase indicada a partir de los datos de los items, conservando las relaciones
     * (`with`/`isFull`) si las dos colecciones son `Relatable`.
     *
     * @template T of AbstractCollectionBase
     *
     * @param class-string<T> $collectionClass
     * @return T
     */
    public function toCollection(string $collectionClass): AbstractCollectionBase
    {
        $collection = $collectionClass::from($this->itemsToArray(true));

        if (is_subclass_of($collectionClass, Relatable::class) && ($relationOptions = $this->relationOptions()) !== null) {
            $collection->with(...$relationOptions);
        }

        return $collection;
    }

    /**
     * Llama al método indicado de cada item (por ejemplo, `toStorageArray`).
     */
    public function toArrayDynamic(string $toArrayMethod, ...$params): array
    {
        return array_map(fn($item) => $item->$toArrayMethod(...$params), $this->items);
    }

    public function toPlainArray(): array
    {
        return Serialization::jsonToArray($this->toArray());
    }

    public function toPlainObject(): object|array
    {
        return Serialization::jsonToObject($this->toArray());
    }

    public function toJsonVo(): JsonVo
    {
        return new JsonVo($this->toArray());
    }

    /**
     * Datos de los items:
     * - con `$forMake = false` (`toArray()`): el `toArray()` de los items `Arrayable` y el valor de los Value Objects.
     * - con `$forMake = true` (`toCollection()`): en los items `MakeArrayable` (DTOs), solo los datos necesarios
     *   para reconstruirlos con `from()`. En el resto de items es igual que `toArray()`.
     */
    private function itemsToArray(bool $forMake): array
    {
        return array_map(fn($item) => match (true) {
            $forMake && $item instanceof MakeArrayable => $item->toMakeArray(),
            $item instanceof IlluminateArrayable       => $item->toArray(),
            $item instanceof AbstractValueObject       => $item->value,
            default                                    => $item,
        }, $this->items);
    }
}
