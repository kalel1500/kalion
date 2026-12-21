<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Unit\Core\Domain\Objects\Collections;

use PHPUnit\Framework\TestCase;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Parameters\CheckableProcessVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Collections\CollectionInts;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\IntVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\StringVo;
use Thehouseofel\Kalion\Tests\Fixtures\DataObjects\Collections\CounterDtoCollection;
use Thehouseofel\Kalion\Tests\Fixtures\DataObjects\Collections\MixedPropsDtoCollection;
use Thehouseofel\Kalion\Tests\Fixtures\DataObjects\Collections\RankedDtoCollection;
use Thehouseofel\Kalion\Tests\Fixtures\DataObjects\CounterDto;
use Thehouseofel\Kalion\Tests\Fixtures\DataObjects\MixedPropsDto;
use Thehouseofel\Kalion\Tests\Fixtures\DataObjects\RankedDto;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\Collections\TagCollection;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\Collections\TagTypeCollection;

/**
 * Los métodos que acceden a campos (where, pluck, contains, sortBy, unique...) leen los items a través de toArray():
 * propiedades escalares, value objects, camelCase/snake_case y campos computed de los DTO.
 */
class TypedCollectionFieldsTest extends TestCase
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

    private function tags(): TagCollection
    {
        return TagCollection::from([
            ['id' => 1, 'name' => 'PHP', 'code' => 'php', 'tag_type_id' => 10],
            ['id' => 2, 'name' => 'Laravel', 'code' => 'laravel', 'tag_type_id' => 20],
            ['id' => 3, 'name' => 'Vue', 'code' => 'vue', 'tag_type_id' => 30],
        ]);
    }

    private function ranked(): RankedDtoCollection
    {
        return new RankedDtoCollection([
            new RankedDto('ana', 3),
            new RankedDto('bob', 1),
            new RankedDto('alba', 2),
        ]);
    }

    public function test_where_filters_by_scalar_props(): void
    {
        $result = $this->dtos()->where('number', 2);

        $this->assertInstanceOf(MixedPropsDtoCollection::class, $result);
        $this->assertSame([1], $result->keys()->all());
        $this->assertSame('bbb', $result->first()->string1);
    }

    public function test_where_filters_by_value_object_fields(): void
    {
        $dtos = $this->dtos()->where('modelString', 'foo');
        $this->assertSame([0, 2], $dtos->keys()->all());
        $this->assertContainsOnlyInstancesOf(MixedPropsDto::class, $dtos->all());

        $tagTypes = $this->tagTypes()->where('code', 'sport');
        $this->assertInstanceOf(TagTypeCollection::class, $tagTypes);
        $this->assertSame([1], $tagTypes->keys()->all());
        $this->assertSame('Deportes', $tagTypes->first()->name->value);
    }

    public function test_contains_treats_strings_matching_php_functions_as_fields(): void
    {
        $counters = new CounterDtoCollection([
            new CounterDto(new IntVo(2), StringVo::from('2026-10-08')),
            new CounterDto(new IntVo(3), StringVo::from('2026-10-09')),
        ]);

        $this->assertTrue($counters->contains('count', 3));
        $this->assertFalse($counters->contains('count', 1));
        $this->assertTrue($counters->contains('count', '>', 2));
        $this->assertTrue($counters->contains('date', '2026-10-09'));
        $this->assertTrue($counters->doesntContain('date', '2020-01-01'));
        $this->assertTrue($counters->contains(fn(CounterDto $dto) => $dto->count->value === 2));
    }

    public function test_pluck_camel_case_after_where_without_key_zero(): void
    {
        $filtered = $this->tags()->where('code', '!=', 'php');
        $this->assertArrayNotHasKey(0, $filtered->all());

        $this->assertSame([20, 30], $filtered->pluck('tagTypeId')->all());
        $this->assertSame([20, 30], $filtered->pluck('tag_type_id')->all());
    }

    public function test_pluck_camel_case_after_skip_without_key_zero(): void
    {
        $skipped = $this->tags()->skip(1);
        $this->assertSame([1, 2], $skipped->keys()->all());

        $this->assertSame([20, 30], $skipped->pluck('tagTypeId')->all());
        $this->assertSame(['laravel' => 20, 'vue' => 30], $skipped->pluck('tagTypeId', 'code')->all());
    }

    public function test_pluck_backed_enum_returns_its_value(): void
    {
        $this->assertSame(CheckableProcessVo::queue->value, $this->dtos()->pluck('enum')->first());
    }

    public function test_diff_by_camel_case_field(): void
    {
        $tags = $this->tags();

        $result = $tags->whereNotIn('tagTypeId', $tags->take(1)->pluck('tagTypeId'));

        $this->assertSame([1, 2], $result->keys()->all());
        $this->assertSame($tags[1], $result[1]);
    }

    public function test_where_in_accepts_package_collections(): void
    {
        $tagTypes = $this->tagTypes();
        $ids      = CollectionInts::from([1, 3]);

        $this->assertSame([0, 2], $tagTypes->whereIn('id', $ids)->keys()->all());
        $this->assertSame([1], $tagTypes->whereNotIn('id', $ids)->keys()->all());
    }

    public function test_select_preserves_keys(): void
    {
        $result = $this->tagTypes()->where('code', '!=', 'tech')->select('name');

        $this->assertSame([1 => ['name' => 'Deportes'], 2 => ['name' => 'Música']], $result->all());
    }

    public function test_dto_where_filters_by_computed_fields(): void
    {
        $dtos = $this->dtos();
        $all  = $dtos->where('only_in_to_array', 'text');
        $this->assertCount(3, $all);
        $this->assertSame($dtos->all(), $all->all());

        $ranked = $this->ranked();
        $result = $ranked->where('score', '>', 15);
        $this->assertInstanceOf(RankedDtoCollection::class, $result);
        $this->assertSame([0, 2], $result->keys()->all());
        $this->assertSame($ranked[0], $result[0]);
        $this->assertSame($ranked[2], $result[2]);

        $this->assertSame([1], $ranked->whereIn('score', [10])->keys()->all());
        $this->assertSame([0, 2], $ranked->whereNotIn('score', [10])->keys()->all());
    }

    public function test_dto_sort_by_computed_field(): void
    {
        $ranked = $this->ranked();

        $asc = $ranked->sortBy('score');
        $this->assertSame([1, 2, 0], $asc->keys()->all());
        $this->assertSame([$ranked[1], $ranked[2], $ranked[0]], $asc->values()->all());

        $desc = $ranked->sortByDesc('score');
        $this->assertSame([0, 2, 1], $desc->keys()->all());
        $this->assertSame($ranked[0], $desc->first());
    }

    public function test_dto_unique_by_computed_field(): void
    {
        $ranked = $this->ranked();

        $result = $ranked->unique('initial');
        $this->assertSame([0, 1], $result->keys()->all());
        $this->assertSame($ranked[0], $result[0]);
        $this->assertSame($ranked[1], $result[1]);
    }

    public function test_dto_where_and_pluck_see_the_same_fields(): void
    {
        $dtos = $this->dtos();
        $this->assertSame(['text', 'text', 'text'], $dtos->pluck('only_in_to_array')->all());
        $this->assertCount(3, $dtos->where('only_in_to_array', 'text'));
        $this->assertTrue($dtos->contains('only_in_to_array', 'text'));

        $ranked = $this->ranked();
        $scores = $ranked->pluck('score')->all();
        $this->assertSame([30, 10, 20], $scores);
        $this->assertCount(3, $ranked->whereIn('score', $scores));
        $this->assertSame(['A', 'B', 'A'], $ranked->pluck('initial')->all());
        $this->assertCount(2, $ranked->where('initial', 'A'));
    }

    public function test_dto_where_not_in_by_computed_field_uses_the_same_format_on_both_sides(): void
    {
        $ranked = $this->ranked();
        $other  = new RankedDtoCollection(new RankedDto('bea', 9));

        $result = $ranked->whereNotIn('initial', $other->pluck('initial'));
        $this->assertSame([0 => $ranked[0], 2 => $ranked[2]], $result->all());
    }

    public function test_dto_flatten_includes_computed_fields(): void
    {
        $ranked = new RankedDtoCollection(new RankedDto('ana', 3));

        $this->assertSame(['ana', 3, 30, 'A'], $ranked->flatten()->all());
    }
}
