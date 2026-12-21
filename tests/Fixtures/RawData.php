<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Fixtures;

/**
 * Datos en crudo (como los devolvería Eloquent con `toArray()`) para construir las entidades de los fixtures sin base de datos.
 */
final class RawData
{
    public static function user(int $id): array
    {
        return ['id' => $id, 'name' => "user $id", 'email' => "user$id@test.com", 'email_verified_at' => null, 'other_field' => null];
    }

    public static function comment(int $id, int $postId): array
    {
        return ['id' => $id, 'content' => "comment $id", 'user_id' => $id, 'post_id' => $postId, 'comment_id' => null, 'user' => self::user($id)];
    }

    /** Post con dos comentarios (ids `{id}1` y `{id}2`), cada uno con su usuario */
    public static function post(int $id): array
    {
        return [
            'id'         => $id,
            'title'      => "post $id",
            'content'    => 'content',
            'slug'       => "post-$id",
            'user_id'    => 1,
            'created_at' => null,
            'comments'   => [self::comment($id * 10 + 1, $id), self::comment($id * 10 + 2, $id)],
        ];
    }
}
