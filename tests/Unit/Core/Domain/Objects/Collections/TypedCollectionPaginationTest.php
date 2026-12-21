<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Unit\Core\Domain\Objects\Collections;

use PHPUnit\Framework\TestCase;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\Collections\TagTypeCollection;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\TagTypeEntity;

/**
 * Qué operaciones conservan los datos de paginación (reordenar) y cuáles los descartan (filtrar).
 */
class TypedCollectionPaginationTest extends TestCase
{
    private function tagTypes(): TagTypeCollection
    {
        return TagTypeCollection::from([
            ['id' => 1, 'name' => 'Tecnología', 'code' => 'tech', 'tags' => []],
            ['id' => 2, 'name' => 'Deportes', 'code' => 'sport', 'tags' => []],
            ['id' => 3, 'name' => 'Música', 'code' => 'music', 'tags' => []],
        ]);
    }

    private function paginatedTagTypes(): TagTypeCollection
    {
        return TagTypeCollection::from([
            'current_page' => 1,
            'data'         => [
                ['id' => 1, 'name' => 'Tecnología', 'code' => 'tech'],
                ['id' => 2, 'name' => 'Deportes', 'code' => 'sport'],
                ['id' => 3, 'name' => 'Música', 'code' => 'music'],
            ],
            'total'        => 10,
            'last_page'    => 4,
            'per_page'     => '3',
            'path'         => 'http://localhost/tag-types',
        ]);
    }

    public function test_sort_by_keeps_pagination(): void
    {
        $tagTypes = $this->paginatedTagTypes();
        $sorted   = $tagTypes->sortBy('name');

        $this->assertTrue($sorted->isPaginate());
        $this->assertSame($tagTypes->paginationData(), $sorted->paginationData());

        $json = $sorted->jsonSerialize();
        $this->assertSame(['total', 'last_page', 'per_page', 'current_page', 'path', 'page_name', 'html_links', 'data'], array_keys($json));
        $this->assertSame(4, $json['last_page']);
        $this->assertSame(10, $json['total']);
        $this->assertArrayNotHasKey('last_row', $json);
        $this->assertSame(['Deportes', 'Música', 'Tecnología'], array_values(array_column($json['data'], 'name')));
    }

    public function test_reordering_methods_keep_pagination(): void
    {
        $tagTypes = $this->paginatedTagTypes();

        $this->assertTrue($tagTypes->values()->isPaginate());
        $this->assertTrue($tagTypes->reverse()->isPaginate());
        $this->assertTrue($tagTypes->sort(fn(TagTypeEntity $a, TagTypeEntity $b) => $b->id->value <=> $a->id->value)->isPaginate());
        $this->assertTrue($tagTypes->sortBy(fn(TagTypeEntity $t) => $t->code->value)->isPaginate());
        $this->assertTrue($tagTypes->sortByDesc('name')->isPaginate());
        $this->assertTrue($tagTypes->sortDesc()->isPaginate());
    }

    public function test_filtering_methods_lose_pagination(): void
    {
        $tagTypes = $this->paginatedTagTypes();

        $where = $tagTypes->where('code', 'tech');
        $this->assertFalse($where->isPaginate());
        $this->assertTrue(array_is_list($where->jsonSerialize()));

        $filter = $tagTypes->filter(fn(TagTypeEntity $t) => true);
        $this->assertFalse($filter->isPaginate());
        $this->assertCount(3, $filter->jsonSerialize());
        $this->assertArrayNotHasKey('last_page', $filter->jsonSerialize());
    }

    public function test_collection_created_with_new_has_no_pagination_data(): void
    {
        $empty = new TagTypeCollection();
        $this->assertFalse($empty->isPaginate());
        $this->assertNull($empty->paginationData());
        $this->assertSame([], $empty->jsonSerialize());

        $tagTypes = new TagTypeCollection($this->tagTypes()->all());
        $this->assertNull($tagTypes->paginationData());
        $this->assertCount(3, $tagTypes->jsonSerialize());
    }

    public function test_sort_by_many_keeps_pagination_and_filtering_clears_pagination_data(): void
    {
        $tagTypes = $this->paginatedTagTypes();

        $sorted = $tagTypes->sortBy([['name', 'desc']]);
        $this->assertTrue($sorted->isPaginate());
        $this->assertSame($tagTypes->paginationData(), $sorted->paginationData());

        $filtered = $tagTypes->where('code', 'tech');
        $this->assertFalse($filtered->isPaginate());
        $this->assertNull($filtered->paginationData());
    }

    public function test_paginated_to_json_includes_pagination(): void
    {
        $json = json_decode($this->paginatedTagTypes()->toJson(), true);

        $this->assertSame(1, $json['current_page']);
        $this->assertSame(['tech', 'sport', 'music'], array_column($json['data'], 'code'));
    }

    public function test_reordering_keeps_pagination_and_filtering_clears_it(): void
    {
        $paginated = $this->paginatedTagTypes();

        $this->assertTrue($paginated->sortKeysDesc()->isPaginate());
        $this->assertTrue($paginated->sortByDesc('code')->isPaginate());
        $this->assertTrue($paginated->shuffle()->isPaginate());
        $this->assertTrue($paginated->values()->isPaginate());
        $this->assertFalse($paginated->filter()->isPaginate());
        $this->assertFalse($paginated->take(1)->isPaginate());
    }
}
