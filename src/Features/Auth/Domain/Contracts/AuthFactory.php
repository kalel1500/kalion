<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Auth\Domain\Contracts;

interface AuthFactory
{
    /**
     * Get a guard instance by name (null => default guard).
     */
    public function guard(?string $name = null): Guard;

    /**
     * Get the name of the default guard.
     */
    public function getDefaultGuard(): string;
}
