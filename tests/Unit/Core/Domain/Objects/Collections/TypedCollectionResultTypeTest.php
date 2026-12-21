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
use Thehouseofel\Kalion\Tests\Fixtures\Entities\Collections\TagCollection;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\TagEntity;

/**
 * Tipo de colección que devuelven las operaciones que generan items nuevos: la colección tipada si todos los
 * resultados son items válidos y Collection genérica en caso contrario.
 */
class TypedCollectionResultTypeTest extends TestCase
{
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

    public function test_flatten_returns_collection_on_typed_collections(): void
    {
        $strings = CollectionStrings::from(['a', 'b']);
        $result  = $strings->flatten();
        $this->assertSame(Collection::class, $result::class);
        $this->assertSame(['a', 'b'], $result->all());

        $dtos   = new MixedPropsDtoCollection(new MixedPropsDto('aaa', 'x', 1, null, StringVo::from('foo')));
        $result = $dtos->flatten();
        $this->assertSame(Collection::class, $result::class);
        // Se aplana toArray(), que en los DTO incluye los campos computed (only_in_to_array)
        $this->assertSame(['aaa', 'x', 1, null, 'foo', 'text'], $result->all());
    }

    public function test_flip_returns_collection_on_typed_collections(): void
    {
        $strings = CollectionStrings::from(['a', 'b', 'c']);

        $result = $strings->flip();

        $this->assertSame(Collection::class, $result::class);
        $this->assertSame(['a' => 0, 'b' => 1, 'c' => 2], $result->all());

        $ints = CollectionInts::from([10, 20]);
        $this->assertSame([10 => 0, 20 => 1], $ints->flip()->all());
    }

    public function test_map_returns_typed_collection_when_all_results_are_items(): void
    {
        $tags = $this->tags();

        $result = $tags->map(fn(TagEntity $tag) => $tag);

        $this->assertSame(TagCollection::class, $result::class);
        $this->assertSame([$tags[0], $tags[1], $tags[2]], $result->all());
    }

    public function test_map_and_map_with_keys_keep_arrayable_results(): void
    {
        $tags = $this->tags();

        // Una Collection de Laravel es Arrayable: antes se convertía en array
        $mapped = $tags->map(fn(TagEntity $tag) => collect([$tag->code->value]));
        $this->assertInstanceOf(\Illuminate\Support\Collection::class, $mapped[0]);

        $withKeys = $tags->mapWithKeys(fn(TagEntity $tag) => [$tag->code->value => $tag]);
        $this->assertSame(['php', 'laravel', 'vue'], $withKeys->keys()->all());
        $this->assertSame($tags[1], $withKeys['laravel']);
    }

    public function test_group_by_groups_are_typed_collections_on_every_level(): void
    {
        $dtos = $this->dtos();

        // Por campo, varios niveles
        $byField = $dtos->groupBy(['modelString', 'string1']);
        $this->assertSame(Collection::class, $byField::class);
        $this->assertSame(Collection::class, $byField['foo']::class);
        $this->assertInstanceOf(MixedPropsDtoCollection::class, $byField['foo']['aaa']);
        $this->assertInstanceOf(MixedPropsDtoCollection::class, $byField['foo']['ccc']);
        $this->assertSame($dtos[0], $byField['foo']['aaa']->first());

        // Con callable, varios niveles
        $byCallable = $dtos->groupBy([
            fn(MixedPropsDto $dto) => $dto->modelString->value,
            fn(MixedPropsDto $dto) => $dto->number > 1 ? 'big' : 'small',
        ]);
        $this->assertInstanceOf(MixedPropsDtoCollection::class, $byCallable['foo']['small']);
        $this->assertInstanceOf(MixedPropsDtoCollection::class, $byCallable['foo']['big']);
        $this->assertSame([$dtos[0]], $byCallable['foo']['small']->all());
        $this->assertSame([$dtos[2]], $byCallable['foo']['big']->all());
        $this->assertSame([$dtos[1]], $byCallable['bar']['big']->all());
    }

    public function test_merge_keeps_arrayable_objects(): void
    {
        $laravelCollection = collect(['x', 'y']);

        $result = CollectionStrings::from(['a'])->merge([$laravelCollection]);

        $this->assertSame(Collection::class, $result::class);
        $this->assertInstanceOf(StringVo::class, $result[0]);
        $this->assertSame('a', $result[0]->value);
        $this->assertSame($laravelCollection, $result[1]);
    }
}
