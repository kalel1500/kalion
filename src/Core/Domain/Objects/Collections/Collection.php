<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\Collections;

use Thehouseofel\Kalion\Core\Domain\Contracts\Relatable;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Abstracts\AbstractCollectionBase;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Concerns\HasRelatableOptions;
use Thehouseofel\Kalion\Core\Domain\Support\Type;

class Collection extends AbstractCollectionBase  implements Relatable
{
    use HasRelatableOptions;

    public function __construct($items = null)
    {
        $items = (is_null($items)) ? [] : $items;
        parent::__construct($items);
    }

    /**
     * A null value represents an empty collection.
     */
    public static function from($value): static
    {
        $value = Type::ensureArrayOrNull($value);

        return new static($value ?? []);
    }
}
