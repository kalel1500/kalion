<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Exceptions\Concerns;

use Thehouseofel\Kalion\Core\Domain\Support\Internal\DebugData;
use Throwable;
use UnexpectedValueException;

/**
 * Shared implementation of {@see \Thehouseofel\Kalion\Core\Domain\Contracts\Exceptions\KalionExceptionInterface}.
 *
 * The exception only stores its raw data. How it is presented to the client (JSON, error page or debug trace)
 * is decided at render time by the infrastructure layer.
 */
trait KalionExceptionBehavior
{
    const STATUS_CODE = 500;
    const MESSAGE     = '';

    protected int    $statusCode;
    protected ?array $data;
    protected bool   $success;

    /** @var array<string, string> */
    protected array $debugData;

    protected function initKalionException(
        int        $statusCode,
        string     $message,
        ?Throwable $previous = null,
        int        $code = 0,
        ?array     $data = null,
        bool       $success = false,
        array      $debugData = [],
    ): void
    {
        if ($message === '') {
            throw new UnexpectedValueException(kalion()->trans('k::error.exception_message_can_not_be_empty', ['exception' => static::class]));
        }

        parent::__construct($message, $code, $previous);

        $this->statusCode = $statusCode;
        $this->data       = $data;
        $this->success    = $success;

        // The values are dumped at throw time to keep a snapshot of their current state, and only in debug mode,
        // since they are never exposed otherwise.
        $this->debugData = kalion()->isDebug() ? DebugData::normalize($debugData) : [];
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getData(): ?array
    {
        return $this->data;
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }

    /**
     * @return array<string, string>
     */
    public function getDebugData(): array
    {
        return $this->debugData;
    }

    /**
     * Laravel calls this method when building the exception log context.
     */
    public function context(): array
    {
        return $this->debugData === [] ? [] : ['kalion_debug' => $this->debugData];
    }
}
