<?php

namespace App\Http\Controllers\Api;

use App\DataTransferObjects\MomentData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Moment\StoreMomentRequest;
use App\Http\Requests\Moment\UpdateMomentRequest;
use App\Http\Resources\MomentResource;
use App\Models\Moment;
use App\Services\MomentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Scrapbook moments shown on the public home page. Public reads return only
 * active moments; a content manager can list all (incl. hidden) with ?all=1.
 */
class MomentController extends Controller
{
    /** Cache key for the public (active) list. */
    private const CACHE_KEY = 'moments:public';

    public function __construct(
        private readonly MomentService $moments,
    ) {}

    public function index(Request $request): AnonymousResourceCollection|JsonResponse
    {
        $wantsAll = $request->boolean('all') && ($request->user()?->role->canManageContent() ?? false);

        // Admin list (may include hidden) is never cached.
        if ($wantsAll) {
            return MomentResource::collection($this->moments->list(onlyActive: false));
        }

        // Public list is cached; invalidated on any write below.
        // Cached until data changes: every CMS write forgets this key, and the
        // admin can flush it manually. No TTL — data rarely changes.
        $data = Cache::rememberForever(self::CACHE_KEY, fn () => MomentResource::collection($this->moments->list())->resolve()
        );

        return response()->json(['data' => $data]);
    }

    public function store(StoreMomentRequest $request): JsonResponse
    {
        $attributes = MomentData::fromArray($request->validated())->toAttributes();
        $attributes['image'] = $request->file('file')->store('moments', 'public');

        $moment = $this->moments->create($attributes);
        Cache::forget(self::CACHE_KEY);

        return (new MomentResource($moment))->response()->setStatusCode(201);
    }

    public function update(UpdateMomentRequest $request, Moment $moment): MomentResource
    {
        $attributes = MomentData::fromArray($request->validated())->toAttributes();

        if ($request->hasFile('file')) {
            if ($moment->image) {
                Storage::disk('public')->delete($moment->image);
            }
            $attributes['image'] = $request->file('file')->store('moments', 'public');
        }

        $updated = new MomentResource($this->moments->update($moment, $attributes));
        Cache::forget(self::CACHE_KEY);

        return $updated;
    }

    public function destroy(Moment $moment): JsonResponse
    {
        $this->authorize('delete', $moment);

        if ($moment->image) {
            Storage::disk('public')->delete($moment->image);
        }
        $this->moments->delete($moment);
        Cache::forget(self::CACHE_KEY);

        return response()->json(status: 204);
    }
}
