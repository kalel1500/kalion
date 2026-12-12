<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\Collections\Abstracts;

use Thehouseofel\Kalion\Core\Domain\Contracts\ArrayResolvable;
use Thehouseofel\Kalion\Core\Domain\Contracts\MakeArrayable;
use Thehouseofel\Kalion\Core\Domain\Objects\DataObjects\AbstractDataTransferObject;
use Thehouseofel\Kalion\Core\Domain\Support\Type;

abstract class AbstractCollectionDto extends AbstractCollectionBase implements MakeArrayable, ArrayResolvable
{
    public function toMakeArray(): array
    {
        return array_map(fn(AbstractDataTransferObject $item) => $item->toMakeArray(), $this->items);
    }

    /**
     * A null value represents an empty collection.
     */
    public static function fromArray($value): static
    {
        $value = Type::ensureArrayOrNull($value);

        /** @var AbstractDataTransferObject $itemType */
        $itemType = static::resolveItemType();
        $res        = [];
        foreach ($value ?? [] as $key => $item) {
            $res[$key] = ($item instanceof $itemType) ? $item : $itemType::fromArray($item);
        }
        return new static($res);
    }

    /**
     * A null value represents an empty collection.
     */
    public static function resolveFromArray($value): static
    {
        $value = Type::ensureArrayOrNull($value);

        /** @var AbstractDataTransferObject $itemType */
        $itemType = static::resolveItemType();
        $res        = [];
        foreach ($value ?? [] as $key => $item) {
            $res[$key] = ($item instanceof $itemType) ? $item : $itemType::resolveFromArray($item);
        }
        return new static($res);
    }
}
