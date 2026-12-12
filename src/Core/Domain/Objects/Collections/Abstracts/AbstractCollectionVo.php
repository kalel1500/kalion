<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\Collections\Abstracts;

use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\AbstractValueObject;
use Thehouseofel\Kalion\Core\Domain\Support\Type;

abstract class AbstractCollectionVo extends AbstractCollectionBase
{
    public function firstValue()
    {
        return $this->first()?->value;
    }

    /**
     * A null value represents an empty collection.
     */
    public static function fromArray($value, ?callable $valueModifierCallback = null): static
    {
        $value = Type::ensureArrayOrNull($value);

        $itemType = static::resolveItemType();
        $res        = [];
        foreach ($value ?? [] as $key => $item) {
            if ($item instanceof $itemType) {
                $res[$key] = $item;
            } else {
                if (! is_null($valueModifierCallback)) {
                    $item = $valueModifierCallback($item);
                }
                $res[$key] = new $itemType($item);
            }
        }
        return new static($res);
    }
}
