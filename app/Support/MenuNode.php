<?php

namespace App\Support;

use App\Enums\ButtonStyle;
use Illuminate\Support\Collection;

/**
 * One entry of a built menu tree (see SiteMenu::tree()).
 */
final readonly class MenuNode
{
    public ?string $description;

    /**
     * An empty description is kept as null.
     *
     * @param  Collection<int, MenuNode>  $children
     */
    public function __construct(
        public string $label,
        public ?string $url,
        public bool $isButton,
        public ?ButtonStyle $buttonStyle,
        ?string $description,
        public Collection $children,
    ) {
        $this->description = filled($description) ? $description : null;
    }

    /**
     * Whether the entry's own url is the given path (leading and trailing slashes do not matter).
     */
    public function isCurrent(string $path): bool
    {
        return $this->url !== null && self::normalize($this->url) === self::normalize($path);
    }

    /**
     * Whether the entry or any entry below it is the given path (parent highlighting).
     */
    public function containsCurrent(string $path): bool
    {
        return $this->isCurrent($path)
            || $this->children->contains(fn (MenuNode $child): bool => $child->containsCurrent($path));
    }

    private static function normalize(string $path): string
    {
        $path = (preg_split('/[?#]/', trim($path), 2) ?: [''])[0];

        return trim($path, '/');
    }
}
