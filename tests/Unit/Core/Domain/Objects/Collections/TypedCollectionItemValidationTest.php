<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Unit\Core\Domain\Objects\Collections;

use PHPUnit\Framework\TestCase;
use Thehouseofel\Kalion\Core\Domain\Objects\Collections\Collection;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Parameters\CheckableProcessVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\IntVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\StringVo;
use Thehouseofel\Kalion\Tests\Fixtures\DataObjects\Collections\MixedPropsDtoCollection;
use Thehouseofel\Kalion\Tests\Fixtures\DataObjects\MixedPropsDto;
use Thehouseofel\Kalion\Tests\Fixtures\Entities\Collections\TagTypeCollection;
use TypeError;

/**
 * Las mutaciones validan que los items sean del tipo de la colección (y no la modifican si fallan).
 */
class TypedCollectionItemValidationTest extends TestCase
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

    public function test_prepend_validates_item_type(): void
    {
        $dtos = $this->dtos();
        $new  = new MixedPropsDto('zzz', 'z', 0, null, null);

        $dtos->prepend($new);
        $this->assertSame($new, $dtos->first());
        $this->assertCount(4, $dtos);

        $this->expectException(TypeError::class);
        $dtos->prepend(new IntVo(1));
    }

    public function test_offset_set_validates_item_type_and_appends_on_null_offset(): void
    {
        $dtos = $this->dtos();
        $new  = new MixedPropsDto('zzz', 'z', 0, null, null);

        $dtos[] = $new;
        $this->assertSame($new, $dtos[3]);

        $dtos['custom'] = $new;
        $this->assertSame($new, $dtos['custom']);

        $this->expectException(TypeError::class);
        $dtos[] = ['string1' => 'raw array'];
    }

    public function test_put_validates_item_type(): void
    {
        $dtos = $this->dtos();
        $new  = new MixedPropsDto('zzz', 'z', 0, null, null);

        $dtos->put('nuevo', $new);
        $this->assertSame($new, $dtos['nuevo']);

        $this->expectException(TypeError::class);
        $dtos->put('otro', new IntVo(1));
    }

    public function test_collection_accepts_any_item_on_prepend_and_offset_set(): void
    {
        $any = new Collection([1]);

        $any->prepend('a');
        $any[] = ['x' => 1];

        $this->assertSame(['a', 1, ['x' => 1]], $any->all());
    }

    public function test_mutations_validate_item_type(): void
    {
        $mutations = [
            'push'      => fn(TagTypeCollection $c) => $c->push('x'),
            'prepend'   => fn(TagTypeCollection $c) => $c->prepend('x'),
            'unshift'   => fn(TagTypeCollection $c) => $c->unshift('x'),
            'add'       => fn(TagTypeCollection $c) => $c->add('x'),
            'put'       => fn(TagTypeCollection $c) => $c->put(5, 'x'),
            'getOrPut'  => fn(TagTypeCollection $c) => $c->getOrPut(5, 'x'),
            'offsetSet' => fn(TagTypeCollection $c) => $c[] = 'x',
            'splice'    => fn(TagTypeCollection $c) => $c->splice(0, 1, ['x']),
            'transform' => fn(TagTypeCollection $c) => $c->transform(fn() => 'x'),
        ];

        foreach ($mutations as $method => $mutation) {
            $tagTypes = $this->tagTypes();

            try {
                $mutation($tagTypes);
                $this->fail("{$method}() should validate the item type.");
            } catch (TypeError) {
                $this->assertCount(3, $tagTypes, "{$method}() must not modify the collection.");
            }
        }
    }
}
