<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Tests\Unit\Features\Auth\Domain\Support;

use PHPUnit\Framework\TestCase;
use Thehouseofel\Kalion\Features\Auth\Domain\Support\AbilityParser;

class AbilityParserTest extends TestCase
{
    private const STRING_SYNTAX = 'admin_tags:1,2,3;4,5,6;aaaa;1|see_post_detail:7,8,9|filter_posts';
    private const ARRAY_SYNTAX_ABILITIES = 'admin_tags|see_post_detail|filter_posts';
    private const ARRAY_SYNTAX_PARAMS = [[[1, 2, 3], [4, 5, 6], 'aaaa', 1], [7, 8, 9]];

    private const EXPECTED = [
        'admin_tags'      => [[1, 2, 3], [4, 5, 6], 'aaaa', 1],
        'see_post_detail' => [[7, 8, 9]],
        'filter_posts'    => [],
    ];

    public function test_parses_params_from_string_syntax(): void
    {
        $result = (new AbilityParser())->parse(self::STRING_SYNTAX, [])->toArray();

        $this->assertEquals(self::EXPECTED, $result);
    }

    public function test_parses_params_from_array_syntax(): void
    {
        $result = (new AbilityParser())->parse(self::ARRAY_SYNTAX_ABILITIES, self::ARRAY_SYNTAX_PARAMS)->toArray();

        $this->assertEquals(self::EXPECTED, $result);
    }

    public function test_string_and_array_syntax_are_equivalent(): void
    {
        $parser = new AbilityParser();

        $this->assertEquals(
            $parser->parse(self::STRING_SYNTAX, [])->toArray(),
            $parser->parse(self::ARRAY_SYNTAX_ABILITIES, self::ARRAY_SYNTAX_PARAMS)->toArray(),
        );
    }

    public function test_parses_array_of_abilities_without_params(): void
    {
        $result = (new AbilityParser())->parse(['admin_tags', 'filter_posts'], [])->toArray();

        $this->assertEquals(['admin_tags' => [], 'filter_posts' => []], $result);
    }
}
