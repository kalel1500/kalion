<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\Collections\Concerns;

use BackedEnum;
use Illuminate\Support\Enumerable;
use Thehouseofel\Kalion\Core\Domain\Contracts\Constructable;
use Thehouseofel\Kalion\Core\Domain\Contracts\Hydratable;
use Thehouseofel\Kalion\Core\Domain\Contracts\Parsable;
use Thehouseofel\Kalion\Core\Domain\Support\Type;
use Traversable;

/**
 * Creación de la colección: constructor, `from()` y `hydrate()`.
 *
 * @internal This trait is intended for internal package usage only (AbstractCollectionBase).
 */
trait BuildsFromData
{
    /**
     * Crea la colección construyendo cada item con el método que corresponda a su tipo (`from()`).
     * Los items que ya son instancias del tipo se mantienen tal cual. `null` representa una colección vacía.
     */
    public static function from($value): static
    {
        return static::build(Type::ensureArrayOrNull($value) ?? [], false);
    }

    /**
     * Igual que `from()`, pero los items se crean a partir de datos sin tipar (`hydrate()`/`parse()`), por
     * ejemplo, datos de la BD o del front. `null` representa una colección vacía.
     */
    public static function hydrate($value): static
    {
        return static::build(Type::ensureArrayOrNull($value) ?? [], true);
    }

    /**
     * Crea la colección a partir de los datos, construyendo cada item con el método que corresponda a su tipo
     * (ver `resolveItemMakeMethod()`). Los items que ya son instancias del tipo se mantienen tal cual.
     */
    protected static function build(array $data, bool $hydrate): static
    {
        $itemType = static::resolveItemType();
        $method   = self::resolveItemMakeMethod($itemType, $hydrate);

        if ($method === null) {
            return new static($data);
        }

        $items = [];
        foreach ($data as $key => $item) {
            $items[$key] = ($item instanceof $itemType) ? $item : $itemType::$method($item);
        }

        return new static($items);
    }

    /**
     * Mismo criterio que la reflexión de entidades y DTOs: `hydrate()`/`parse()` al hidratar y `from()` al construir.
     */
    private static function resolveItemMakeMethod(?string $itemType, bool $hydrate): ?string
    {
        return match (true) {
            $itemType === null                                                 => null,
            $hydrate && is_a($itemType, Hydratable::class, allow_string: true) => 'hydrate',
            $hydrate && is_a($itemType, Parsable::class, allow_string: true)   => 'parse',
            is_a($itemType, BackedEnum::class, allow_string: true),
            is_a($itemType, Constructable::class, allow_string: true)          => 'from',
            default                                                            => null,
        };
    }

    /**
     * Normaliza los argumentos del constructor:
     * - Sin argumentos o con `null`: colección vacía (igual que Laravel).
     * - Un solo array (o colección/iterable que no sea un item): sus valores son los items, conservando las
     *   claves (igual que el constructor de Laravel, que es como se crean las colecciones internamente).
     * - En cualquier otro caso, cada argumento es un item (`new PostCollection($post1, $post2)`).
     */
    private function normalizeConstructorItems(array $arguments): array
    {
        $arguments = array_values($arguments);

        if (count($arguments) !== 1) {
            return $arguments;
        }

        $argument = $arguments[0];
        $itemType = static::resolveItemType();

        return match (true) {
            $arguments === [null]                                => [],
            is_array($argument)                                  => $argument,
            $itemType !== null && $argument instanceof $itemType => $arguments,
            $argument instanceof Enumerable                      => $argument->all(),
            $argument instanceof Traversable                     => iterator_to_array($argument),
            default                                              => $arguments,
        };
    }
}
