<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\Concerns;

use InvalidArgumentException;

trait EnsuresItemTypes
{
    /**
     * @template T of object
     * @param array $items
     * @param class-string<T> $class
     * @return list<T>
     */
    protected static function ensureListOf(array $items, string $class, string $context): array
    {
        foreach ($items as $item) {
            if (! $item instanceof $class) {
                throw new InvalidArgumentException(sprintf(
                    'The items of %s must be instances of %s, %s given.',
                    $context,
                    $class,
                    get_debug_type($item)
                ));
            }
        }

        return array_values($items);
    }

    protected static function ensureOneOf(string $value, array $allowed, string $context): string
    {
        if (! in_array($value, $allowed, true)) {
            throw new InvalidArgumentException(sprintf(
                'Invalid value "%s" for %s. Allowed values: %s.',
                $value,
                $context,
                implode(', ', $allowed)
            ));
        }

        return $value;
    }
}
