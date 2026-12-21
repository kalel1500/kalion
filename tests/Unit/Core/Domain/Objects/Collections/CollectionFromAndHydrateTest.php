<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Unit\Core\Domain\Objects\Collections;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Abstracts\AbstractCollectionBase;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Collection;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Collections\CollectionInts;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\Collections\CollectionStrings;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\IntVo;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\Collections\PostCollection;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\PostEntity;
use Thehouseofel\Kalion\Tests\Fixtures\DataObjects\MixedPropsDto;
use Thehouseofel\Kalion\Tests\Fixtures\DataObjects\Collections\MixedPropsDtoCollection;

/**
 * Construcción de colecciones con `from()` e `hydrate()`: entradas nulas o vacías y parseo de los items.
 */
class CollectionFromAndHydrateTest extends TestCase
{
    public static function collectionClasses(): array
    {
        return [
            [Collection::class],
            [MixedPropsDtoCollection::class],
            [PostCollection::class],
            [CollectionStrings::class],
        ];
    }

    /** @param class-string<AbstractCollectionBase> $collectionClass */
    #[DataProvider('collectionClasses')]
    public function test_collections_build_empty_instance_from_null(string $collectionClass): void
    {
        $collection = $collectionClass::from(null);

        $this->assertInstanceOf($collectionClass, $collection);
        $this->assertCount(0, $collection);
    }

    public function test_resolvable_collections_build_empty_instance_from_null(): void
    {
        $this->assertCount(0, MixedPropsDtoCollection::hydrate(null));
        $this->assertCount(0, PostCollection::hydrate(null));
        $this->assertCount(0, CollectionStrings::hydrate(null));
        $this->assertCount(0, Collection::hydrate(null));
    }

    public function test_vo_collections_parse_items_on_hydrate(): void
    {
        $ints = CollectionInts::hydrate(['1', '2']);
        $this->assertContainsOnlyInstancesOf(IntVo::class, $ints->all());
        $this->assertSame([1, 2], $ints->toArray());

        $this->expectException(\TypeError::class);
        CollectionInts::from(['1']);
    }

    public function test_collections_keep_items_that_are_already_instances(): void
    {
        $vo = IntVo::from(5);

        $this->assertSame($vo, CollectionInts::from([$vo, 6])->first());
        $this->assertSame($vo, CollectionInts::hydrate([$vo, '6'])->first());
    }

    public function test_generic_collection_keeps_raw_items(): void
    {
        $this->assertSame(['a' => 1, 'b' => [2]], Collection::from(['a' => 1, 'b' => [2]])->all());
        $this->assertSame(['a' => 1, 'b' => [2]], Collection::hydrate(['a' => 1, 'b' => [2]])->all());
    }

    /** @param class-string<AbstractCollectionBase> $collectionClass */
    #[DataProvider('collectionClasses')]
    public function test_collections_still_build_empty_instance_from_empty_array(string $collectionClass): void
    {
        $collection = $collectionClass::from([]);

        $this->assertInstanceOf($collectionClass, $collection);
        $this->assertCount(0, $collection);
    }

    public function test_non_collection_objects_keep_nullable_behavior(): void
    {
        $this->assertNull(MixedPropsDto::from(null));
        $this->assertNull(MixedPropsDto::hydrate(null));
        $this->assertNull(PostEntity::from(null));
        $this->assertNull(PostEntity::hydrate(null));
    }
}
