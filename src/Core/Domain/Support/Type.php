<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Support;

use Illuminate\Support\Traits\Macroable;
use TypeError;

class Type
{
    use Macroable;

    public static function ensureArrayOrNull(mixed $value, int $argumentPosition = 1, string $argumentName = 'value'): ?array
    {
        if ($value === null || is_array($value)) {
            return $value;
        }

        self::throwTypeError($value, '?array', $argumentPosition, $argumentName);
    }

    public static function ensureArrayOrStringOrNull(mixed $value, int $argumentPosition = 1, string $argumentName = 'value'): array|string|null
    {
        if ($value === null || is_array($value) || is_string($value)) {
            return $value;
        }

        self::throwTypeError($value, 'array|string|null', $argumentPosition, $argumentName);
    }

    /**
     * It throws a TypeError in the native PHP 8 format pointing to the method that called Type.
     */
    public static function throwTypeError(
        mixed  $value,
        string $expectedType,
        int    $argumentPosition = 1,
        string $argumentName = 'value'
    ): never
    {
        $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 3);

        // If it is called from within another Type method (such as ensureArrayOrNull),
        // we move up one more level on the stack to point to the actual caller (e.g., PostEntity::from).
        $caller = ($backtrace[1]['class'] ?? null) === self::class
            ? ($backtrace[2] ?? null)
            : ($backtrace[1] ?? null);

        $target = isset($caller['class'], $caller['function'])
            ? "{$caller['class']}::{$caller['function']}()"
            : 'function';

        throw new TypeError(sprintf(
            '%s: Argument #%d ($%s) must be of type %s, %s given',
            $target,
            $argumentPosition,
            $argumentName,
            $expectedType,
            get_debug_type($value)
        ));
    }
}
