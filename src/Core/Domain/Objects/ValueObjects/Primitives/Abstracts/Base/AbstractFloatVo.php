<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Abstracts\Base;

use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\AbstractValueObject;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\FloatNullVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\FloatVo;

/**
 * @method FloatVo toNotNull()
 * @method FloatNullVo toNull()
 */
abstract class AbstractFloatVo extends AbstractValueObject
{
    protected const CLASS_REQUIRED = FloatVo::class;
    protected const CLASS_NULLABLE = FloatNullVo::class;
    protected const TYPE           = 'float';

    /**
     * @var float|null
     */
    public $value;

    public static function parse($value): static
    {
        return static::from(!is_null($value) ? (float)$value : $value);
    }

    public function isBiggerThan(float $number): bool
    {
        return $this->value > $number;
    }

    public function isLessThan(float $number): bool
    {
        return $this->value < $number;
    }

    public function equals(float $number): bool
    {
        return $this->value === $number;
    }

    public function isBiggerOrEqualThan(float $number): bool
    {
        return $this->value >= $number;
    }

    public function isLessOrEqualThan(float $number): bool
    {
        return $this->value <= $number;
    }

    /**
     * Como en el modo estricto de PHP, `TYPE = 'float'` también acepta un `int`, que se guarda como `float`.
     */
    protected function normalizeValue(mixed $value): float
    {
        return (float)$value;
    }
}
