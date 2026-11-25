<?php

namespace App\Services\ContentStudio\Render;

use App\Models\ContentStudio\ContentItem;
use App\Services\ContentStudio\Contracts\RenderOutput;
use App\Services\ContentStudio\Video\VideoProducer;

/** Picks the render store that matches an item's content type. */
final class RenderOutputs
{
    public const VIDEO = 'video';

    public function for(ContentItem $item): RenderOutput
    {
        return $item->content_type === self::VIDEO ? app(VideoProducer::class) : app(CarouselProducer::class);
    }
}
