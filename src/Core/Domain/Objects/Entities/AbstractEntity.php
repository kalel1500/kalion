<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\Entities;

use Illuminate\Contracts\Support\Jsonable;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use JsonSerializable;
use ReflectionClass;
use Stringable;
use Thehouseofel\Kalion\Core\Domain\Concerns\HasTryFrom;
use Thehouseofel\Kalion\Core\Domain\Contracts\Arrayable;
use Thehouseofel\Kalion\Core\Domain\Contracts\BuildArrayable;
use Thehouseofel\Kalion\Core\Domain\Contracts\Constructable;
use Thehouseofel\Kalion\Core\Domain\Contracts\Hydratable;
use Thehouseofel\Kalion\Core\Domain\Contracts\Relatable;
use Thehouseofel\Kalion\Core\Domain\Exceptions\Database\EntityRelationException;
use Thehouseofel\Kalion\Core\Domain\Exceptions\RequiredDefinitionException;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Abstracts\AbstractCollectionEntity;
use Thehouseofel\Kalion\Core\Domain\Objects\DataObjects\SnapshotDiff;
use Thehouseofel\Kalion\Core\Domain\Objects\Entities\Attributes\Computed;
use Thehouseofel\Kalion\Core\Domain\Objects\Entities\Attributes\RelationOf;
use Thehouseofel\Kalion\Core\Domain\Support\Reflection\Dto\ComputedMetadata;
use Thehouseofel\Kalion\Core\Domain\Support\Reflection\Dto\ReflectionConfig;
use Thehouseofel\Kalion\Core\Domain\Support\Reflection\UsesReflection;

abstract class AbstractEntity implements Arrayable, BuildArrayable, Constructable, Hydratable, Relatable, Jsonable, JsonSerializable, Stringable
{
    use UsesReflection, ParsesRelationDefinitions, HasTryFrom;

    protected static ?array       $fillable      = null;
    protected static string       $primaryKey    = 'id';
    protected static bool         $incrementing  = true;

    protected ?array           $with      = null;
    protected bool|string|null $isFull    = null;
    protected array            $rawData       = [];
    protected array            $relations = [];
    protected array            $computed  = [];
    protected array            $domainEvents = [];

    protected static function reflectionConfig(): ReflectionConfig
    {
        return new ReflectionConfig(
            props_from_public       : false,
            allow_id_union          : true,
            allow_disable_reflection: false,
            expected_exception_class: AbstractEntity::class,
        );
    }

    protected function afterBuild(array $data): void
    {
        $this->rawData = $data;
    }

    public function toArray(): array
    {
        $data   = $this->props();
        $isFull = $this->normalizeIsFull($this->isFull ?? kalion()->config()->entityCalculatedPropsMode()); // kalion.entity_calculated_props_mode => s
        $data   = array_merge($data, $this->computedPropsForContext($isFull));

        if ($this->with) {
            foreach ($this->with as $key => $rel) {
                $relation = (is_array($rel)) ? $key : $rel;
                [$relation, $isFull] = $this->getInfoFromRelationWithFlag($relation);
                $data[Str::snake($relation)] = $this->$relation()?->toArray();
            }
        }

        return $data;
    }

    /**
     * Normaliza los flags de la configuración ('f' => full, 's' => simple).
     * Cualquier otro string se considera un contexto.
     */
    private function normalizeIsFull(bool|string|null $isFull): bool|string
    {
        return match ($isFull) {
            'f'         => true,
            's', null   => false,
            default     => $isFull,
        };
    }

    private function computedPropsForContext(bool|string $isFull): array
    {
        return $this->computedProps(
            fn(ComputedMetadata $meta) => $this->contextMatch($isFull, $meta->contexts, $meta->addOnFull)
        );
    }

    private function contextMatch(bool|string $isFull, array $attributeContexts, bool $addOnFull): bool
    {
        // AS_ATTRIBUTE: se añade siempre (también en modo simple)
        if (in_array(Computed::AS_ATTRIBUTE, $attributeContexts)) {
            return true;
        }

        // IS_FULL: sin contextos, o con contextos + addOnFull = true
        if ($isFull === true) {
            return empty($attributeContexts) || $addOnFull;
        }

        // IS_CONTEXT: si el contexto está en contexts (independiente de addOnFull)
        if (is_string($isFull)) {
            return in_array($isFull, $attributeContexts);
        }

        // IS_SIMPLE (false): solo los AS_ATTRIBUTE
        return false;
    }

    /**
     * Datos para reconstruir la entidad con `from()`: `props()` con las fechas en su formato de construcción
     * (`buildProps()`) y las relaciones cargadas (`with()`) con su propio `toBuildArray()`, para poder volver a
     * cargarlas con `with()`. A diferencia de `toArray()`, no incluye los métodos `#[Computed]` ni depende de la
     * configuración de serialización.
     */
    public function toBuildArray(): array
    {
        $data = $this->buildProps();

        foreach ($this->with ?? [] as $key => $rel) {
            [$relation] = $this->getInfoFromRelationWithFlag(is_array($rel) ? $key : $rel);
            $data[Str::snake($relation)] = $this->$relation()?->toBuildArray();
        }

        return $data;
    }

    /**
     * Datos para persistir la entidad: `props()` con las fechas en su formato de construcción (`buildProps()`),
     * filtrados por `$fillable` (si está definido) o, si no, sin `created_at`, `updated_at`, `deleted_at` ni la
     * clave primaria autoincremental (salvo que `$keepId` sea `true`).
     */
    public function toStorageArray($keepId = false): array
    {
        $array = $this->buildProps();
        if (! is_null(static::$fillable)) {
            return Arr::only($array, static::$fillable);
        }
        if (static::$incrementing && ! $keepId) unset($array[static::$primaryKey]);
        unset($array['created_at']);
        unset($array['updated_at']);
        unset($array['deleted_at']);
        return $array;
    }

    public function toArrayWith(array $fields, $fromStorage = false): array
    {
        $arrayValues = $fromStorage ? $this->toStorageArray() : $this->props();
        foreach ($arrayValues as $key => $value) {
            if (! in_array($key, $fields)) unset($arrayValues[$key]);
        }
        return $arrayValues;
    }

    public function toArrayWithout(array $fields, $fromStorage = false): array
    {
        $array = $fromStorage ? $this->toStorageArray() : $this->props();
        foreach ($fields as $field) {
            unset($array[$field]);
        }

        return $array;
    }

    public function toJson($options = 0)
    {
        return json_encode($this->jsonSerialize(), $options);
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function __toString()
    {
        return (string)$this->toJson();
    }

    public function with(string|array|null $relations = null, bool|string|null $isFull = null): static
    {
        $this->isFull = $isFull;

        if (! $relations) return $this;

        $relations       = is_array($relations) ? $relations : [$relations];
        $entityRelations = [];

        $this->assertUniqueRelations($relations);

        foreach ($relations as $key => $segment) {

            if (is_null($segment)) continue;

            $currentSegment = ($isKey = is_string($key)) ? $key : $segment;

            $currentRels = explode('.', $currentSegment);
            $entityRel   = $currentRels[0];
            unset($currentRels[0]);
            $hasRelsAfterPoint = ($relsAfterPoint = implode('.', $currentRels)) !== '';

            $subRels = ($isKey)
                ? ($hasRelsAfterPoint ? [$relsAfterPoint => $segment] : $segment)
                : ($hasRelsAfterPoint ? $relsAfterPoint : null);

            $entityRelations[] = $entityRel;
            [$entityRelName, $currentIsFull] = $this->getInfoFromRelationWithFlag($entityRel);
            $this->setCurrentRelation($entityRelName);
            $this->setDeepRelations($entityRelName, $subRels, $currentIsFull);
        }

        $this->with   = $entityRelations;
        return $this;
    }

    /**
     * Añade (o sobrescribe) datos crudos de la entidad, normalmente relaciones cargadas después de crearla.
     * No aplica ninguna relación: hay que llamar después a `with()` con las relaciones e `isFull` deseados.
     *
     * Ej: `$post->mergeRawData(['tags' => $tags])->with(['comments', 'tags'], true);`
     */
    public function mergeRawData(array $data): static
    {
        $this->rawData = array_merge($this->rawData, $data);
        return $this;
    }

    private function setCurrentRelation(string $relation): void
    {
        $relationName = Str::snake($relation);
        if (! array_key_exists($relationName, $this->rawData)) {
            throw EntityRelationException::relationNotLoadedInEloquentResult($relationName, static::class);
        }
        $relationData = $this->rawData[$relationName];

        $ref        = new ReflectionClass(static::class); // REFLECTION - delete
        $attributes = $ref->getMethod($relation)->getAttributes(RelationOf::class);

        if (empty($attributes)) {
            $class = static::class;
            throw new RequiredDefinitionException("The $class::$relation method must have the #[RelationOf(...)] attribute defined.");
        }

        /** @var AbstractEntity|AbstractCollectionEntity $class */
        $class                      = $attributes[0]->newInstance()->class;
        $this->relations[$relation] = $class::from($relationData);
    }

    private function setDeepRelations(string $relation, string|array|null $relationRels, bool|string|null $isFull): void
    {
        /** @var AbstractEntity|AbstractCollectionEntity|null $relationItem */
        $relationItem = $this->relations[$relation];

        if ($relationItem instanceof Relatable) {
            $relationItem->with($relationRels, $isFull);
        }
    }

    protected function getRelation()
    {
        $name = debug_backtrace()[1]['function'];
        if (! array_key_exists($name, $this->relations)) {
            throw EntityRelationException::relationNotSetInEntitySetup($name, static::class);
        }
        return $this->relations[$name];
    }

    protected function computed(callable $value, ?string $key = null)
    {
        $cacheKey = debug_backtrace()[1]['function'];

        if (! is_null($key)) {
            $cacheKey = $cacheKey . ':' . $key;
        }

        return $this->computed[$cacheKey] ??= $value();
    }

    protected function record(object $event): void
    {
        $this->domainEvents[] = $event;
    }

    /**
     * @return object[]
     */
    public function pullDomainEvents(): array
    {
        $events = $this->domainEvents;
        $this->domainEvents = [];
        return $events;
    }

    protected function diffSnapshots(array $oldSnapshot, array $newSnapshot): SnapshotDiff
    {
        return SnapshotDiff::between($oldSnapshot, $newSnapshot);
    }


    public static function createFake(?array $overwriteParams = null): static|null
    {
        return null;
    }
}
