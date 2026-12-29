<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Contracts\Exceptions;

use Throwable;

/**
 * Exception that knows how it must be answered to the client with the standard
 * Kalion response structure: `['success' => bool, 'message' => string, 'data' => ?array]`.
 */
interface KalionExceptionInterface extends Throwable
{
    /**
     * HTTP status code of the response.
     */
    public function getStatusCode(): int;

    /**
     * Public, JSON-serializable data returned in the `data` key of the response.
     */
    public function getData(): ?array;

    /**
     * Value returned in the `success` key of the response.
     */
    public function isSuccess(): bool;

    /**
     * Internal diagnostic data, already normalized to strings. It is only collected when debug mode is enabled.
     *
     * @return array<string, string>
     */
    public function getDebugData(): array;

    /**
     * Additional context consumed by Laravel's exception logger.
     */
    public function context(): array;
}
