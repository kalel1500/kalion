<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Auth\Domain\Contracts;

interface Guard
{
    /**
     * Get the entity of the currently authenticated user.
     */
    public function user(): ?AuthenticatableEntity;

    /**
     * Determine if the current user is authenticated.
     */
    public function check(): bool;

    /**
     * Determine if the current user is a guest.
     */
    public function guest(): bool;

    /**
     * Get the ID of the currently authenticated user.
     */
    public function id(): int|string|null;
}
