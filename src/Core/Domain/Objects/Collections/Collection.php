<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\Collections;

use Thehouseofel\Kalion\Core\Domain\Contracts\Arrayable;
use Thehouseofel\Kalion\Core\Domain\Contracts\ArrayConvertible;
use Thehouseofel\Kalion\Core\Domain\Contracts\Relatable;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Abstracts\AbstractCollectionBase;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Concerns\HasRelatableOptions;

class Collection extends AbstractCollectionBase  implements Relatable, Arrayable, ArrayConvertible
{
    use HasRelatableOptions;

    public function __construct($items = null)
    {
        $items = (is_null($items)) ? [] : $items;
        parent::__construct($items);
    }

    public static function fromArray(?array $data, string|array|null $with = null, bool|string|null $isFull = null): static
    {
        $collection         = new static($data ?? []);
        $collection->with   = $with;
        $collection->isFull = $isFull;
        return $collection;
    }
}
