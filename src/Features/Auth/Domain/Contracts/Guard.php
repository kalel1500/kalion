<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Auth\Domain\Contracts;

use Thehouseofel\Kalion\Features\Auth\Domain\Objects\DataObjects\LoginFieldDto;

interface Guard
{
    /**
     * Get the name of the guard.
     */
    public function name(): string;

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

    /**
     * Get the field used to log in with this guard.
     */
    public function loginField(): LoginFieldDto;

    /**
     * Get the class of the user model of the guard.
     *
     * @return class-string
     */
    public function modelClass(): string;

    /**
     * Get the class of the user entity of the guard.
     *
     * @return class-string<AuthenticatableEntity>
     */
    public function entityClass(): string;
}
