<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Abstracts;

use Illuminate\Support\Str;
use Thehouseofel\Kalion\Core\Domain\Contracts\Resolvable;
use Thehouseofel\Kalion\Core\Domain\Exceptions\InvalidValueException;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Abstracts\Base\AbstractIntVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\IdNullVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\IdVo;

/**
 * @method IdVo toNotNull()
 * @method IdNullVo toNull()
 */
abstract class AbstractId extends AbstractIntVo implements Resolvable
{
    protected const CLASS_REQUIRED = IdVo::class;
    protected const CLASS_NULLABLE = IdNullVo::class;

    /**
     * Valor mínimo permitido. Si es `null`, se usa el de la configuración (`kalion()->config()->minimumValueForId()`).
     */
    protected ?int $minimumValueForId = null;

    protected function validateValue(mixed $value): void
    {
        $minimum = $this->minimumValueForId ?? kalion()->config()->minimumValueForId();

        if ($value < $minimum) {
            throw new InvalidValueException(sprintf('<%s> does not allow the value <%s>.', class_basename(static::class), $value));
        }
    }

    /**
     * @param int|null $value
     * @return ($value is null ? IdNullVo : IdVo)
     */
    public static function resolve($value): object
    {
        $class = is_null($value) ? static::CLASS_NULLABLE : static::CLASS_REQUIRED;
        return $class::parse($value);
    }

    public static function isIdClass(string $class): bool
    {
        if (! class_exists($class)) {
            return false;
        }

        $short = Str::afterLast($class, '\\');

        return str_starts_with($short, 'Id') || is_subclass_of($class, self::class);
    }
}
