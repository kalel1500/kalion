<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Core\Domain\Objects\Collections\Abstracts;

use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection as IlluminateCollection;
use Illuminate\Support\Str;
use stdClass;
use Thehouseofel\Kalion\Core\Domain\Concerns\HasTryFrom;
use Thehouseofel\Kalion\Core\Domain\Contracts\Arrayable;
use Thehouseofel\Kalion\Core\Domain\Contracts\BuildArrayable;
use Thehouseofel\Kalion\Core\Domain\Contracts\Constructable;
use Thehouseofel\Kalion\Core\Domain\Contracts\Hydratable;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Collection;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Concerns\BuildsFromData;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Concerns\DerivesCollections;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Concerns\HasConversions;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Concerns\HasItemType;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Concerns\ResolvesItemData;
use Thehouseofel\Kalion\Core\Domain\Objects\Entities\ParsesRelationDefinitions;

/**
 * Colección tipada del dominio. Extiende la colección de Laravel, por lo que admite todos sus métodos, con estas
 * diferencias:
 *
 * - Tipado: los items deben ser del tipo definido con `#[CollectionOf(...)]` (cualquier valor en `Collection`).
 *   Se valida al crearla y en los métodos que añaden items (`push`, `put`, `prepend`, `transform`, `splice`...).
 * - Callbacks: siempre reciben los items originales (entidades, DTOs, Value Objects...), no arrays.
 * - Campos y valores: se leen y comparan sobre la representación de los items (su `toArray()`, con las
 *   propiedades computadas y las relaciones en `snake_case`, o el valor de los Value Objects). Ver `ResolvesItemData`.
 * - Tipo devuelto: si la operación conserva los items, se devuelve `static` (manteniendo `with`, `isFull`...);
 *   si genera valores nuevos, una `Collection` genérica; y si los agrupa, una `Collection` de `static`.
 *   Ver `DerivesCollections`.
 *
 * Los métodos que no aparecen aquí se heredan sin cambios de la colección de Laravel, ya que funcionan
 * correctamente a través de los métodos sobrescritos (`filter`, `map`, `valueRetriever`, `operatorForWhere`...).
 *
 * @template TItem Tipo de los items de la colección (entidad, DTO, Value Object... o `mixed` en `Collection`).
 *
 * @extends IlluminateCollection<array-key, TItem>
 */
abstract class AbstractCollectionBase extends IlluminateCollection implements Arrayable, BuildArrayable, Constructable, Hydratable
{
    use BuildsFromData,
        DerivesCollections,
        HasConversions,
        HasItemType,
        HasTryFrom,
        ParsesRelationDefinitions,
        ResolvesItemData;

    /**
     * Igual que el constructor de Laravel (`new PostCollection([$post1, $post2])`, `null` => colección vacía,
     * colecciones e iterables => sus items...), pero un único item se trata como un item
     * (`new PostCollection($post)`) y se valida el tipo de los items.
     *
     * @param TItem|iterable<array-key, TItem>|null $items
     */
    public function __construct($items = [])
    {
        $itemType = static::resolveItemType();
        $items    = ($itemType !== null && $items instanceof $itemType) ? [$items] : $this->getArrayableItems($items);

        $this->items = $this->assertItemsType($items);
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos de la colección de Laravel
    |--------------------------------------------------------------------------
    |
    | Solo se sobrescriben los que necesitan adaptarse a la colección tipada. Ordenados alfabéticamente.
    |
    */

    /**
     * @param TItem $item
     */
    public function add($item): static
    {
        $this->assertItemType($item);

        return parent::add($item);
    }

    /**
     * @return Collection<int, static>
     */
    public function chunk($size, $preserveKeys = true): Collection
    {
        return $this->toTypedGroups($this->callOnBase('chunk', func_get_args()));
    }

    /**
     * @param callable(TItem, int|string, IlluminateCollection): bool $callback
     * @return Collection<int, static>
     */
    public function chunkWhile(callable $callback): Collection
    {
        $chunks = [];
        foreach ($this->lazy()->chunkWhile($callback) as $chunk) {
            $chunks[] = $this->fromItems($chunk->all());
        }

        return $this->newCollection($chunks);
    }

    public function collapse(): Collection
    {
        return $this->callOnBase('collapse');
    }

    public function collapseWithKeys(): Collection
    {
        return $this->callOnBase('collapseWithKeys');
    }

    /**
     * Combina las representaciones de los items (como claves) con los valores indicados.
     */
    public function combine($values): Collection
    {
        return $this->callOnBase('combine', [$values], representations: true);
    }

    public function concat($source): static|Collection
    {
        return $this->deriveFromBase('concat', [$source]);
    }

    /**
     * Con un solo valor (que no sea un callable ni un objeto), se busca entre las representaciones de los items.
     * Los objetos se comparan con los items originales.
     */
    public function contains($key, $operator = null, $value = null): bool
    {
        if (func_num_args() === 1 && ! $this->useAsCallable($key) && ! is_object($key)) {
            return in_array($key, $this->representations());
        }

        return parent::contains(...func_get_args());
    }

    public function containsStrict($key, $value = null): bool
    {
        if (func_num_args() === 2) {
            return $this->contains(fn($item) => $this->dataGet($item, $key) === $value);
        }

        if (! $this->useAsCallable($key) && ! is_object($key)) {
            return in_array($key, $this->representations(), true);
        }

        return parent::containsStrict($key);
    }

    public function countBy($countBy = null): Collection
    {
        return $this->callOnBase('countBy', [$this->valueRetriever($countBy)]);
    }

    public function crossJoin(...$lists): Collection
    {
        return $this->callOnBase('crossJoin', $lists);
    }

    /**
     * Items cuya representación no está en `$items`.
     */
    public function diff($items): static
    {
        $other = array_flip($this->comparableKeysOf($items));

        return $this->filter(fn($item) => ! isset($other[$this->comparableKeyOf($item)]));
    }

    /**
     * Items cuya clave y representación no están en `$items`.
     */
    public function diffAssoc($items): static
    {
        $other = $this->comparableKeysOf($items);

        return $this->filter(fn($item, $key) => ! (array_key_exists($key, $other) && $other[$key] === $this->comparableKeyOf($item)));
    }

    public function diffAssocUsing($items, callable $callback): static
    {
        return $this->fromItems(parent::diffAssocUsing($items, $callback)->all());
    }

    public function diffKeys($items): static
    {
        return $this->fromItems(parent::diffKeys($items)->all());
    }

    public function diffKeysUsing($items, callable $callback): static
    {
        return $this->fromItems(parent::diffKeysUsing($items, $callback)->all());
    }

    /**
     * @param callable(TItem, TItem): int $callback
     */
    public function diffUsing($items, callable $callback): static
    {
        return $this->fromItems(parent::diffUsing($items, $callback)->all());
    }

    public function dot($depth = INF): Collection
    {
        return $this->callOnBase('dot', [$depth], representations: true);
    }

    /**
     * Devuelve los valores duplicados (la representación de los items o el valor del campo/callback).
     */
    public function duplicates($callback = null, $strict = false): Collection
    {
        return $this->callOnBase('duplicates', func_get_args());
    }

    /**
     * Igual que Laravel, pero los grupos tipados (`chunk()`, `split()`...) no reciben la clave como item.
     */
    public function eachSpread(callable $callback): static
    {
        return $this->each(fn($chunk, $key) => $callback(...$this->spreadArguments($chunk, $key)));
    }

    public function except($keys): static
    {
        return $this->fromItems(parent::except(...func_get_args())->all());
    }

    /**
     * @param (callable(TItem, int|string): bool)|null $callback
     */
    public function filter(?callable $callback = null): static
    {
        return $this->fromItems(parent::filter($callback)->all());
    }

    public function flatten($depth = INF): Collection
    {
        return $this->callOnBase('flatten', [$depth], representations: true);
    }

    public function flip(): Collection
    {
        return $this->callOnBase('flip', representations: true);
    }

    /**
     * @return Collection<array-key, static|Collection>
     */
    public function groupBy($groupBy, $preserveKeys = false): Collection
    {
        $nextGroups = [];
        if (! $this->useAsCallable($groupBy) && is_array($groupBy)) {
            $nextGroups = $groupBy;
            $groupBy    = array_shift($nextGroups);
        }

        $groups = $this->toTypedGroups($this->callOnBase('groupBy', [$groupBy, $preserveKeys]));

        if ($nextGroups === []) {
            return $groups;
        }

        return $groups->fromItems(array_map(
            fn(AbstractCollectionBase $group) => $group->groupBy($nextGroups, $preserveKeys),
            $groups->all(),
        ));
    }

    /**
     * Con un campo (o el separador), se trabaja sobre la representación de los items. Con un callable, recibe
     * los items originales.
     */
    public function implode($value, $glue = null): string
    {
        if ($this->useAsCallable($value)) {
            return parent::implode($value, $glue);
        }

        return $this->callOnBase('implode', func_get_args(), representations: true);
    }

    /**
     * Items cuya representación está en `$items`.
     */
    public function intersect($items): static
    {
        $other = array_flip($this->comparableKeysOf($items));

        return $this->filter(fn($item) => isset($other[$this->comparableKeyOf($item)]));
    }

    /**
     * Items cuya clave y representación están en `$items`.
     */
    public function intersectAssoc($items): static
    {
        $other = $this->comparableKeysOf($items);

        return $this->filter(fn($item, $key) => array_key_exists($key, $other) && $other[$key] === $this->comparableKeyOf($item));
    }

    public function intersectAssocUsing($items, callable $callback): static
    {
        return $this->fromItems(parent::intersectAssocUsing($items, $callback)->all());
    }

    public function intersectByKeys($items): static
    {
        return $this->fromItems(parent::intersectByKeys($items)->all());
    }

    /**
     * @param callable(TItem, TItem): int $callback
     */
    public function intersectUsing($items, callable $callback): static
    {
        return $this->fromItems(parent::intersectUsing($items, $callback)->all());
    }

    public function join($glue, $finalGlue = ''): string
    {
        return $this->callOnBase('join', func_get_args(), representations: true);
    }

    public function keyBy($keyBy): static
    {
        return $this->fromItems(parent::keyBy($keyBy)->all());
    }

    public function keys(): Collection
    {
        return $this->callOnBase('keys');
    }

    /**
     * Si todos los valores devueltos son del tipo de la colección se devuelve `static`, y si no, una `Collection`.
     *
     * @param callable(TItem, int|string): mixed $callback
     */
    public function map(callable $callback): static|Collection
    {
        return $this->deriveFromBase('map', [$callback]);
    }

    public function mapToDictionary(callable $callback): Collection
    {
        return $this->callOnBase('mapToDictionary', [$callback]);
    }

    /**
     * Igual que Laravel, pero los grupos tipados (`chunk()`, `split()`...) no reciben la clave como item.
     */
    public function mapSpread(callable $callback): static|Collection
    {
        return $this->map(fn($chunk, $key) => $callback(...$this->spreadArguments($chunk, $key)));
    }

    /**
     * Cada grupo es `static` si todos sus valores son del tipo de la colección, y una `Collection` si no.
     *
     * @return Collection<array-key, static|Collection>
     */
    public function mapToGroups(callable $callback): Collection
    {
        $groups = $this->mapToDictionary($callback);

        return $groups->fromItems(array_map(fn(array $group) => $this->deriveOrBase($group), $groups->all()));
    }

    public function mapWithKeys(callable $callback): static|Collection
    {
        return $this->deriveFromBase('mapWithKeys', [$callback]);
    }

    public function median($key = null)
    {
        return $this->callOnBase('median', func_get_args(), representations: true);
    }

    public function merge($items): static|Collection
    {
        return $this->deriveFromBase('merge', [$items]);
    }

    public function mergeRecursive($items): static|Collection
    {
        return $this->deriveFromBase('mergeRecursive', [$items]);
    }

    public function mode($key = null)
    {
        return $this->callOnBase('mode', func_get_args(), representations: true);
    }

    public function multiply(int $multiplier): static
    {
        return $this->fromItems(parent::multiply($multiplier)->all());
    }

    public function nth($step, $offset = 0): static
    {
        return $this->fromItems(parent::nth($step, $offset)->all());
    }

    /**
     * @param TItem $value
     */
    public function offsetSet($key, $value): void
    {
        $this->assertItemType($value);

        parent::offsetSet($key, $value);
    }

    public function only($keys): static
    {
        return $this->fromItems(parent::only(...func_get_args())->all());
    }

    public function pad($size, $value): static|Collection
    {
        return $this->deriveFromBase('pad', [$size, $value]);
    }

    /**
     * @return Collection<int, static>
     */
    public function partition($key, $operator = null, $value = null): Collection
    {
        return $this->toTypedGroups($this->callOnBase('partition', func_get_args()));
    }

    /**
     * Lee el campo (y la clave) de la representación de cada item. Si el campo es una relación cargada, la
     * `Collection` resultante conserva sus relaciones anidadas (`with`), para poder convertirla después con
     * `toCollection()`.
     *
     * @param Closure|string|int|array|null $value
     * @param Closure|string|null $key
     */
    public function pluck($value, $key = null): Collection
    {
        $relation = $value;
        $value    = $this->fieldResolver($value);
        $key      = is_null($key) ? null : $this->fieldResolver($key);

        $results = [];
        foreach ($this->items as $item) {
            if (is_null($key)) {
                $results[] = $value($item);
                continue;
            }

            $itemKey = $key($item);
            if (is_object($itemKey) && method_exists($itemKey, '__toString')) {
                $itemKey = (string)$itemKey;
            }

            $results[$itemKey] = $value($item);
        }

        $collection = new Collection($results);

        if (is_string($relation) && ($relationOptions = $this->pluckedRelationOptions($relation)) !== null) {
            $collection->with(...$relationOptions);
        }

        return $collection;
    }

    /**
     * @return TItem|static|null
     */
    public function pop($count = 1)
    {
        return $this->derivePoppedItems(parent::pop($count), $count);
    }

    /**
     * @param TItem $value
     */
    public function prepend($value, $key = null): static
    {
        $this->assertItemType($value);

        return parent::prepend(...func_get_args());
    }

    /**
     * @param TItem ...$values
     */
    public function push(...$values): static
    {
        $this->assertItemsType($values);

        return parent::push(...$values);
    }

    /**
     * @return TItem|static
     */
    public function random($number = null, $preserveKeys = false)
    {
        $result = parent::random($number, $preserveKeys);

        return is_null($number) ? $result : $this->fromItems($result->all());
    }

    /**
     * Si `$callback` no es un callable, se eliminan los items cuya representación sea igual (`==`) al valor
     * (o los items iguales al objeto indicado).
     */
    public function reject($callback = true): static
    {
        if ($this->useAsCallable($callback) || is_object($callback)) {
            return parent::reject($callback);
        }

        return $this->filter(fn($item) => $this->representationOf($item) != $callback);
    }

    public function replace($items): static|Collection
    {
        return $this->deriveFromBase('replace', [$items]);
    }

    public function replaceRecursive($items): static|Collection
    {
        return $this->deriveFromBase('replaceRecursive', [$items]);
    }

    public function reverse(): static
    {
        return $this->fromItems(parent::reverse()->all(), keepPagination: true);
    }

    /**
     * Los valores (que no sean callables ni objetos) se buscan entre las representaciones de los items.
     */
    public function search($value, $strict = false)
    {
        if ($this->useAsCallable($value) || is_object($value)) {
            return parent::search($value, $strict);
        }

        return array_search($value, $this->representations(), $strict);
    }

    public function select($keys): Collection
    {
        return $this->callOnBase('select', func_get_args(), representations: true);
    }

    /**
     * @return TItem|static|null
     */
    public function shift($count = 1)
    {
        return $this->derivePoppedItems(parent::shift($count), $count);
    }

    public function shuffle(): static
    {
        return $this->fromItems(parent::shuffle()->all(), keepPagination: true);
    }

    public function skipUntil($value): static
    {
        return $this->fromItems(parent::skipUntil($this->matcher($value))->all());
    }

    public function skipWhile($value): static
    {
        return $this->fromItems(parent::skipWhile($this->matcher($value))->all());
    }

    public function slice($offset, $length = null): static
    {
        return $this->fromItems(parent::slice($offset, $length)->all());
    }

    /**
     * @return Collection<int, static>
     */
    public function sliding($size = 2, $step = 1): Collection
    {
        return $this->toTypedGroups($this->callOnBase('sliding', [$size, $step]));
    }

    /**
     * Con un comparador, recibe los items originales. Sin él (o con flags de ordenación), se ordena por la
     * representación de los items.
     */
    public function sort($callback = null): static
    {
        if ($callback && is_callable($callback)) {
            return $this->fromItems(parent::sort($callback)->all(), keepPagination: true);
        }

        return $this->fromResultKeys($this->callOnBase('sort', func_get_args(), representations: true)->all(), keepPagination: true);
    }

    public function sortBy($callback, $options = SORT_REGULAR, $descending = false): static
    {
        return $this->fromItems(parent::sortBy($callback, $options, $descending)->all(), keepPagination: true);
    }

    public function sortDesc($options = SORT_REGULAR): static
    {
        return $this->fromResultKeys($this->callOnBase('sortDesc', [$options], representations: true)->all(), keepPagination: true);
    }

    public function sortKeys($options = SORT_REGULAR, $descending = false): static
    {
        return $this->fromItems(parent::sortKeys($options, $descending)->all(), keepPagination: true);
    }

    public function sortKeysUsing(callable $callback): static
    {
        return $this->fromItems(parent::sortKeysUsing($callback)->all(), keepPagination: true);
    }

    /**
     * Valida el tipo de los items de `$replacement`.
     */
    public function splice($offset, $length = null, $replacement = []): static
    {
        if (func_num_args() > 2) {
            $this->assertItemsType($this->getArrayableItems($replacement));
        }

        return $this->fromItems(parent::splice(...func_get_args())->all());
    }

    /**
     * @return Collection<int, static>
     */
    public function split($numberOfGroups): Collection
    {
        return $this->toTypedGroups($this->callOnBase('split', [$numberOfGroups]));
    }

    /**
     * Sin callback, suma la representación de los items (por ejemplo, el valor de los Value Objects).
     */
    public function sum($callback = null)
    {
        return parent::sum($this->valueRetriever($callback));
    }

    public function takeUntil($value): static
    {
        return $this->fromItems(parent::takeUntil($this->matcher($value))->all());
    }

    public function takeWhile($value): static
    {
        return $this->fromItems(parent::takeWhile($this->matcher($value))->all());
    }

    /**
     * Los valores devueltos por el callback deben ser del tipo de la colección.
     *
     * @param callable(TItem, int|string): TItem $callback
     */
    public function transform(callable $callback): static
    {
        $this->items = $this->assertItemsType(Arr::map($this->items, $callback));

        return $this;
    }

    /**
     * Datos de los items: el `toArray()` de los items `Arrayable` y el valor de los Value Objects.
     */
    public function toArray(): array
    {
        return $this->itemsToArray(false);
    }

    public function undot(): Collection
    {
        return $this->callOnBase('undot');
    }

    public function union($items): static|Collection
    {
        return $this->deriveFromBase('union', [$items]);
    }

    /**
     * Sin `$key`, compara la representación de los items.
     */
    public function unique($key = null, $strict = false): static
    {
        return parent::unique($key ?? $this->valueRetriever(null), $strict);
    }

    /**
     * @param TItem ...$values
     */
    public function unshift(...$values): static
    {
        $this->assertItemsType($values);

        return parent::unshift(...$values);
    }

    /**
     * Valor del campo indicado en el primer item que lo tenga.
     */
    public function value($key, $default = null)
    {
        $missing = new stdClass();

        foreach ($this->items as $item) {
            if (($value = $this->dataGet($item, $key, $missing)) !== $missing) {
                return $value;
            }
        }

        return value($default);
    }

    public function values(): static
    {
        return $this->fromItems(parent::values()->all(), keepPagination: true);
    }

    public function whereIn($key, $values, $strict = false): static
    {
        $values = $this->comparableValues($values);

        return $this->filter(fn($item) => in_array($this->dataGet($item, $key), $values, $strict));
    }

    public function whereNotBetween($key, $values): static
    {
        return $this->filter(
            fn($item) => $this->dataGet($item, $key) < reset($values) || $this->dataGet($item, $key) > end($values)
        );
    }

    public function whereNotIn($key, $values, $strict = false): static
    {
        $values = $this->comparableValues($values);

        return $this->filter(fn($item) => ! in_array($this->dataGet($item, $key), $values, $strict));
    }

    public function zip($items): Collection
    {
        return $this->callOnBase('zip', func_get_args());
    }

    /**
     * Crea la colección a partir de un JSON, construyendo los items con `from()`.
     */
    public static function fromJson($json, $depth = 512, $flags = 0): static
    {
        return static::from(json_decode($json, true, $depth, $flags));
    }

    /**
     * Los valores devueltos por el callback deben ser del tipo de la colección.
     */
    public static function times($number, ?callable $callback = null): static
    {
        if ($number < 1) {
            return new static();
        }

        $numbers = range(1, $number);

        return new static(is_null($callback) ? $numbers : array_map($callback, $numbers));
    }

    /**
     * Mismo algoritmo que Laravel, pero los campos se leen de la representación de los items y los comparadores
     * reciben los items originales.
     */
    protected function sortByMany(array $comparisons = [], int $options = SORT_REGULAR): static
    {
        $rows = array_map(fn($item) => ['item' => $item], $this->items);

        foreach ($comparisons as $index => $comparison) {
            $comparison = Arr::wrap($comparison);
            $prop       = $comparison[0];

            if (! is_string($prop) && is_callable($prop)) {
                $comparison[0] = fn($a, $b) => $prop($a['item'], $b['item']);
            } else {
                $field         = "field{$index}";
                $comparison[0] = $field;

                foreach ($this->items as $key => $item) {
                    $rows[$key][$field] = $this->dataGet($item, $prop);
                }
            }

            $comparisons[$index] = $comparison;
        }

        $sorted = $this->newCollection($rows)->callParent('sortByMany', [$comparisons, $options]);

        return $this->fromResultKeys($sorted->all(), keepPagination: true);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * Argumentos de `eachSpread()`/`mapSpread()`: los valores del grupo seguidos de su clave.
     */
    private function spreadArguments(mixed $chunk, mixed $key): array
    {
        $arguments   = $chunk instanceof IlluminateCollection ? $chunk->all() : $chunk;
        $arguments[] = $key;

        return $arguments;
    }

    /**
     * Resultado de `pop()`/`shift()`: el item si `$count` es 1, y si no, una colección con los items extraídos.
     */
    private function derivePoppedItems(mixed $result, mixed $count): mixed
    {
        return ($count !== 1 && $result instanceof IlluminateCollection) ? $this->fromItems($result->all()) : $result;
    }

    /**
     * Relaciones (`[$with, $isFull]`) que se deben aplicar a la colección resultante de `pluck($path)`: las
     * sub-relaciones que quedan por debajo de la relación indicada y su flag (`isFull`). `null` si `$path` no es
     * una relación cargada con `with`.
     *
     * `$path` puede navegar relaciones anidadas con puntos (`posts.comments`, o `posts.*.comments` en relaciones
     * "a muchos") y admite `camelCase` o `snake_case`. `$with` puede estar agrupado
     * (`['posts:f' => ['comments:ctx' => ['user']]]`) o con puntos (`'posts:f.comments:ctx.user'`).
     */
    private function pluckedRelationOptions(string $path): ?array
    {
        $with     = $this->relationOptions()[0] ?? null;
        $segments = array_values(array_filter(explode('.', $path), fn($segment) => $segment !== '*'));

        if (is_null($with) || $segments === []) {
            return null;
        }

        $isFull = null;
        foreach ($segments as $segment) {
            $relation = $this->findLoadedRelation($with, $segment);

            if (is_null($relation)) {
                return null;
            }

            [$with, $isFull] = $relation;
        }

        return [$with, $isFull];
    }

    /**
     * Busca `$name` en el primer nivel de `$with` y devuelve `[$subRelations, $isFull]`. Las sub-relaciones se
     * calculan igual que en `AbstractEntity::with()`.
     */
    private function findLoadedRelation(string|array|null $with, string $name): ?array
    {
        $found = null;

        foreach (Arr::wrap($with) as $key => $value) {
            if (is_int($key) && ! is_string($value)) {
                continue;
            }

            $nested = explode('.', is_string($key) ? $key : $value);
            [$relation, $isFull] = $this->getInfoFromRelationWithFlag(array_shift($nested));

            if (Str::camel($relation) !== Str::camel($name)) {
                continue;
            }

            $rest     = implode('.', $nested);
            $children = is_string($key) ? $value : null;
            $subRels  = match (true) {
                $rest === ''       => $children,
                is_null($children) => $rest,
                default            => [$rest => $children],
            };

            $found = [empty($subRels) ? null : $subRels, $isFull];
        }

        return $found;
    }
}
