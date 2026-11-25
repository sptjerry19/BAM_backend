<?php

namespace App\Services\ContentStudio\Contracts;

use App\Models\ContentStudio\ContentItem;

/**
 * Where the rendered files of an item live. Versions are immutable, and a manifest
 * (written last) is what says a version is complete.
 */
interface RenderOutput
{
    public function disk(): string;

    public function directory(ContentItem $item, int $version): string;

    public function manifestPath(ContentItem $item, int $version): string;

    public function currentVersion(ContentItem $item): int;

    /** @return array<string, mixed>|null the manifest if it is complete and still valid */
    public function readManifest(ContentItem $item, int $version): ?array;
}
