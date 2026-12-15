<?php

namespace Thehouseofel\Kalion\Core\Domain\Objects\Collections\Concerns;

/**
 * @internal This class is intended for internal package usage only.
 */
trait HasRelatableOptions
{
    protected string|array|null $with   = null;
    protected bool|string|null  $isFull = null;

    public function with(string|array|null $relations = null, bool|string|null $isFull = null): static
    {
        $this->with   = $relations;
        $this->isFull = $isFull;
        return $this;
    }

    protected function relationOptions(): ?array
    {
        return [$this->with, $this->isFull];
    }
}
