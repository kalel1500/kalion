<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Unit\Core\Domain\Objects\ValueObjects\Primitives;

use PHPUnit\Framework\TestCase;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\StringNullVo;
use Thehouseofel\Kalion\Core\Domain\Objects\ValueObjects\Primitives\StringVo;

class StringVoTest extends TestCase
{
    public function test_transformations_return_a_new_instance_and_keep_the_original()
    {
        $vo    = StringVo::from('Ñandú');
        $upper = $vo->upper();

        $this->assertNotSame($vo, $upper);
        $this->assertSame('Ñandú', $vo->value);
        $this->assertSame('ÑANDÚ', $upper->value);
        $this->assertSame('ñandú', $upper->lower()->value);
    }

    public function test_slug_camel()
    {
        $this->assertSame('helloWorldAtHome', StringVo::from('Hello world @ home')->slugCamel()->value);
    }

    public function test_remove_whitespace()
    {
        $this->assertSame('abc', StringVo::from(" a\tb\nc ")->removeWhitespace()->value);
    }

    public function test_only_alphanumeric_transliterates_and_keeps_spaces()
    {
        $this->assertSame('Cancion nino 1', StringVo::from('¡Canción niño #1!')->onlyAlphanumeric()->value);
    }

    public function test_transformations_of_null_return_the_same_instance()
    {
        $vo = StringNullVo::from(null);

        $this->assertSame($vo, $vo->upper());
    }
}
