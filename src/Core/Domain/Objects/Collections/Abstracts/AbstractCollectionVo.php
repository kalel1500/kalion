<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\Collections\Abstracts;

abstract class AbstractCollectionVo extends AbstractCollectionBase
{
    public function firstValue()
    {
        return $this->first()?->value;
    }
}
