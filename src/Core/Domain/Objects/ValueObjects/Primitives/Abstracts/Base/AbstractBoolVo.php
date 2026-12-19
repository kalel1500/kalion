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

    protected const TYPE = 'bool';

    /**
     * @var bool|null
     */
    public $value;

    /**
     * Además de `bool`, acepta `0`, `1`, `'0'` y `'1'`, que es como devuelven los booleanos algunas bases de datos
     * (MySQL, SQLite, Oracle...), para poder crear el VO con los datos leídos de la BD.
     *
     * @throws InvalidValueException Si es un `int` o un `string` distinto de `0`, `1`, `'0'` y `'1'`.
     */
    public static function from($value): static
    {
        if (is_int($value) || is_string($value)) {
            $value = match ($value) {
                0, '0'  => false,
                1, '1'  => true,
                default => throw new InvalidValueException(sprintf('<%s> does not allow the value <%s> as valid boolean.', class_basename(static::class), $value)),
            };
        }

        return new static($value);
    }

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

    public static function true(): static
    {
        return new static(true);
    }

    public static function false(): static
    {
        return new static(false);
    }
}
