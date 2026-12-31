<?php

namespace App\Http\Controllers;

use App\Models\Deliverable;
use Illuminate\Support\Facades\Gate;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class DeliverableFileController extends Controller
{
    /** A file of the deliverable itself or of one of its versions. */
    public function show(Deliverable $deliverable, string $file)
    {
        Gate::authorize('download', $deliverable);

        $media = Media::where('uuid', $file)->where(fn ($query) => $query
            ->where(fn ($own) => $own->where('model_type', $deliverable->getMorphClass())->where('model_id', $deliverable->id))
            ->orWhere(fn ($version) => $version->where('model_type', 'deliverable_version')
                ->whereIn('model_id', $deliverable->versions()->select('id'))))
            ->firstOrFail();

        return $media->toResponse(request());
    }
}
