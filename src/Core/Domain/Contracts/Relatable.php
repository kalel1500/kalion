<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Contracts;

interface Relatable
{
    public function setWith(string|array|null $with): static;

    /**
     * A null value represents an empty collection.
     */
    public static function from($value, string|array|null $with = null, bool|string|null $isFull = null): static;
}
