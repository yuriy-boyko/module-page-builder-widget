<?php
declare(strict_types=1);

namespace MageOS\PageBuilderWidget\Model\Preview;

/**
 * The preview batch of the current storefront request (set by the render controller, read by the block that renders
 * it).
 */
class Batch
{
    /** @var array<string, string> */
    private array $directives = [];

    private string $marker = '';

    /**
     * @param array<string, string> $directives widget directives by preview id
     */
    public function set(array $directives, string $marker): void
    {
        $this->directives = $directives;
        $this->marker = $marker;
    }

    /**
     * @return array<string, string>
     */
    public function getDirectives(): array
    {
        return $this->directives;
    }

    public function getMarker(): string
    {
        return $this->marker;
    }
}
