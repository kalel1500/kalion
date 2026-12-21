<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Unit\Core\Domain\Objects\Collections;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Abstracts\AbstractCollectionBase;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Collection;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Parameters\CheckableProcessVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Collections\CollectionStrings;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\StringVo;
use Thehouseofel\Kalion\Tests\Fixtures\DataObjects\Collections\MixedPropsDtoCollection;
use Thehouseofel\Kalion\Tests\Fixtures\DataObjects\MixedPropsDto;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\Collections\TagTypeCollection;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\TagTypeEntity;
use Thehouseofel\Kalion\Tests\Support\ReadsPrivateProperties;

/**
 * Las operaciones que filtran, reordenan o agrupan devuelven las mismas instancias (no copias) y conservan las claves.
 */
class TypedCollectionItemIdentityTest extends TestCase
{
    use ReadsPrivateProperties;

    private function tagTypes(): TagTypeCollection
    {
        return TagTypeCollection::from([
            ['id' => 1, 'name' => 'Tecnología', 'code' => 'tech', 'tags' => []],
            ['id' => 2, 'name' => 'Deportes', 'code' => 'sport', 'tags' => []],
            ['id' => 3, 'name' => 'Música', 'code' => 'music', 'tags' => []],
        ]);
    }

    private function dtos(): MixedPropsDtoCollection
    {
        return new MixedPropsDtoCollection([
            new MixedPropsDto('aaa', 'x', 1, CheckableProcessVo::queue, StringVo::from('foo')),
            new MixedPropsDto('bbb', 'y', 2, null, StringVo::from('bar')),
            new MixedPropsDto('ccc', 'z', 3, null, StringVo::from('foo')),
        ]);
    }

    public static function collectionsProvider(): array
    {
        return [
            'entity' => [fn(self $t) => $t->tagTypes()],
            'dto'    => [fn(self $t) => $t->dtos()],
            'vo'     => [fn() => CollectionStrings::from(['a', 'b', 'c'])],
            'any'    => [fn() => new Collection([(object)['a' => 1], (object)['a' => 2], (object)['a' => 3]])],
        ];
    }

    #[DataProvider('collectionsProvider')]
    public function test_item_identity_is_preserved(callable $factory): void
    {
        /** @var AbstractCollectionBase $collection */
        $collection = $factory($this);

        $this->assertSame($collection->first(), $collection->filter(fn() => true)->first());
        $this->assertSame($collection->first(), $collection->reject(fn() => false)->first());
        $this->assertSame($collection->last(), $collection->reverse()->first());
        $this->assertSame($collection->last(), $collection->skip(2)->first());
        $this->assertSame($collection->all()[1], $collection->slice(1, 1)->first());

        [$passed, $failed] = $collection->partition(fn($item, $key) => $key === 0);
        $this->assertSame($collection->first(), $passed->first());
        $this->assertSame($collection->last(), $failed->last());

        $this->assertInstanceOf($collection::class, $passed);
        $this->assertInstanceOf($collection::class, $failed);
    }

    public function test_filter_does_not_mutate_the_original_collection(): void
    {
        $collection = $this->tagTypes();

        $collection->filter(fn() => false);

        $this->assertCount(3, $collection);
    }

    public function test_skip_preserves_keys_and_values_reindexes(): void
    {
        $result = $this->tagTypes()->skip(1);

        $this->assertInstanceOf(TagTypeCollection::class, $result);
        $this->assertCount(2, $result);
        $this->assertSame([1, 2], $result->keys()->all());
        $this->assertSame([0, 1], $result->values()->keys()->all());
    }

    public function test_slice_preserves_keys(): void
    {
        $collection = new Collection(['a' => 1, 'b' => 2, 'c' => 3, 'd' => 4]);

        $this->assertSame(['b' => 2, 'c' => 3], $collection->slice(1, 2)->all());
        $this->assertSame(['c' => 3, 'd' => 4], $collection->slice(2)->all());
    }

    public function test_reverse_preserves_keys(): void
    {
        $collection = new Collection([1, 2, 3]);

        $this->assertSame([2 => 3, 1 => 2, 0 => 1], $collection->reverse()->all());
    }

    public function test_partition_splits_collection_preserving_keys(): void
    {
        [$passed, $failed] = $this->dtos()->partition(fn(MixedPropsDto $dto) => $dto->number % 2 === 1);

        $this->assertInstanceOf(MixedPropsDtoCollection::class, $passed);
        $this->assertInstanceOf(MixedPropsDtoCollection::class, $failed);
        $this->assertSame([0, 2], $passed->keys()->all());
        $this->assertSame([1], $failed->keys()->all());
    }

    public function test_where_preserves_identity(): void
    {
        $tagTypes = $this->tagTypes();
        $result   = $tagTypes->where('code', 'sport');
        $this->assertSame($tagTypes[1], $result[1]);

        $dtos   = $this->dtos();
        $result = $dtos->where('modelString', 'foo');
        $this->assertSame($dtos[0], $result[0]);
        $this->assertSame($dtos[2], $result[2]);

        $this->assertSame($dtos[1], $dtos->firstWhere('number', 2));
        $this->assertSame([0, 1, 2], $dtos->whereNotNull('modelString')->keys()->all());
        $this->assertSame([0], $dtos->whereNotNull('enum')->keys()->all());
    }

    public function test_where_in_and_where_not_in_preserve_identity(): void
    {
        $tagTypes = $this->tagTypes();

        $in = $tagTypes->whereIn('code', ['tech', 'music']);
        $this->assertInstanceOf(TagTypeCollection::class, $in);
        $this->assertSame([0, 2], $in->keys()->all());
        $this->assertSame($tagTypes[0], $in[0]);
        $this->assertSame($tagTypes[2], $in[2]);

        $notIn = $tagTypes->whereNotIn('code', ['tech', 'music']);
        $this->assertSame([1], $notIn->keys()->all());
        $this->assertSame($tagTypes[1], $notIn[1]);
    }

    public function test_sort_by_field_keeps_order_and_identity(): void
    {
        $tagTypes = $this->tagTypes();

        // Ordena por el valor escalar del Value Object `name`: Deportes, Música, Tecnología
        $asc = $tagTypes->sortBy('name');
        $this->assertInstanceOf(TagTypeCollection::class, $asc);
        $this->assertSame([1, 2, 0], $asc->keys()->all());
        $this->assertSame([$tagTypes[1], $tagTypes[2], $tagTypes[0]], $asc->values()->all());

        $desc = $tagTypes->sortByDesc('name');
        $this->assertSame([0, 2, 1], $desc->keys()->all());
        $this->assertSame($tagTypes[0], $desc->first());
    }

    public function test_sort_preserves_identity(): void
    {
        $dtos = $this->dtos();

        $byCallback = $dtos->sort(fn(MixedPropsDto $a, MixedPropsDto $b) => $b->number <=> $a->number);
        $this->assertSame([$dtos[2], $dtos[1], $dtos[0]], $byCallback->values()->all());

        $plain = new Collection([3, 1, 2]);
        $this->assertSame([1 => 1, 2 => 2, 0 => 3], $plain->sort()->all());
    }

    public function test_sort_desc_keeps_order_and_identity(): void
    {
        $plain = new Collection([3, 1, 2]);
        $this->assertSame([0 => 3, 2 => 2, 1 => 1], $plain->sortDesc()->all());

        $vos    = CollectionStrings::from(['b', 'c', 'a']);
        $result = $vos->sortDesc();
        $this->assertInstanceOf(CollectionStrings::class, $result);
        $this->assertSame([1, 0, 2], $result->keys()->all());
        $this->assertSame([$vos[1], $vos[0], $vos[2]], $result->values()->all());
    }

    public function test_where_with_callable_preserves_identity(): void
    {
        $tagTypes = $this->tagTypes()->with('tags', true);

        $result = $tagTypes->where(fn(TagTypeEntity $tagType) => $tagType->code->value === 'music');

        $this->assertSame($tagTypes[2], $result[2]);
        $this->assertSame('tags', $this->readProperty($result, 'with'));
        $this->assertTrue($this->readProperty($result, 'isFull'));

        $this->assertSame(
            $tagTypes[1],
            $tagTypes->firstWhere(fn(TagTypeEntity $tagType) => $tagType->code->value === 'sport')
        );
    }

    public function test_values_reindexes_and_preserves_identity(): void
    {
        $tagTypes = $this->tagTypes()->with('tags', true);
        $filtered = $tagTypes->filter(fn(TagTypeEntity $tagType) => $tagType->code->value !== 'tech');

        $values = $filtered->values();

        $this->assertInstanceOf(TagTypeCollection::class, $values);
        $this->assertSame([0, 1], $values->keys()->all());
        $this->assertSame($tagTypes[1], $values[0]);
        $this->assertSame($tagTypes[2], $values[1]);
        $this->assertSame('tags', $this->readProperty($values, 'with'));
        $this->assertTrue($this->readProperty($values, 'isFull'));
    }

    public function test_take_preserves_identity(): void
    {
        $tagTypes = $this->tagTypes();

        $this->assertSame([$tagTypes[0], $tagTypes[1]], $tagTypes->take(2)->all());
        $this->assertSame([2 => $tagTypes[2]], $tagTypes->take(-1)->all());
    }

    public function test_unique_preserves_identity(): void
    {
        $dtos = $this->dtos();

        $byField = $dtos->unique('modelString');
        $this->assertSame([0, 1], $byField->keys()->all());
        $this->assertSame($dtos[0], $byField[0]);

        $byCallable = $dtos->unique(fn(MixedPropsDto $dto) => $dto->modelString->value);
        $this->assertSame([0, 1], $byCallable->keys()->all());
        $this->assertSame($dtos[1], $byCallable[1]);
    }

    public function test_diff_keys_preserves_keys_and_identity(): void
    {
        $dtos = $this->dtos();

        $result = $dtos->diffKeys([1 => true]);

        $this->assertInstanceOf(MixedPropsDtoCollection::class, $result);
        $this->assertSame([0, 2], $result->keys()->all());
        $this->assertSame($dtos[0], $result[0]);
        $this->assertSame($dtos[2], $result[2]);
    }

    public function test_diff_by_field_with_where_not_in_preserves_keys_and_identity(): void
    {
        $dtos  = $this->dtos();
        $other = new MixedPropsDtoCollection(new MixedPropsDto('bbb', 'otro', 99, null, null));

        $result = $dtos->whereNotIn('string1', $other->pluck('string1'));

        $this->assertInstanceOf(MixedPropsDtoCollection::class, $result);
        $this->assertSame([0 => $dtos[0], 2 => $dtos[2]], $result->all());
    }

    public function test_diff_without_field_preserves_keys_and_identity(): void
    {
        $dtos  = $this->dtos();
        $other = new MixedPropsDtoCollection(new MixedPropsDto('bbb', 'y', 2, null, StringVo::from('bar')));

        $result = $dtos->diff($other);

        $this->assertInstanceOf(MixedPropsDtoCollection::class, $result);
        $this->assertSame([0 => $dtos[0], 2 => $dtos[2]], $result->all());
    }

    public function test_diff_keys_uses_keys_without_serializing(): void
    {
        $tagTypes = $this->tagTypes();

        $result = $tagTypes->diffKeys(new Collection([1 => 'x']));
        $this->assertInstanceOf(TagTypeCollection::class, $result);
        $this->assertSame([0, 2], $result->keys()->all());
        $this->assertSame($tagTypes[0], $result[0]);

        // Colección tipada (sus items no se serializan, solo se usan sus claves)
        $this->assertSame([1, 2], $tagTypes->diffKeys($tagTypes->take(1))->keys()->all());

        // Collection de Laravel y array
        $this->assertSame([0], $tagTypes->diffKeys(collect([1 => 'a', 2 => 'b']))->keys()->all());
        $this->assertSame([1], $tagTypes->diffKeys([0 => null, 2 => null])->keys()->all());
    }

    public function test_group_by_field_preserves_identity(): void
    {
        $dtos = $this->dtos();

        $groups = $dtos->groupBy('modelString');

        $this->assertSame(['foo', 'bar'], $groups->keys()->all());
        $this->assertInstanceOf(MixedPropsDtoCollection::class, $groups['foo']);
        $this->assertSame([0 => $dtos[0], 1 => $dtos[2]], $groups['foo']->all());
        $this->assertSame([0 => $dtos[1]], $groups['bar']->all());

        $preserved = $dtos->groupBy('modelString', true);
        $this->assertSame([0 => $dtos[0], 2 => $dtos[2]], $preserved['foo']->all());
        $this->assertSame([1 => $dtos[1]], $preserved['bar']->all());
    }

    public function test_nested_group_by_field_preserves_identity(): void
    {
        $dtos = $this->dtos();

        $groups = $dtos->groupBy(['modelString', 'string1']);

        $this->assertSame([$dtos[2]], $groups['foo']['ccc']->all());
        $this->assertSame([$dtos[1]], $groups['bar']['bbb']->all());
    }

    public function test_collapse_and_flat_map_keep_original_instances(): void
    {
        $tagTypes = $this->tagTypes();

        $collapsed = $tagTypes->groupBy('code')->collapse();
        $this->assertSame(Collection::class, $collapsed::class);
        $this->assertSame($tagTypes->all(), $collapsed->all());

        $flat = $tagTypes->flatMap(fn(TagTypeEntity $t) => [$t, $t]);
        $this->assertCount(6, $flat);
        $this->assertSame($tagTypes[0], $flat[0]);
        $this->assertSame($tagTypes[2], $flat[5]);
    }

    public function test_merge_keeps_original_instances_on_both_sides(): void
    {
        $tagTypes = $this->tagTypes();

        $result = $tagTypes->merge($tagTypes->take(1));

        $this->assertSame(TagTypeCollection::class, $result::class);
        $this->assertCount(4, $result);
        $this->assertSame($tagTypes[0], $result[0]);
        $this->assertSame($tagTypes[0], $result[3]);
    }
}
