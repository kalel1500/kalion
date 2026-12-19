<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\Collections\Concerns;

use BackedEnum;
use Thehouseofel\Kalion\Core\Domain\Contracts\Constructable;
use Thehouseofel\Kalion\Core\Domain\Contracts\Hydratable;
use Thehouseofel\Kalion\Core\Domain\Contracts\Parsable;
use Thehouseofel\Kalion\Core\Domain\Support\Type;

/**
 * Creación de la colección a partir de datos: `from()` y `hydrate()`.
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
        return static::build(Type::ensureArrayOrNull($value, scope: static::class) ?? [], false);
    }

    /**
     * Igual que `from()`, pero los items se crean a partir de datos sin tipar (`hydrate()`/`parse()`), por
     * ejemplo, datos de la BD o del front. `null` representa una colección vacía.
     */
    public static function hydrate($value): static
    {
        return static::build(Type::ensureArrayOrNull($value, scope: static::class) ?? [], true);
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
}
