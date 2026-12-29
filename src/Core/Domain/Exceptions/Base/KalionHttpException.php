<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Exceptions\Base;

use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Thehouseofel\Kalion\Core\Domain\Contracts\Exceptions\KalionExceptionInterface;
use Thehouseofel\Kalion\Core\Domain\Exceptions\Concerns\KalionExceptionBehavior;
use Throwable;

class KalionHttpException extends RuntimeException implements KalionExceptionInterface, HttpExceptionInterface
{
    use KalionExceptionBehavior;

    /**
     * Whether Laravel's debug trace (instead of the error page) is rendered when debug mode is enabled.
     */
    const SHOULD_RENDER_TRACE = false;

    /**
     * Whether the error page shows the logout button (requires `kalion.exceptions.http.show_logout_form`).
     */
    const SHOW_LOGOUT_FORM = false;

    /** @var array<string, string> */
    protected array $headers = [];

    /**
     * @param array|null $data Public, JSON-serializable data included in the response.
     * @param array $debugData Internal diagnostic data; it may contain non-serializable values.
     * @param array<string, string> $headers Headers added to the response.
     */
    public function __construct(
        ?int       $statusCode = null,
        ?string    $message = null,
        ?Throwable $previous = null,
        int        $code = 0,
        ?array     $data = null,
        bool       $success = false,
        array      $debugData = [],
        array      $headers = [],
    )
    {
        $this->initKalionException(
            statusCode: $statusCode ?? static::STATUS_CODE,
            message   : $message ?? static::MESSAGE,
            previous  : $previous,
            code      : $code,
            data      : $data,
            success   : $success,
            debugData : $debugData,
        );

        $this->headers = $headers;
    }

    public function getHeaders(): array
    {
        return $this->headers;
    }
}
