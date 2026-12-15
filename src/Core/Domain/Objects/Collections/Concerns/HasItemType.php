<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\Collections\Concerns;

use Illuminate\Support\Collection as IlluminateCollection;
use ReflectionClass;
use Thehouseofel\Kalion\Core\Domain\Exceptions\RequiredDefinitionException;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Attributes\CollectionOf;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Collection;
use TypeError;

/**
 * Resolución y validación del tipo de los items (`#[CollectionOf(...)]`).
 *
 * @internal This trait is intended for internal package usage only (AbstractCollectionBase).
 */
trait HasItemType
{
    /** @var array<class-string, class-string|null> */
    private static array $itemTypeCache = [];

    /**
     * Tipo de los items definido con `#[CollectionOf(...)]`, o `null` en la `Collection` genérica (y sus hijas),
     * que acepta cualquier valor.
     *
     * @return class-string|null
     */
    protected static function resolveItemType(): ?string
    {
        $className = static::class;

        if (array_key_exists($className, self::$itemTypeCache)) {
            return self::$itemTypeCache[$className];
        }

        if (is_a($className, Collection::class, allow_string: true)) {
            return self::$itemTypeCache[$className] = null;
        }

        $attributes = (new ReflectionClass($className))->getAttributes(CollectionOf::class); // REFLECTION - cached

        if ($attributes === []) {
            throw new RequiredDefinitionException(sprintf('Collection %s must define #[CollectionOf(...)]', $className));
        }

        return self::$itemTypeCache[$className] = $attributes[0]->newInstance()->class;
    }

    /**
     * Indica si el valor puede ser un item de esta colección.
     */
    protected function acceptsItem(mixed $item): bool
    {
        $itemType = static::resolveItemType();

        return $itemType === null || $item instanceof $itemType;
    }

    /**
     * Indica si todos los valores pueden ser items de esta colección.
     */
    protected function acceptsItems(iterable $items): bool
    {
        if (static::resolveItemType() === null) {
            return true;
        }

        foreach ($items as $item) {
            if (! $this->acceptsItem($item)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @throws TypeError Si el valor no es del tipo de los items de la colección.
     */
    protected function assertItemType(mixed $item): void
    {
        if (! $this->acceptsItem($item)) {
            throw $this->itemTypeError($item);
        }
    }

    /**
     * @throws TypeError Si algún valor no es del tipo de los items de la colección.
     */
    protected function assertItemsType(array $items): array
    {
        if (static::resolveItemType() === null) {
            return $items;
        }

        foreach ($items as $item) {
            $this->assertItemType($item);
        }

        return $items;
    }

    /**
     * Crea un `TypeError` con el formato nativo de PHP que apunta al método de la colección llamado desde
     * fuera (`from()`, `push()`, `put()`, `new`...) y a la línea desde la que se llamó.
     */
    private function itemTypeError(mixed $item): TypeError
    {
        $caller = null;
        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS) as $frame) {
            if (isset($frame['class']) && is_a($frame['class'], IlluminateCollection::class, allow_string: true)) {
                $caller = $frame;
                continue;
            }

            if ($caller !== null) {
                break;
            }
        }

        return new TypeError(sprintf(
            '%s::%s(): Argument #1 ($item) must be of type %s, %s given, called in %s on line %s',
            static::class,
            $caller['function'] ?? '__construct',
            static::resolveItemType(),
            get_debug_type($item),
            $caller['file'] ?? 'unknown',
            $caller['line'] ?? 0,
        ));
    }
}
