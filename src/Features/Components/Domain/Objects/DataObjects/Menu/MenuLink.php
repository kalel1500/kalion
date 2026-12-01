<?php

declare(strict_types=1);

namespace Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu;

use Illuminate\Support\Str;
use InvalidArgumentException;
use Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\Concerns\EnsuresItemTypes;

/**
 * Base class of every menu entry that can point to a route or to a URL.
 *
 * The constructor properties are the definition (the part that is cached). The rest of the
 * public properties ($href, $active) are filled in on each request when the menu is resolved.
 */
abstract class MenuLink
{
    use EnsuresItemTypes;

    public const METHODS = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'];

    /** Resolved URL of the link ("#" when it has no route or URL, or the route does not exist). */
    public string $href = '#';

    /** Whether the link points to the current page. */
    public bool $active = false;

    public function __construct(
        public ?string $code,
        public ?string $icon,
        public ?string $text,
        public ?string $tooltip,
        public ?string $route,
        public array   $routeParams,
        public ?string $url,
        public bool    $newTab = false,
    )
    {
        if (! is_null($route) && ! is_null($url)) {
            throw new InvalidArgumentException(sprintf(
                'The menu link "%s" cannot define both a "route" and a "url".',
                $this->getCode()
            ));
        }
    }

    /**
     * Identifier of the link. It is used for the HTML ids and as the key of KalionMenu::visibility().
     * If no code is defined, the slug of the text is used.
     */
    public function getCode(): string
    {
        return $this->code ?? Str::slug((string) $this->text);
    }

    public function hasLink(): bool
    {
        return ! is_null($this->route) || ! is_null($this->url);
    }

    protected static function normalizeMethod(string $method): string
    {
        return static::ensureOneOf(strtoupper($method), static::METHODS, 'the menu link "method"');
    }
}
