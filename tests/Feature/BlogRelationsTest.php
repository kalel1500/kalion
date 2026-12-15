<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Thehouseofel\Kalion\Tests\Support\KalionAssertions;
use Thehouseofel\Kalion\Tests\Support\Contexts\Blog\Domain\Objects\Entities\Collections\PostCollection;
use Thehouseofel\Kalion\Tests\Support\Contexts\Blog\Domain\Objects\Entities\Collections\TagCollection;
use Thehouseofel\Kalion\Tests\Support\Contexts\Blog\Domain\Objects\Entities\Collections\TagTypeCollection;
use Thehouseofel\Kalion\Tests\Support\Contexts\Blog\Domain\Objects\Entities\TagEntity;
use Thehouseofel\Kalion\Tests\TestCase;

class BlogRelationsTest extends TestCase
{
    use KalionAssertions;

    public static function getPosts(): array
    {
        $useCase = new \Thehouseofel\Kalion\Tests\Support\Contexts\Blog\Application\GetPostDataUseCase();
        return [
            [fn () => $useCase->getPostsWithRelations()],
        ];
    }

    #[DataProvider('getPosts')]
    public function test_post_relations(callable $getPosts)
    {
        /** @var PostCollection $posts */
        $posts = $getPosts();
        $this->assertArrayStructure([
            '*' => [
                'number_comments',
                'tags' => [
                    '*' => [
                        'typeName',
                        'typeSlug',
                        'tag_type' => ['slug',],
                        'posts' => ['*' => ['id', 'title',]]
                    ]
                ],
                'comments' => [
                    '*' => [
                        'id',
                        'content',
                        'user_id',
                        'post_id',
                    ]
                ]
            ]
        ], $posts->toArray());
    }

    #[DataProvider('getPosts')]
    public function test_post_pluck(callable $getPosts)
    {
        /** @var PostCollection $posts */
        $posts = $getPosts();

        // Assert "number_comments"
        $this->assertGreaterThan(0, $posts->pluck('number_comments')->count());

        // get $tags and $tagTypes
        $tags     = $posts->pluck('tags')->collapse()->toCollection(TagCollection::class);
        $tagTypes = $tags->pluck('tagType')->toArray();

        // Assert key "slug" in $tagTypes
        $this->assertTrue(isset($tagTypes[0]['slug']), 'No se ha encontrado la key "slug" en el array de $tagTypes');

        // get $typeSlugs from pluck and form foreach
        $typeSlugs_fromPluck = $tags->pluck('typeSlug')->toArray();
        $typeSlugs_fromForeach = [];
        foreach ($tags as $tag) {
            /** @var TagEntity $tag */
            $typeSlugs_fromForeach[] = $tag->tagType()->slug();
        }

        // Assert equal $typeSlugs_fromPluck and $typeSlugs_fromForeach
        $this->assertEquals($typeSlugs_fromForeach, $typeSlugs_fromPluck, 'Los "slugs" de los "tagTypes" son diferentes entre el pluck y el foreach');
    }

    #[DataProvider('getPosts')]
    public function test_post_pluck_nested_relation(callable $getPosts)
    {
        /** @var PostCollection $posts */
        $posts = $getPosts();

        $fromPath = $posts->pluck('tags.*.tagType')->collapse()->toCollection(TagTypeCollection::class);
        $fromTags = $posts->pluck('tags')->collapse()->toCollection(TagCollection::class)->pluck('tagType')->toCollection(TagTypeCollection::class);

        $this->assertGreaterThan(0, $fromPath->count());
        $this->assertEquals($fromTags->toArray(), $fromPath->toArray());
    }
}
