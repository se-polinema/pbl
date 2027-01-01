<?php

namespace App\Support\Media;

use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\DefaultPathGenerator;

/** Stores files under media.uuid, so that no path or URL carries the sequential media.id. */
class UuidPathGenerator extends DefaultPathGenerator
{
    protected function getBasePath(Media $media): string
    {
        $prefix = config('media-library.prefix', '');

        return ($prefix === '' ? '' : $prefix.'/').$media->uuid;
    }
}
