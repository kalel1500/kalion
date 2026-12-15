<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Unit;

use Illuminate\Support\Collection as IlluminateCollection;
use Illuminate\Support\ItemNotFoundException;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Collection;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Collections\CollectionInts;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Collections\CollectionStrings;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\IntVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\StringVo;
use Thehouseofel\Kalion\Tests\Support\Contexts\Blog\Domain\Objects\Entities\Collections\TagTypeCollection;
use Thehouseofel\Kalion\Tests\Support\Contexts\Blog\Domain\Objects\Entities\TagTypeEntity;
use TypeError;

/**
 * Comprueba que las colecciones del paquete se comportan como las de Laravel, pero devolviendo colecciones tipadas.
 */
class CollectionLaravelParityTest extends TestCase
{
    private function tagTypes(): TagTypeCollection
    {
        return TagTypeCollection::from([
            ['id' => 1, 'name' => 'Tecnología', 'code' => 'tech', 'tags' => []],
            ['id' => 2, 'name' => 'Deportes', 'code' => 'sport', 'tags' => []],
            ['id' => 3, 'name' => 'Música', 'code' => 'music', 'tags' => []],
        ])->with('tags', true);
    }

    private function paginated(): TagTypeCollection
    {
        return TagTypeCollection::from([
            'current_page' => 1,
            'per_page'     => 10,
            'total'        => 3,
            'last_page'    => 1,
            'path'         => '/tag-types',
            'data'         => [
                ['id' => 1, 'name' => 'Tecnología', 'code' => 'tech'],
                ['id' => 2, 'name' => 'Deportes', 'code' => 'sport'],
                ['id' => 3, 'name' => 'Música', 'code' => 'music'],
            ],
        ]);
    }

    private function readProperty(object $object, string $property): mixed
    {
        return (new ReflectionProperty($object, $property))->getValue($object);
    }

    private function codes(iterable $tagTypes): array
    {
        $codes = [];
        foreach ($tagTypes as $key => $tagType) {
            $codes[$key] = $tagType->code->value;
        }

        return $codes;
    }

    /* -----------------------------------------------------------------
     | Integración con Laravel
     | ----------------------------------------------------------------- */

    public function test_collections_are_laravel_collections(): void
    {
        $tagTypes = $this->tagTypes();

        $this->assertInstanceOf(IlluminateCollection::class, $tagTypes);
        $this->assertSame(['tech', 'sport', 'music'], $this->codes($tagTypes));
        $this->assertSame([0, 1, 2], array_keys(iterator_to_array($tagTypes)));
    }

    public function test_higher_order_proxies_receive_items(): void
    {
        $tagTypes = $this->tagTypes();

        $this->assertSame(['tech', 'sport', 'music'], $tagTypes->map->code->map->value->all());
        $this->assertSame([1, 2, 3], $tagTypes->keyBy->id->keys()->all());
    }

    public function test_to_base_returns_laravel_collection_with_original_items(): void
    {
        $tagTypes = $this->tagTypes();
        $base     = $tagTypes->toBase();

        $this->assertSame(IlluminateCollection::class, $base::class);
        $this->assertSame($tagTypes->all(), $base->all());
    }

    public function test_json_serialize_and_to_json(): void
    {
        $strings = CollectionStrings::from(['a', 'b']);

        $this->assertSame(['a', 'b'], $strings->jsonSerialize());
        $this->assertSame('["a","b"]', $strings->toJson());
        $this->assertSame('["a","b"]', (string)$strings);
    }

    public function test_paginated_to_json_includes_pagination(): void
    {
        $json = json_decode($this->paginated()->toJson(), true);

        $this->assertSame(1, $json['current_page']);
        $this->assertSame(['tech', 'sport', 'music'], array_column($json['data'], 'code'));
    }

    /* -----------------------------------------------------------------
     | Tipo devuelto
     | ----------------------------------------------------------------- */

    public function test_map_returns_collection_when_results_are_not_items(): void
    {
        $result = $this->tagTypes()->map(fn(TagTypeEntity $t) => $t->code->value);

        $this->assertSame(Collection::class, $result::class);
        $this->assertSame(['tech', 'sport', 'music'], $result->all());
    }

    public function test_concat_and_merge_return_typed_collection_only_with_items(): void
    {
        $tagTypes = $this->tagTypes();

        $typed = $tagTypes->concat($tagTypes->take(1));
        $mixed = $tagTypes->concat(['other']);

        $this->assertSame(TagTypeCollection::class, $typed::class);
        $this->assertCount(4, $typed);
        $this->assertSame($tagTypes[0], $typed[3]);
        $this->assertSame(Collection::class, $mixed::class);
        $this->assertSame('other', $mixed->last());
        $this->assertSame(Collection::class, $tagTypes->merge(['x' => 1])::class);
    }

    public function test_derived_typed_collections_keep_relation_options(): void
    {
        $result = $this->tagTypes()->union([5 => $this->tagTypes()->first()]);

        $this->assertInstanceOf(TagTypeCollection::class, $result);
        $this->assertSame('tags', $this->readProperty($result, 'with'));
        $this->assertTrue($this->readProperty($result, 'isFull'));
    }

    public function test_keys_returns_generic_collection(): void
    {
        $keys = $this->tagTypes()->keys();

        $this->assertSame(Collection::class, $keys::class);
        $this->assertSame([0, 1, 2], $keys->all());
    }

    /* -----------------------------------------------------------------
     | Agrupaciones: Collection de colecciones tipadas
     | ----------------------------------------------------------------- */

    public function test_chunk_returns_typed_groups(): void
    {
        $chunks = $this->tagTypes()->chunk(2);

        $this->assertSame(Collection::class, $chunks::class);
        $this->assertContainsOnlyInstancesOf(TagTypeCollection::class, $chunks->all());
        $this->assertSame([0 => 'tech', 1 => 'sport'], $this->codes($chunks[0]));
        $this->assertSame([2 => 'music'], $this->codes($chunks[1]));
        $this->assertSame('tags', $this->readProperty($chunks[1], 'with'));
    }

    public function test_chunk_while_returns_typed_groups(): void
    {
        $chunks = $this->tagTypes()->chunkWhile(fn(TagTypeEntity $t) => $t->id->value !== 2);

        $this->assertContainsOnlyInstancesOf(TagTypeCollection::class, $chunks->all());
        $this->assertSame([['tech'], ['sport', 'music']], $chunks->map(fn($c) => array_values($this->codes($c)))->all());
    }

    public function test_split_split_in_and_sliding_return_typed_groups(): void
    {
        $tagTypes = $this->tagTypes();

        foreach ([$tagTypes->split(2), $tagTypes->splitIn(2), $tagTypes->sliding(2)] as $groups) {
            $this->assertCount(2, $groups);
            $this->assertContainsOnlyInstancesOf(TagTypeCollection::class, $groups->all());
        }

        $this->assertSame([1 => 'sport', 2 => 'music'], $this->codes($tagTypes->sliding(2)[1]));
    }

    public function test_partition_accepts_callback_and_where_style_arguments(): void
    {
        $tagTypes = $this->tagTypes();

        [$passed, $failed] = $tagTypes->partition(fn(TagTypeEntity $t) => $t->id->value > 1);
        $this->assertInstanceOf(TagTypeCollection::class, $passed);
        $this->assertSame([1 => 'sport', 2 => 'music'], $this->codes($passed));
        $this->assertSame([0 => 'tech'], $this->codes($failed));

        [$passed, $failed] = $tagTypes->partition('id', '>=', 2);
        $this->assertSame([1, 2], $passed->keys()->all());
        $this->assertSame([0], $failed->keys()->all());

        [$passed] = $tagTypes->partition('code', 'sport');
        $this->assertSame([1 => 'sport'], $this->codes($passed));
    }

    public function test_group_by_multiple_levels(): void
    {
        $groups = $this->tagTypes()->groupBy([fn(TagTypeEntity $t) => $t->id->value > 1 ? 'big' : 'small', 'code']);

        $this->assertSame(['small', 'big'], $groups->keys()->all());
        $this->assertSame(['sport', 'music'], $groups['big']->keys()->all());
        $this->assertInstanceOf(TagTypeCollection::class, $groups['big']['music']);
        $this->assertSame([0 => 'music'], $this->codes($groups['big']['music']));
    }

    public function test_map_to_groups(): void
    {
        $tagTypes = $this->tagTypes();

        $items  = $tagTypes->mapToGroups(fn(TagTypeEntity $t) => [$t->id->value > 1 ? 'big' : 'small' => $t]);
        $values = $tagTypes->mapToGroups(fn(TagTypeEntity $t) => [$t->id->value > 1 ? 'big' : 'small' => $t->code->value]);

        $this->assertInstanceOf(TagTypeCollection::class, $items['big']);
        $this->assertSame(['sport', 'music'], $this->codes($items['big']));
        $this->assertSame(Collection::class, $values['big']::class);
        $this->assertSame(['sport', 'music'], $values['big']->all());
    }

    public function test_spread_methods_work_with_typed_groups(): void
    {
        $ints = CollectionInts::from([1, 2, 3, 4]);

        $this->assertSame([3, 7], $ints->chunk(2)->mapSpread(fn(IntVo $a, IntVo $b) => $a->value + $b->value)->all());

        $keys = [];
        $ints->chunk(2)->eachSpread(function (IntVo $a, IntVo $b, int $key) use (&$keys) {
            $keys[] = $key;
        });
        $this->assertSame([0, 1], $keys);
    }

    public function test_null_creates_empty_collection_like_laravel(): void
    {
        $this->assertTrue(Collection::make(null)->isEmpty());
        $this->assertTrue(CollectionInts::make(null)->isEmpty());
        $this->assertTrue((new Collection(null))->isEmpty());
    }

    /* -----------------------------------------------------------------
     | Campos y valores sobre la representación de los items
     | ----------------------------------------------------------------- */

    public function test_count_by_and_duplicates_use_fields(): void
    {
        $tagTypes = $this->tagTypes()->push(...$this->tagTypes()->take(1)->all());

        $this->assertSame(['tech' => 2, 'sport' => 1, 'music' => 1], $tagTypes->countBy('code')->all());
        $this->assertSame([3 => 'tech'], $tagTypes->duplicates('code')->all());
        $this->assertSame(['a' => 2, 'b' => 1], CollectionStrings::from(['a', 'b', 'a'])->countBy()->all());
    }

    public function test_aggregates_use_value_object_values(): void
    {
        $ints = CollectionInts::from([1, 2, 3, 4]);

        $this->assertSame(10, $ints->sum());
        $this->assertSame(2.5, $ints->avg());
        $this->assertSame(1, $ints->min());
        $this->assertSame(4, $ints->max());
        $this->assertSame(2.5, $ints->median());
        $this->assertSame([1, 2, 3, 4], $ints->mode());
        $this->assertSame(6, $this->tagTypes()->sum('id'));
    }

    public function test_contains_search_and_reject_with_values_and_objects(): void
    {
        $strings = CollectionStrings::from(['a', 'b', 'c']);
        $b       = $strings[1];

        $this->assertTrue($strings->contains('b'));
        $this->assertTrue($strings->contains($b));
        $this->assertFalse($strings->contains(StringVo::from('z')));
        $this->assertTrue($strings->containsStrict('c'));
        $this->assertTrue($this->tagTypes()->containsStrict('code', 'sport'));
        $this->assertSame(1, $strings->search('b'));
        $this->assertSame(1, $strings->search($b, true));
        $this->assertSame([0 => 'a', 2 => 'c'], $strings->reject('b')->toArray());
        $this->assertSame('c', $strings->after('b')->value);
    }

    public function test_where_compares_value_objects_by_value(): void
    {
        $result = $this->tagTypes()->where('code', StringVo::from('sport'));

        $this->assertSame([1 => 'sport'], $this->codes($result));
    }

    public function test_diff_and_intersect(): void
    {
        $strings = CollectionStrings::from(['a', 'b', 'c']);

        $this->assertSame([0 => 'a', 2 => 'c'], $strings->diff(['b'])->toArray());
        $this->assertSame([1 => 'b'], $strings->intersect(CollectionStrings::from(['b', 'z']))->toArray());
        $this->assertSame([1 => 'b', 2 => 'c'], $strings->diffAssoc(['a', 'x', 'y'])->toArray());
        $this->assertSame([0 => 'a'], $strings->intersectAssoc(['a', 'x', 'c' => 'c'])->toArray());
        $this->assertSame([2 => 'c'], $strings->diffKeys([0 => 1, 1 => 1])->toArray());
        $this->assertSame([0 => 'a'], $strings->intersectByKeys([0 => 1])->toArray());
    }

    public function test_constructor_works_like_laravel(): void
    {
        $tagTypes = $this->tagTypes();

        $this->assertSame($tagTypes->all(), (new TagTypeCollection($tagTypes))->all());
        $this->assertSame([$tagTypes[0]], (new TagTypeCollection($tagTypes[0]))->all());
        $this->assertSame(['a' => 1], (new Collection(['a' => 1]))->all());
        $this->assertSame(['a'], (new Collection('a'))->all());

        $wrapped = CollectionInts::from([1, 2])->chunk(1)->mapInto(Collection::class);
        $this->assertSame([[0 => 1], [1 => 2]], $wrapped->toArray());
    }

    public function test_where_between_and_not_between(): void
    {
        $tagTypes = $this->tagTypes();

        $this->assertSame([0 => 'tech', 1 => 'sport'], $this->codes($tagTypes->whereBetween('id', [1, 2])));
        $this->assertSame([2 => 'music'], $this->codes($tagTypes->whereNotBetween('id', [1, 2])));
    }

    public function test_value_reads_fields_from_first_item_that_has_it(): void
    {
        $tagTypes = $this->tagTypes();

        $this->assertSame('tech', $tagTypes->value('code'));
        $this->assertSame('tecnologia', $tagTypes->value('slug'));
        $this->assertSame('default', $tagTypes->value('missing', 'default'));
    }

    public function test_key_by_unique_and_sole(): void
    {
        $tagTypes = $this->tagTypes();

        $keyed = $tagTypes->keyBy('code');
        $this->assertInstanceOf(TagTypeCollection::class, $keyed);
        $this->assertSame(['tech', 'sport', 'music'], $keyed->keys()->all());
        $this->assertSame($tagTypes[1], $keyed['sport']);

        $this->assertSame([0 => 'a', 1 => 'b'], CollectionStrings::from(['a', 'b', 'a'])->unique()->toArray());
        $this->assertSame($tagTypes[1], $tagTypes->sole('code', 'sport'));
        $this->assertSame($tagTypes[2], $tagTypes->firstOrFail('id', '>', 2));

        $this->expectException(ItemNotFoundException::class);
        $tagTypes->firstOrFail('code', 'missing');
    }

    public function test_conversions_use_representations(): void
    {
        $strings = CollectionStrings::from(['a', 'b']);

        $this->assertSame(['a' => 0, 'b' => 1], $strings->flip()->all());
        $this->assertSame(['a' => 1, 'b' => 2], $strings->combine([1, 2])->all());
        $this->assertSame('a, b', $strings->implode(', '));
        $this->assertSame('a y b', $strings->join(', ', ' y '));
        $this->assertSame('tech-sport-music', $this->tagTypes()->implode('code', '-'));
        $this->assertSame([[$strings[0], 1], [$strings[1], 2]], $strings->zip([1, 2])->map->all()->all());
    }

    /* -----------------------------------------------------------------
     | Orden y paginación
     | ----------------------------------------------------------------- */

    public function test_reordering_keeps_pagination_and_filtering_clears_it(): void
    {
        $paginated = $this->paginated();

        $this->assertTrue($paginated->sortKeysDesc()->isPaginate());
        $this->assertTrue($paginated->sortByDesc('code')->isPaginate());
        $this->assertTrue($paginated->shuffle()->isPaginate());
        $this->assertTrue($paginated->values()->isPaginate());
        $this->assertFalse($paginated->filter()->isPaginate());
        $this->assertFalse($paginated->take(1)->isPaginate());
    }

    public function test_sort_by_many_uses_fields_and_original_items(): void
    {
        $tagTypes = $this->tagTypes();

        $byFields   = $tagTypes->sortBy([['slug', 'desc'], ['id', 'asc']]);
        $byCallback = $tagTypes->sortBy([fn(TagTypeEntity $a, TagTypeEntity $b) => $b->id->value <=> $a->id->value]);

        $this->assertSame([0 => 'tech', 2 => 'music', 1 => 'sport'], $this->codes($byFields));
        $this->assertSame([2, 1, 0], $byCallback->keys()->all());
        $this->assertSame([1 => 'b', 0 => 'c'], CollectionStrings::from(['c', 'b'])->sort()->toArray());
        $this->assertSame([0 => 'c', 1 => 'b'], CollectionStrings::from(['b', 'c'])->sortDesc()->values()->toArray());
    }

    /* -----------------------------------------------------------------
     | Extracción y modificación
     | ----------------------------------------------------------------- */

    public function test_pop_shift_random_and_splice(): void
    {
        $tagTypes = $this->tagTypes();
        $first    = $tagTypes[0];

        $this->assertSame($first, $tagTypes->shift());
        $this->assertInstanceOf(TagTypeEntity::class, $tagTypes->random());
        $this->assertInstanceOf(TagTypeCollection::class, $tagTypes->random(1));

        $popped = $tagTypes->pop(2);
        $this->assertInstanceOf(TagTypeCollection::class, $popped);
        $this->assertCount(2, $popped);
        $this->assertTrue($tagTypes->isEmpty());

        $tagTypes = $this->tagTypes();
        $removed  = $tagTypes->splice(1, 1, [$first]);
        $this->assertInstanceOf(TagTypeCollection::class, $removed);
        $this->assertSame(['sport'], array_values($this->codes($removed)));
        $this->assertSame(['tech', 'tech', 'music'], array_values($this->codes($tagTypes)));
    }

    public function test_mutations_validate_item_type(): void
    {
        $mutations = [
            'push'      => fn(TagTypeCollection $c) => $c->push('x'),
            'prepend'   => fn(TagTypeCollection $c) => $c->prepend('x'),
            'unshift'   => fn(TagTypeCollection $c) => $c->unshift('x'),
            'add'       => fn(TagTypeCollection $c) => $c->add('x'),
            'put'       => fn(TagTypeCollection $c) => $c->put(5, 'x'),
            'getOrPut'  => fn(TagTypeCollection $c) => $c->getOrPut(5, 'x'),
            'offsetSet' => fn(TagTypeCollection $c) => $c[] = 'x',
            'splice'    => fn(TagTypeCollection $c) => $c->splice(0, 1, ['x']),
            'transform' => fn(TagTypeCollection $c) => $c->transform(fn() => 'x'),
        ];

        foreach ($mutations as $method => $mutation) {
            $tagTypes = $this->tagTypes();

            try {
                $mutation($tagTypes);
                $this->fail("{$method}() should validate the item type.");
            } catch (TypeError) {
                $this->assertCount(3, $tagTypes, "{$method}() must not modify the collection.");
            }
        }
    }

    public function test_transform_keeps_keys_with_valid_items(): void
    {
        $strings = CollectionStrings::from(['a', 'b']);

        $strings->transform(fn(StringVo $vo, int $key) => StringVo::from($vo->value . $key));

        $this->assertSame(['a0', 'b1'], $strings->toArray());
    }

    /* -----------------------------------------------------------------
     | Métodos estáticos
     | ----------------------------------------------------------------- */

    public function test_static_constructors(): void
    {
        $this->assertSame(['a', 'b'], CollectionStrings::fromJson('["a","b"]')->toArray());
        $this->assertSame([2, 4], CollectionInts::times(2, fn(int $n) => IntVo::from($n * 2))->toArray());
        $this->assertSame([1, 2], Collection::times(2)->all());
        $this->assertSame(['a'], CollectionStrings::make([StringVo::from('a')])->toArray());
        $this->assertSame(['a'], CollectionStrings::wrap(StringVo::from('a'))->toArray());
        $this->assertTrue(CollectionStrings::empty()->isEmpty());

        $this->expectException(TypeError::class);
        CollectionInts::times(2);
    }
}
