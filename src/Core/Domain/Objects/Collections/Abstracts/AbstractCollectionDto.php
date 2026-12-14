<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\Collections\Abstracts;

use Thehouseofel\Kalion\Core\Domain\Contracts\MakeArrayable;
use Thehouseofel\Kalion\Core\Domain\Objects\DataObjects\AbstractDataTransferObject;

abstract class AbstractCollectionDto extends AbstractCollectionBase implements MakeArrayable
{
    public function toMakeArray(): array
    {
        return array_map(fn(AbstractDataTransferObject $item) => $item->toMakeArray(), $this->items);
    }
}
