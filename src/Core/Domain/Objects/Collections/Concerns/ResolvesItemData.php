<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\Collections\Concerns;

use BackedEnum;
use Closure;
use Illuminate\Support\Str;
use Stringable;
use Thehouseofel\Kalion\Core\Domain\Contracts\Arrayable;
use Thehouseofel\Kalion\Core\Domain\Objects\DataObjects\AbstractDataTransferObject;
use Thehouseofel\Kalion\Core\Domain\Objects\Entities\AbstractEntity;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\AbstractValueObject;
use UnitEnum;

/**
 * Acceso a los datos de los items.
 *
 * Los callbacks siempre reciben los items originales (entidades, DTOs, Value Objects...). En cambio, cuando se
 * indica un campo (`where('name', ...)`, `pluck('name')`, `sortBy('name')`...) o se compara un valor
 * (`contains('a')`, `unique()`, `diff()`, `sort()`...), se usa la "representación" del item:
 * - Objetos del dominio (`Arrayable` del paquete): su `toArray()`, que incluye las propiedades computadas y las
 *   relaciones cargadas (en `snake_case`). Los campos admiten notación con puntos y también `camelCase`.
 * - Value Objects: su valor (`->value`).
 * - Cualquier otro valor: el propio valor, igual que en Laravel (`data_get()`).
 *
 * Aquí se sobrescriben los "hooks" internos de Laravel (`valueRetriever()`, `operatorForWhere()` y
 * `getArrayableItems()`), por lo que la mayoría de métodos heredados ya trabajan con este criterio.
 *
 * @internal This trait is intended for internal package usage only (AbstractCollectionBase).
 */
trait ResolvesItemData
{
    /**
     * Representación del item con la que se leen campos y se comparan valores.
     */
    protected function representationOf(mixed $item): mixed
    {
        return match (true) {
            $item instanceof AbstractValueObject => $item->value,
            $item instanceof Arrayable           => $item->toArray(),
            default                              => $item,
        };
    }

    /**
     * Representación de todos los items, conservando las claves.
     */
    protected function representations(): array
    {
        return array_map(fn($item) => $this->representationOf($item), $this->items);
    }

    /**
     * Igual que `data_get()`, pero sobre la representación del item y admitiendo campos en `camelCase`.
     * Con `$key` `null` devuelve la representación completa.
     */
    protected function dataGet(mixed $item, string|int|array|null $key, mixed $default = null): mixed
    {
        $data = $this->representationOf($item);

        if (is_string($key)) {
            $key = $this->normalizeKey($data, $key);
        }

        return data_get($data, $key, $default);
    }

    /**
     * Convierte a `snake_case` los segmentos de `$key` que no existen en `$data` pero sí en `snake_case`
     * (por ejemplo, `tagTypeId` => `tag_type_id`, o `tagType.slug` => `tag_type.slug`).
     */
    private function normalizeKey(mixed $data, string $key): string
    {
        $current    = $data;
        $normalized = [];

        foreach (explode('.', $key) as $segment) {
            if (is_array($current) && $segment !== '*' && ! array_key_exists($segment, $current)) {
                $snake = Str::snake($segment);

                if (array_key_exists($snake, $current)) {
                    $segment = $snake;
                }
            }

            $normalized[] = $segment;

            $current = match (true) {
                ! is_array($current) || $current === [] => null,
                $segment === '*'                         => $current[array_key_first($current)],
                default                                  => $current[$segment] ?? null,
            };
        }

        return implode('.', $normalized);
    }

    /**
     * Convierte un campo en un callback que lo lee de la representación del item. Los closures no se modifican.
     */
    private function fieldResolver(mixed $key): Closure
    {
        return $key instanceof Closure ? $key : fn($item) => $this->dataGet($item, $key);
    }

    /**
     * Clave con la que se comparan dos representaciones: mismo criterio que `array_diff()`/`array_intersect()`
     * (comparación como string) para los escalares, y su JSON para los arrays y objetos.
     */
    private function comparableKey(mixed $value): string
    {
        $value = match (true) {
            $value instanceof BackedEnum => $value->value,
            $value instanceof UnitEnum   => $value->name,
            default                      => $value,
        };

        return is_null($value) || is_scalar($value) || $value instanceof Stringable
            ? (string)$value
            : "\0" . json_encode($value);
    }

    /**
     * Clave comparable (ver `comparableKey()`) de la representación del item.
     */
    private function comparableKeyOf(mixed $item): string
    {
        return $this->comparableKey($this->representationOf($item));
    }

    /**
     * Claves comparables (ver `comparableKeyOf()`) de cada uno de los valores, conservando las claves.
     *
     * @return array<array-key, string>
     */
    private function comparableKeysOf(mixed $items): array
    {
        return array_map(fn($item) => $this->comparableKeyOf($item), $this->getArrayableItems($items));
    }

    /**
     * Representación de cada valor, para comparar con los campos de los items (`whereIn('id', $ids)`).
     */
    private function comparableValues(mixed $values): array
    {
        return array_values(array_map(fn($value) => $this->representationOf($value), $this->getArrayableItems($values)));
    }

    /**
     * Callback que compara cada item con `$value` (`===`), igual que `equality()` de Laravel: los objetos se
     * comparan con los items originales y el resto de valores con su representación.
     */
    private function matcher(mixed $value): callable
    {
        return match (true) {
            $this->useAsCallable($value) => $value,
            is_object($value)            => fn($item) => $item === $value,
            default                      => fn($item) => $this->representationOf($item) === $value,
        };
    }

    /**
     * Laravel: los campos se leen con `data_get()` sobre el item. Aquí, sobre su representación. Sin campo
     * (`sum()`, `max()`, `unique()`...) se usa la representación completa (por ejemplo, el valor de los VOs).
     */
    protected function valueRetriever($value)
    {
        if ($this->useAsCallable($value)) {
            return $value;
        }

        return fn($item) => $this->dataGet($item, $value);
    }

    /**
     * Se reutiliza la lógica de Laravel (operadores, enums, strings...), pero pasándole el valor del campo ya
     * resuelto sobre la representación del item. Los Value Objects se comparan por su valor.
     */
    protected function operatorForWhere($key, $operator = null, $value = null)
    {
        if ($this->useAsCallable($key)) {
            return $key;
        }

        $arguments    = array_map(
            fn($argument) => $argument instanceof AbstractValueObject ? $argument->value : $argument,
            func_get_args(),
        );
        $arguments[0] = 'value';
        $callback     = parent::operatorForWhere(...$arguments);

        return fn($item) => $callback(['value' => $this->dataGet($item, $key)]);
    }

    /**
     * Laravel convierte cualquier objeto `Arrayable`/`JsonSerializable` en un array con sus campos. Aquí los
     * objetos del dominio (entidades, DTOs y Value Objects) se tratan como un único item.
     */
    protected function getArrayableItems($items)
    {
        if (
            $items instanceof AbstractEntity
            || $items instanceof AbstractDataTransferObject
            || $items instanceof AbstractValueObject
        ) {
            return [$items];
        }

        return parent::getArrayableItems($items);
    }
}
