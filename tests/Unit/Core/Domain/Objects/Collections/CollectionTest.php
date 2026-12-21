<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Unit\Core\Domain\Objects\Collections;

use PHPUnit\Framework\TestCase;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Collection;

/**
 * Comportamiento básico de la Collection genérica (sin tipo) con arrays planos.
 */
class CollectionTest extends TestCase
{
    public function test_filter(): void
    {
        $result = $this->users()
            ->filter(fn(array $value) => str_contains($value['name'], 'Test') || str_contains($value['name'], 'Lola'))
            ->all();

        $this->assertEquals([
            '1' => ['name' => 'Test', 'email' => 'test@example.com'],
            '3' => ['name' => 'Lola', 'email' => 'test2@example.com'],
        ], $result);
    }

    public function test_flatten(): void
    {
        $result = (new Collection(['name' => 'Taylor', 'languages' => ['PHP', 'JavaScript']]))->flatten()->all();

        $this->assertEquals(['Taylor', 'PHP', 'JavaScript'], $result);
    }

    public function test_sort(): void
    {
        $result = (new Collection([5, 3, 1, 2, 4]))->sort()->values()->all();

        $this->assertEquals([1, 2, 3, 4, 5], $result);
    }

    public function test_sort_by(): void
    {
        $result = $this->users()->sortBy('name')->pluck('name')->take(3)->all();

        $this->assertEquals(['Ander', 'David', 'Jaime'], $result);
    }

    public function test_sort_desc(): void
    {
        $result = (new Collection([1, 2, 3, 4, 5]))->sortDesc()->values()->all();

        $this->assertEquals([5, 4, 3, 2, 1], $result);
    }

    public function test_take(): void
    {
        $result = (new Collection([1, 2, 3, 4, 5]))->take(3)->all();

        $this->assertEquals([1, 2, 3], $result);
    }

    public function test_unique(): void
    {
        $result = (new Collection([1, 1, 2, 2, 3, 4, 2]))->unique()->values()->all();

        $this->assertEquals([1, 2, 3, 4], $result);
    }

    public function test_unique_by_key(): void
    {
        $result = $this->phones()->unique('brand')->values()->all();

        $this->assertEquals([
            ['name' => 'iPhone 6', 'brand' => 'Apple', 'type' => 'phone'],
            ['name' => 'Galaxy S6', 'brand' => 'Samsung', 'type' => 'phone'],
        ], $result);
    }

    public function test_where(): void
    {
        $result = $this->products()->where('price', 100)->all();

        $this->assertEquals([
            '4' => ['product' => 'Door', 'price' => 100],
        ], $result);
    }

    public function test_where_in(): void
    {
        $result = $this->products()->whereIn('price', [80, 100])->all();

        $this->assertEquals([
            '1' => ['product' => 'Chair', 'price' => 80],
            '4' => ['product' => 'Door', 'price' => 100],
        ], $result);
    }

    public function test_where_not_in(): void
    {
        $result = $this->products()->whereNotIn('price', [30, 150, 200])->all();

        $this->assertEquals([
            '1' => ['product' => 'Chair', 'price' => 80],
            '4' => ['product' => 'Door', 'price' => 100],
        ], $result);
    }

    public function test_map(): void
    {
        $result = $this->products()
            ->map(fn(array $item, int $key) => $item['product'] . 2 . $key)
            ->all();

        $this->assertEquals(['Desk20', 'Chair21', 'Bookcase22', 'Pencil23', 'Door24'], $result);
    }

    private function users(): Collection
    {
        return new Collection([
            '1'  => ['name' => 'Test', 'email' => 'test@example.com'],
            '2'  => ['name' => 'Maria', 'email' => 'test1@example.com'],
            '3'  => ['name' => 'Lola', 'email' => 'test2@example.com'],
            '4'  => ['name' => 'Sergio', 'email' => 'test3@example.com'],
            '5'  => ['name' => 'Ander', 'email' => 'test4@example.com'],
            '6'  => ['name' => 'David', 'email' => 'test5@example.com'],
            '7'  => ['name' => 'Jaime', 'email' => 'test6@example.com'],
            '8'  => ['name' => 'Pablo', 'email' => 'test7@example.com'],
            '9'  => ['name' => 'Oriol', 'email' => 'test8@example.com'],
            '10' => ['name' => 'Lorena', 'email' => 'test9@example.com'],
        ]);
    }

    private function phones(): Collection
    {
        return new Collection([
            ['name' => 'iPhone 6', 'brand' => 'Apple', 'type' => 'phone'],
            ['name' => 'iPhone 5', 'brand' => 'Apple', 'type' => 'phone'],
            ['name' => 'Apple Watch', 'brand' => 'Apple', 'type' => 'watch'],
            ['name' => 'Galaxy S6', 'brand' => 'Samsung', 'type' => 'phone'],
            ['name' => 'Galaxy Gear', 'brand' => 'Samsung', 'type' => 'watch'],
        ]);
    }

    private function products(): Collection
    {
        return new Collection([
            ['product' => 'Desk', 'price' => 200],
            ['product' => 'Chair', 'price' => 80],
            ['product' => 'Bookcase', 'price' => 150],
            ['product' => 'Pencil', 'price' => 30],
            ['product' => 'Door', 'price' => 100],
        ]);
    }
}
