<?php

namespace App\Http\Controllers\Api;

use App\DataTransferObjects\SlideData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Slide\StoreSlideRequest;
use App\Http\Requests\Slide\UpdateSlideRequest;
use App\Http\Resources\SlideResource;
use App\Models\Slide;
use App\Services\SlideService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Hero slides shown in the home-page slideshow. Public reads return only
 * active slides; a content manager can list all (incl. hidden) with ?all=1.
 */
class SlideController extends Controller
{
    /** Cache key for the public (active) list. */
    private const CACHE_KEY = 'slides:public';

    public function __construct(
        private readonly SlideService $slides,
    ) {}

    public function index(Request $request): AnonymousResourceCollection|JsonResponse
    {
        $wantsAll = $request->boolean('all') && ($request->user()?->role->canManageContent() ?? false);

        if ($wantsAll) {
            return SlideResource::collection($this->slides->list(onlyActive: false));
        }

        // Cached until data changes (CMS write forgets it; admin can flush).
        $data = Cache::rememberForever(self::CACHE_KEY, fn () => SlideResource::collection($this->slides->list())->resolve()
        );

        return response()->json(['data' => $data]);
    }

    public function store(StoreSlideRequest $request): JsonResponse
    {
        $attributes = SlideData::fromArray($request->validated())->toAttributes();
        $attributes['image'] = $request->file('file')->store('slides', 'public');

        $slide = $this->slides->create($attributes);
        Cache::forget(self::CACHE_KEY);

        return (new SlideResource($slide))->response()->setStatusCode(201);
    }

    public function update(UpdateSlideRequest $request, Slide $slide): SlideResource
    {
        $attributes = SlideData::fromArray($request->validated())->toAttributes();

        if ($request->hasFile('file')) {
            if ($slide->image) {
                Storage::disk('public')->delete($slide->image);
            }
            $attributes['image'] = $request->file('file')->store('slides', 'public');
        }

        $updated = new SlideResource($this->slides->update($slide, $attributes));
        Cache::forget(self::CACHE_KEY);

        return $updated;
    }

    public function destroy(Slide $slide): JsonResponse
    {
        $this->authorize('delete', $slide);

        if ($slide->image) {
            Storage::disk('public')->delete($slide->image);
        }
        $this->slides->delete($slide);
        Cache::forget(self::CACHE_KEY);

        return response()->json(status: 204);
    }
}
