<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Abstracts\Base;

use Thehouseofel\Kalion\Core\Domain\Exceptions\InvalidValueException;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\AbstractValueObject;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\BoolNullVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\BoolVo;

/**
 * @method BoolVo toNotNull()
 * @method BoolNullVo toNull()
 */
abstract class AbstractBoolVo extends AbstractValueObject
{
    protected const CLASS_REQUIRED = BoolVo::class;
    protected const CLASS_NULLABLE = BoolNullVo::class;

    /**
     * Además de `bool`, acepta `0`, `1`, `'0'` y `'1'`, que es como guardan los booleanos algunas bases de datos
     * (MySQL, SQLite, Oracle...), para que `from()` funcione con los datos leídos de la BD.
     */
    protected const TYPE = 'bool|int|string';

    /**
     * @var bool|null
     */
    public $value;

    public static function parse($value): static
    {
        return static::from(!is_null($value) ? (bool)$value : $value);
    }

    public function isTrue(): bool
    {
        return $this->value === true;
    }

    public function isFalse(): bool
    {
        return $this->value === false;
    }

    protected function validateValue(mixed $value): void
    {
        if (! in_array($value, [true, false, 0, 1, '0', '1'], true)) {
            throw new InvalidValueException(sprintf('<%s> does not allow the value <%s> as valid boolean.', class_basename(static::class), $value));
        }
    }

    protected function normalizeValue(mixed $value): bool
    {
        return (bool)$value;
    }

    public static function true(): static
    {
        return new static(true);
    }

    public static function false(): static
    {
        return new static(false);
    }
}
