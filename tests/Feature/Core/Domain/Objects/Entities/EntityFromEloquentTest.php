<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Feature\Core\Domain\Objects\Entities;

use Thehouseofel\Kalion\Tests\Support\KalionAssertions;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\Collections\PostCollection;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\Collections\TagCollection;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\Collections\TagTypeCollection;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\TagEntity;
use Thehouseofel\Kalion\Tests\Fixtures\Models\Post;
use Thehouseofel\Kalion\Tests\TestCase;

/**
 * Entidades construidas a partir de modelos Eloquent con relaciones anidadas (`toArray()` de la query) y acceso a
 * esas relaciones con `toArray()`, `pluck()` y los getters de relaci?n.
 */
class EntityFromEloquentTest extends TestCase
{
    use KalionAssertions;

    private function postsWithRelations(): PostCollection
    {
        $data = Post::query()
            ->with(['tags.tagType', 'tags.posts', 'comments'])
            ->limit(3)
            ->get();

        // Repetir "tags" con la sintaxis de puntos ('tags.tagType', 'tags.posts') lanzar?a EntityRelationException: hay que agruparlas
        $posts = PostCollection::from($data->toArray())->with(['tags:f' => ['tagType:f', 'posts'], 'comments'], true);
        $this->assertNotEmpty($posts);

        return $posts;
    }

    public function test_to_array_includes_nested_relations(): void
    {
        $posts = $this->postsWithRelations();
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

    public function test_pluck_relations_and_computed_fields(): void
    {
        $posts = $this->postsWithRelations();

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

    public function test_pluck_nested_relation_with_wildcard_path(): void
    {
        $posts = $this->postsWithRelations();

        $fromPath = $posts->pluck('tags.*.tagType')->collapse()->toCollection(TagTypeCollection::class);
        $fromTags = $posts->pluck('tags')->collapse()->toCollection(TagCollection::class)->pluck('tagType')->toCollection(TagTypeCollection::class);

        $this->assertGreaterThan(0, $fromPath->count());
        $this->assertEquals($fromTags->toArray(), $fromPath->toArray());
    }
}
