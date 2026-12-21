<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Feature\Core\Domain\Objects\Attributes;

use Thehouseofel\Kalion\Core\Domain\Exceptions\KalionReflectionException;
use Thehouseofel\Kalion\Tests\Fixtures\DataObjects\CommentsSummaryDto;
use Thehouseofel\Kalion\Tests\Fixtures\DataObjects\InvalidWithAttributeDto;
use Thehouseofel\Kalion\Tests\Fixtures\DataObjects\PostDetailDto;
use Thehouseofel\Kalion\Tests\Fixtures\RawData;
use Thehouseofel\Kalion\Tests\Support\KalionAssertions;
use Thehouseofel\Kalion\Tests\TestCase;

/**
 * El atributo `#[With]` en las propiedades de los DTO carga las relaciones de las entidades/colecciones que contienen.
 */
class WithAttributeTest extends TestCase
{
    use KalionAssertions;

    public function test_dto_with_attribute_on_entity_with_relation(): void
    {
        $detail = PostDetailDto::from([
            'name' => 'aa',
            'post' => [
                'title'   => 'aa',
                'content' => 'bb',
                'slug'    => 'cc',
                'user_id' => 1,
                'comments' => [
                    [
                        'id'         => 1,
                        'content'    => 'aaaa',
                        'user_id'    => 1,
                        'post_id'    => 1,
                        'comment_id' => null,
                    ],
                    [
                        'id'         => 1,
                        'content'    => 'aaaa',
                        'user_id'    => 1,
                        'post_id'    => 1,
                        'comment_id' => null,
                    ]
                ]
            ],
            'tagType' => [
                'id' => 1,
                'name' => 'qqq',
                'code' => 'qqq',
            ]
        ]);
        $detailArray = $detail->toArray();

        $this->assertArrayStructure([
            'name',
            'post' => [
                'id',
                'title',
                'content',
                'slug',
                'user_id',
                'created_at',
                'number_comments',
                'comments' => [
                    '*' => [
                        'id',
                        'content',
                        'user_id',
                        'post_id',
                        'comment_id',
                    ]
                ]
            ],
            'tagType' => [
                'id',
                'name',
                'code',
                'slug',
            ]
        ], $detailArray);
        $this->assertEquals(2, $detailArray['post']['number_comments']);
        $this->assertEquals('qqq', $detailArray['tagType']['slug']);
    }

    public function test_dto_with_attribute_on_collection_and_build_params(): void
    {
        $dto = CommentsSummaryDto::from([
            'name'     => 'summary',
            'comments' => [RawData::comment(1, 1), RawData::comment(2, 1)],
            'date'     => '05/11/2026 10:00:00',
        ]);

        $array = $dto->toArray();

        $this->assertSame('user 1', $array['comments'][0]['user']['name']);
        $this->assertSame('user 2', $array['comments'][1]['user']['name']);
        $this->assertSame('2026-11-05 10:00:00', $dto->date->toDatetimeYMD());
    }

    public function test_with_attribute_on_unsupported_type_throws(): void
    {
        $this->expectException(KalionReflectionException::class);
        $this->expectExceptionMessage('#[With]');

        InvalidWithAttributeDto::from(['name' => 'aa']);
    }
}
