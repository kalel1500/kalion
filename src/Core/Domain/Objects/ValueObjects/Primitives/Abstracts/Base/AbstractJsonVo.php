<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Abstracts\Base;

use Thehouseofel\Kalion\Core\Domain\Exceptions\InvalidValueException;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\AbstractValueObject;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\JsonNullVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\JsonVo;

/**
 * JSON que representa un objeto o una lista. Se puede crear a partir del string JSON o de un `array`/`object`, y
 * `$value` siempre es el string JSON.
 *
 * Por defecto, un JSON inválido (o que no representa un objeto o una lista, como `'5'` o `'"a"'`) lanza
 * `InvalidValueException`. Con `fromAllowingInvalid()` se crea igualmente (ver `isInvalid()`), por ejemplo, para
 * leer columnas de la BD que pueden contener texto que no es JSON.
 *
 * @method JsonVo toNotNull()
 * @method JsonNullVo toNull()
 */
abstract class AbstractJsonVo extends AbstractValueObject
{
    protected const CLASS_REQUIRED = JsonVo::class;
    protected const CLASS_NULLABLE = JsonNullVo::class;
    protected const TYPE           = 'array|object|string';

    /**
     * @var string|null
     */
    public $value;

    protected ?array            $valueArray  = null;
    protected array|object|null $valueObject = null;
    protected bool              $invalid     = false;

    /**
     * @param bool $allowInvalid Si es `true`, un JSON inválido no lanza excepción (ver `isInvalid()`).
     * @throws InvalidValueException Si el JSON es inválido y `$allowInvalid` es `false`.
     */
    public function __construct(mixed $value, bool $allowInvalid = false)
    {
        parent::__construct($value);

        if (! is_null($value)) {
            $this->decode($value, $allowInvalid);
        }
    }

    /**
     * Igual que `from()`, pero si el JSON es inválido no lanza excepción: guarda el valor tal cual y
     * `isInvalid()` devuelve `true`. El resto de validaciones (tipo, nulabilidad) se mantienen.
     */
    public static function fromAllowingInvalid($value): static
    {
        return new static($value, true);
    }

    /**
     * El JSON decodificado como array asociativo (`null` si el valor es `null` o el JSON es inválido).
     */
    public function toArray(): ?array
    {
        return $this->valueArray;
    }

    /**
     * El JSON decodificado como objeto: `stdClass` para los objetos JSON y `array` para las listas
     * (`null` si el valor es `null` o el JSON es inválido).
     */
    public function toObject(): array|object|null
    {
        return $this->valueObject;
    }

    /**
     * Indica si el JSON es inválido (solo es posible si se ha creado con `fromAllowingInvalid()`).
     */
    public function isInvalid(): bool
    {
        return $this->invalid;
    }

    public function isEmpty(): bool
    {
        return empty($this->value) || empty($this->valueArray);
    }

    private function decode(array|object|string $value, bool $allowInvalid): void
    {
        $json = is_string($value) ? $value : json_encode($value);

        $this->value = $json === false ? null : $json;
        $decoded     = $json === false ? null : json_decode($json, true);

        if (is_array($decoded) && json_last_error() === JSON_ERROR_NONE) {
            $this->valueArray  = $decoded;
            $this->valueObject = json_decode($json);
            return;
        }

        if (! $allowInvalid) {
            throw new InvalidValueException(sprintf('<%s> requires a valid JSON object or list.', class_basename(static::class)));
        }

        $this->invalid = true;
    }
}
