<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Abstracts\Base;

use Thehouseofel\Kalion\Core\Domain\Exceptions\InvalidValueException;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\AbstractValueObject;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\JsonNullVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\JsonVo;
use Thehouseofel\Kalion\Core\Domain\Support\Internal\Serialization;

/**
 * @method JsonVo toNotNull()
 * @method JsonNullVo toNull()
 */
abstract class AbstractJsonVo extends AbstractValueObject
{
    protected const CLASS_REQUIRED = JsonVo::class;
    protected const CLASS_NULLABLE = JsonNullVo::class;

    /**
     * @var null|array|object|string
     */
    public $value;

    protected ?array            $valueArray  = null;
    protected array|object|null $valueObject = null;
    protected ?string           $valueString = null;
    protected bool              $invalidJson = false;

    public function __construct($value, bool $try = false)
    {
        $this->ensureIsValidValue($value);
        $this->setValues($value, $try);
        $this->value = $this->valueString;
    }

    protected function ensureIsValidValue($value): void
    {
        $this->checkNullable($value);

        if (! empty($value) && (! is_string($value) && ! is_array($value) && ! is_object($value))) {
            throw new InvalidValueException(sprintf('<%s> must have a value of type string object or array.', class_basename(static::class)));
        }
    }

    protected function setValues($value, bool $try): void
    {
        $executed = false;
        $isInvalid = false;

        if (is_string($value)) {
            $valueArray  = json_decode($value, true);
            $valueObject = json_decode($value);
            $this->valueString = $value;
            $executed          = true;

            if (!is_string($valueArray)) {
                $this->valueArray  = $valueArray;
                $this->valueObject = $valueObject;
            } else {
                $isInvalid = true;
            }
        }

        if (is_array($value) || is_object($value)) {
            $this->valueArray  = Serialization::jsonToArray($value);
            $this->valueObject = Serialization::jsonToObject($value);
            $this->valueString = (! $decoded = json_encode($value)) ? null : $decoded;
            $executed          = true;
        }

        if ($executed && ($isInvalid || json_last_error() !== JSON_ERROR_NONE)) {
            if (! $try) {
                throw new InvalidValueException(sprintf('Invalid JSON passed to constructor of class <%s>.', class_basename(static::class)));
            }
            $this->invalidJson = true;
        }
    }

    public static function tryFromJson($value): static
    {
        return new static($value, true);
    }

    public function decodeAssoc(): ?array
    {
        return $this->valueArray;
    }

    public function decodeObj(): array|object|null
    {
        return $this->valueObject;
    }

    public function invalidJson(): bool
    {
        return $this->invalidJson;
    }

    public function isNull(): bool
    {
        return is_null($this->value);
    }

    public function isEmpty(): bool
    {
        return empty($this->value) || empty($this->valueArray);
    }
}
