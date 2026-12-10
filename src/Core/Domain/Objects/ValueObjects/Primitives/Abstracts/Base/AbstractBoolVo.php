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
     * @var bool|null
     */
    public $value;

    public function __construct($value)
    {
        $this->ensureIsValidValue($value);
        $this->value = is_null($value) ? null : boolval($value);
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

    private function ensureIsValidValue($value): void
    {
        $this->checkNullable($value);

        $isValidBool = fn($v) => is_bool($v) || (($v == 0 || $v == 1));
        if (! is_null($value) && ! $isValidBool($value)) {
            throw new InvalidValueException(sprintf('<%s> does not allow the value <%s> as valid boolean.', class_basename(static::class), $value));
        }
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
