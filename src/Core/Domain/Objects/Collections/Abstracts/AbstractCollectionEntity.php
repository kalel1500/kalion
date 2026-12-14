<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\Collections\Abstracts;

use Illuminate\Support\Arr;
use stdClass;
use Thehouseofel\Kalion\Core\Domain\Contracts\Hydratable;
use Thehouseofel\Kalion\Core\Domain\Contracts\Relatable;
use Thehouseofel\Kalion\Core\Domain\Exceptions\InvalidValueException;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Concerns\HasRelatableOptions;
use Thehouseofel\Kalion\Core\Domain\Objects\DataObjects\PaginationDataDto;
use Thehouseofel\Kalion\Core\Domain\Objects\Entities\AbstractEntity;
use Thehouseofel\Kalion\Core\Domain\Support\Internal\Serialization;
use Thehouseofel\Kalion\Core\Domain\Support\Type;

abstract class AbstractCollectionEntity extends AbstractCollectionBase implements Relatable, Hydratable
{
    use HasRelatableOptions;

    /**
     * Datos de paginación. Solo existen si la colección se creó a partir de una página (`from()` con
     * `current_page`); es la única fuente de verdad de `isPaginate()`.
     */
    protected ?PaginationDataDto $paginationData = null;

    public function jsonSerialize(): array
    {
        if (is_null($this->paginationData)) {
            return parent::jsonSerialize();
        }

        return [
            ...$this->paginationData->toArray(),
            'data' => $this->toArray(),
        ];
    }

    public function toArrayDb(): array
    {
        return $this->toArrayDynamic(__FUNCTION__);
    }

    public function toArrayWith(array $fields): array
    {
        return $this->toArrayDynamic(__FUNCTION__, $fields);
    }

    protected static function build(?array $data, bool $hydrate): static
    {
        $data ??= [];

        $paginationData = null;
        if (array_key_exists('current_page', $data)) {
            $paginationData = new PaginationDataDto(
                total       : $data['total'] ?? null,
                last_page   : $data['last_page'] ?? null,
                per_page    : intval($data['per_page']),
                current_page: $data['current_page'],
                path        : $data['path'],
                page_name   : 'page',
                html_links  : '--',
            );
            $data           = $data['data'];
        }

        $first = Arr::first($data);
        if (is_object($first) && get_class($first) === stdClass::class) {
            $data = Serialization::jsonToArray($data);
        }

        /** @var class-string<AbstractEntity> $entity */
        $entity = static::resolveItemType();
        $array  = [];
        foreach ($data as $key => $item) {
            if ($item instanceof $entity) {
                $array[$key] = $item;
            } else {
                $array[$key] = $hydrate ? $entity::hydrate($item) : $entity::from($item);
            }
        }
        $collection                 = new static($array);
        $collection->paginationData = $paginationData;
        return $collection;
    }

    /**
     * A null value represents an empty collection.
     */
    public static function from($value): static
    {
        $value = Type::ensureArrayOrNull($value);

        return static::build($value, false);
    }

    /**
     * A null value represents an empty collection.
     */
    public static function hydrate($value): static
    {
        $value = Type::ensureArrayOrNull($value);

        return static::build($value, true);
    }

    /**
     * Guarda las relaciones (`with`) e `isFull` de la colección y las aplica a cada una de sus entidades.
     */
    public function with(string|array|null $relations = null, bool|string|null $isFull = null): static
    {
        if (! is_null($relations) && ($relations === '' || is_array($relations) && in_array('', $relations))) {
            throw new InvalidValueException(sprintf('$with can not contain empty values on <%s>:<%s>. Maybe you can see the class AbstractEntity::setFirstRelation', class_basename(static::class), 'with'));
        }

        foreach ($this->items as $entity) {
            /** @var AbstractEntity $entity */
            $entity->with($relations, $isFull);
        }

        $this->with   = $relations;
        $this->isFull = $isFull;
        return $this;
    }

    public function isPaginate(): bool
    {
        return ! is_null($this->paginationData);
    }

    public function paginationData(): ?PaginationDataDto
    {
        return $this->paginationData;
    }

    /**
     * Descarta la información de paginación (se usa al derivar colecciones que ya no se corresponden con la página).
     */
    protected function clearPagination(): void
    {
        $this->paginationData = null;
    }

    /**
     * @experimental This method is subject to change (signature and behavior). It may be removed in future versions.
     */
    public static function createFake(int $number, int $startIdOn = 1, array $overwriteParams = []): static
    {
        /** @var AbstractEntity $entity */
        $entity = static::resolveItemType();
        $array  = [];
        for ($i = 0; $i <= $number; $i++) {
            $newId                    = $startIdOn + $i;
            $makeValuesRandom         = function ($item) use ($newId) {
                $hasInfoApply = (is_array($item) && (count($item) === 2));
                $value        = ($hasInfoApply) ? $item[0] : $item;
                if ($hasInfoApply && ! $item[1]) return $value;
                if (is_string($value)) return $value . $newId;
                if (is_int($value)) return $value + $newId;
                if (is_bool($value)) return ((bool)mt_rand(0, 1));
                return $value;
            };
            $newOverwriteParams       = array_map($makeValuesRandom, $overwriteParams);
            $newOverwriteParams['id'] = $newId;
            $array[]                  = $entity::createFake($newOverwriteParams);
        }
        return new static(...$array);
    }
}
