<?php

namespace Thehouseofel\Kalion\Core\Domain\Objects\Collections\Concerns;

/**
 * @internal This class is intended for internal package usage only.
 */
trait HasRelatableOptions
{
    protected string|array|null $with   = null;
    protected bool|string|null  $isFull = null;

    public function setWith(string|array|null $with = null, bool|string|null $isFull = null): static
    {
        $this->with = $with;
        $this->isFull = $isFull;
        return $this;
    }
}
