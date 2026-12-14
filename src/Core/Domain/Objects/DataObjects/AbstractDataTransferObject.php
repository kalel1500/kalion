<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\DataObjects;

use Illuminate\Contracts\Support\Jsonable;
use JsonSerializable;
use Stringable;
use Thehouseofel\Kalion\Core\Domain\Concerns\HasTryFrom;
use Thehouseofel\Kalion\Core\Domain\Contracts\Arrayable;
use Thehouseofel\Kalion\Core\Domain\Contracts\Constructable;
use Thehouseofel\Kalion\Core\Domain\Contracts\Hydratable;
use Thehouseofel\Kalion\Core\Domain\Contracts\MakeArrayable;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\ArrayVo;
use Thehouseofel\Kalion\Core\Domain\Support\Internal\Serialization;
use Thehouseofel\Kalion\Core\Domain\Support\Reflection\Dto\ReflectionConfig;
use Thehouseofel\Kalion\Core\Domain\Support\Reflection\UsesReflection;

abstract class AbstractDataTransferObject implements Arrayable, Constructable, Hydratable, MakeArrayable, Jsonable, JsonSerializable, Stringable
{
    use UsesReflection, HasTryFrom;

    protected static function reflectionConfig(): ReflectionConfig
    {
        return new ReflectionConfig(
            props_from_public       : true,
            allow_id_union          : false,
            allow_disable_reflection: true,
            expected_exception_class: AbstractDataTransferObject::class,
        );
    }

    public function toArray(): array
    {
        return [
            ...$this->props(),
            ...$this->computedProps(),
        ];
    }

    public function toMakeArray(): array
    {
        return $this->storageProps();
    }

    public function toArrayVo(): ArrayVo
    {
        return ArrayVo::from($this->toArray());
    }

    public function toObject(): object|array
    {
        return Serialization::jsonToObject($this->toArray());
    }

    public function toJson($options = 0): false|string
    {
        return json_encode($this->toArray(), $options);
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function __toString()
    {
        return $this->toJson();
    }
}
