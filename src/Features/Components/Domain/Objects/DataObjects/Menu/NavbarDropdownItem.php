<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu;

final class NavbarDropdownItem extends MenuLink
{
    public const TYPE_LINK      = 'link';
    public const TYPE_SEPARATOR = 'separator';

    public readonly string $type;
    public readonly string $method;

    public function __construct(
        string         $type = self::TYPE_LINK,
        ?string        $code = null,
        ?string        $icon = null,
        ?string        $text = null,
        public ?string $time = null,
        ?string        $tooltip = null,
        ?string        $route = null,
        array          $routeParams = [],
        ?string        $url = null,
        bool           $newTab = false,
        string         $method = 'GET',
    )
    {
        $this->type   = self::ensureOneOf($type, [self::TYPE_LINK, self::TYPE_SEPARATOR], 'the navbar dropdown item "type"');
        $this->method = self::normalizeMethod($method);

        parent::__construct($code, $icon, $text, $tooltip, $route, $routeParams, $url, $newTab);
    }

    public function isSeparator(): bool
    {
        return $this->type === self::TYPE_SEPARATOR;
    }
}
