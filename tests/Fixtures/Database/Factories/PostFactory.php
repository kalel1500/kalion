<?php

namespace Thehouseofel\Kalion\Tests\Fixtures\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Thehouseofel\Kalion\Tests\Fixtures\Models\Post;
use Thehouseofel\Kalion\Tests\Fixtures\Models\User;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    protected $model = Post::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title'   => fake()->sentence(3),
            'content' => fake()->paragraph(),
            'slug'    => fake()->slug(),
            'user_id' => User::factory(),
        ];
    }
}
