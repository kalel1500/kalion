<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Unit\Core\Domain\Objects\Collections;

use PHPUnit\Framework\TestCase;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Collection;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Parameters\CheckableProcessVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Collections\CollectionInts;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Collections\CollectionStrings;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\StringVo;
use Thehouseofel\Kalion\Tests\Fixtures\DataObjects\Collections\MixedPropsDtoCollection;
use Thehouseofel\Kalion\Tests\Fixtures\DataObjects\MixedPropsDto;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\Collections\TagTypeCollection;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\TagTypeEntity;

/**
 * Los callbacks de las colecciones tipadas reciben los items originales (entidades, DTOs, value objects) y sus claves.
 */
class TypedCollectionCallbacksTest extends TestCase
{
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

    public function test_filter_receives_entity_instances_and_keys(): void
    {
        $received = [];

        $result = $this->tagTypes()->filter(function (TagTypeEntity $tagType, int $key) use (&$received) {
            $received[$key] = $tagType;
            return $tagType->code->value !== 'sport';
        });

        $this->assertSame([0, 1, 2], array_keys($received));
        $this->assertContainsOnlyInstancesOf(TagTypeEntity::class, $received);
        $this->assertInstanceOf(TagTypeCollection::class, $result);
        $this->assertSame([0, 2], $result->keys()->all());
    }

    public function test_reject_receives_entity_instances_and_keys(): void
    {
        $received = [];

        $result = $this->tagTypes()->reject(function (TagTypeEntity $tagType, int $key) use (&$received) {
            $received[$key] = $tagType;
            return $tagType->code->value === 'sport';
        });

        $this->assertSame([0, 1, 2], array_keys($received));
        $this->assertContainsOnlyInstancesOf(TagTypeEntity::class, $received);
        $this->assertInstanceOf(TagTypeCollection::class, $result);
        $this->assertSame([0, 2], $result->keys()->all());
    }

    public function test_filter_and_reject_receive_dto_instances(): void
    {
        $filtered = $this->dtos()->filter(fn(MixedPropsDto $dto, int $key) => $dto->modelString->value === 'foo');
        $rejected = $this->dtos()->reject(fn(MixedPropsDto $dto, int $key) => $dto->modelString->value === 'foo');

        $this->assertInstanceOf(MixedPropsDtoCollection::class, $filtered);
        $this->assertSame(['aaa', 'ccc'], $filtered->map(fn(MixedPropsDto $dto) => $dto->string1)->values()->all());
        $this->assertSame([1], $rejected->keys()->all());
    }

    public function test_filter_receives_value_object_instances(): void
    {
        $collection = CollectionStrings::from(['a', 'bb', 'ccc']);

        $result = $collection->filter(fn(StringVo $vo) => strlen($vo->value) > 1);

        $this->assertInstanceOf(CollectionStrings::class, $result);
        $this->assertSame([1 => 'bb', 2 => 'ccc'], $result->toArray());
    }

    public function test_where_with_callable_receives_items_and_keys(): void
    {
        $tagTypes = $this->tagTypes();
        $received = [];

        $result = $tagTypes->where(function (TagTypeEntity $tagType, int $key) use (&$received) {
            $received[$key] = $tagType;
            return $tagType->code->value !== 'sport';
        });

        $this->assertSame([0, 1, 2], array_keys($received));
        $this->assertSame([$tagTypes[0], $tagTypes[1], $tagTypes[2]], array_values($received));
        $this->assertInstanceOf(TagTypeCollection::class, $result);
        $this->assertSame([0, 2], $result->keys()->all());
    }

    public function test_sort_by_callable_receives_items_and_keeps_order_and_identity(): void
    {
        $dtos = $this->dtos();

        $result = $dtos->sortBy(fn(MixedPropsDto $dto, int $key) => -$dto->number);

        $this->assertSame([2, 1, 0], $result->keys()->all());
        $this->assertSame([$dtos[2], $dtos[1], $dtos[0]], $result->values()->all());
    }

    public function test_every_with_callable_receives_items(): void
    {
        $dtos = $this->dtos();

        $this->assertTrue($dtos->every(fn(MixedPropsDto $dto, int $key) => $dto->number > 0));
        $this->assertFalse($dtos->every(fn(MixedPropsDto $dto) => $dto->modelString->value === 'foo'));
        $this->assertTrue($dtos->every('number', '>', 0));
    }

    public function test_group_by_callable_receives_items_and_groups_keep_identity(): void
    {
        $dtos = $this->dtos();

        $groups = $dtos->groupBy(fn(MixedPropsDto $dto, int $key) => $dto->modelString->value);

        $this->assertInstanceOf(Collection::class, $groups);
        $this->assertSame(['foo', 'bar'], $groups->keys()->all());
        $this->assertInstanceOf(MixedPropsDtoCollection::class, $groups['foo']);
        $this->assertSame([$dtos[0], $dtos[2]], $groups['foo']->all());
        $this->assertSame([$dtos[1]], $groups['bar']->all());

        $byField = $dtos->groupBy('modelString');
        $this->assertInstanceOf(MixedPropsDtoCollection::class, $byField['foo']);
        $this->assertCount(2, $byField['foo']);
    }

    public function test_max_min_and_implode_with_callable_receive_items(): void
    {
        $dtos = $this->dtos();

        $this->assertSame(3, $dtos->max(fn(MixedPropsDto $dto) => $dto->number));
        $this->assertSame(1, $dtos->min(fn(MixedPropsDto $dto) => $dto->number));
        $this->assertSame('aaa-bbb-ccc', $dtos->implode(fn(MixedPropsDto $dto) => $dto->string1, '-'));

        $this->assertSame(3, $dtos->max('number'));
        $this->assertSame(1, $dtos->min('number'));
        $this->assertSame('aaa, bbb, ccc', $dtos->implode('string1', ', '));
    }

    public function test_sort_by_many_compares_fields_and_callables_receive_items(): void
    {
        $tagTypes = $this->tagTypes();

        $this->assertSame([1, 2, 0], $tagTypes->sortBy([['name', 'asc']])->keys()->all());
        $this->assertSame([0, 2, 1], $tagTypes->sortByDesc(['name'])->keys()->all());

        $received = [];
        $sorted   = $tagTypes->sortBy([
            function (TagTypeEntity $a, TagTypeEntity $b) use (&$received) {
                $received[] = $a;
                return $b->id->value <=> $a->id->value;
            },
        ]);

        $this->assertNotEmpty($received);
        $this->assertSame([2, 1, 0], $sorted->keys()->all());
        $this->assertSame($tagTypes[2], $sorted->first());
    }

    public function test_reject_with_int_value_on_int_value_objects(): void
    {
        $ints = CollectionInts::from([1, 5, 7, 5]);

        $result = $ints->reject(5);

        $this->assertInstanceOf(CollectionInts::class, $result);
        $this->assertSame([0 => 1, 2 => 7], $result->toArray());
        $this->assertSame($ints[0], $result[0]);
        $this->assertSame($ints[2], $result[2]);
    }

    public function test_reject_with_string_value_on_string_value_objects(): void
    {
        $strings = CollectionStrings::from(['a', 'b', 'c']);

        $result = $strings->reject('b');

        $this->assertSame([0 => 'a', 2 => 'c'], $result->toArray());
        $this->assertSame($strings[0], $result[0]);
        $this->assertSame($strings[2], $result[2]);
    }
}
