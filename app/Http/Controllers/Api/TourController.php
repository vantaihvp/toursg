<?php

namespace App\Http\Controllers\Api;

use App\DataTransferObjects\TourData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tour\StoreTourRequest;
use App\Http\Requests\Tour\UpdateTourRequest;
use App\Http\Resources\TourResource;
use App\Models\Tour;
use App\Services\TourService;
use App\Support\ApiCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;

/**
 * Thin RESTful controller for tours. Authorisation is enforced by TourPolicy
 * (auto-mapped via authorizeResource); orchestration lives in TourService.
 */
class TourController extends Controller
{
    public function __construct(
        private readonly TourService $tours,
    ) {}

    public function index(Request $request): JsonResponse
    {
        // Version-stamped key so any tour write invalidates every variant; a 7-day
        // TTL keeps orphaned (old-version) cache files from piling up.
        $key = 'tours:list:'.ApiCache::toursVersion().':'.md5((string) $request->getQueryString());

        $payload = Cache::remember($key, now()->addDays(7), function () use ($request) {
            $tours = $this->tours->list(
                filters: $request->only('search', 'min_days'),
                perPage: (int) $request->integer('per_page', 12),
            );

            return TourResource::collection($tours)->response($request)->getData(true);
        });

        return response()->json($payload);
    }

    public function store(StoreTourRequest $request): JsonResponse
    {
        $tour = $this->tours->create(TourData::fromArray($request->validated()));
        ApiCache::bumpTours();

        return (new TourResource($tour))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Tour $tour): TourResource
    {
        return new TourResource($tour->load('images'));
    }

    /**
     * Public lookup by SEO slug (used by the public tour detail page).
     */
    public function showBySlug(Request $request, string $slug): JsonResponse
    {
        $key = 'tours:slug:'.ApiCache::toursVersion().':'.$slug;

        $payload = Cache::remember($key, now()->addDays(7), fn () => (new TourResource($this->tours->findBySlug($slug)))->response($request)->getData(true)
        );

        return response()->json($payload);
    }

    public function update(UpdateTourRequest $request, Tour $tour): TourResource
    {
        $this->authorize('update', $tour);

        $tour = $this->tours->update($tour, TourData::fromArray($request->validated()));
        ApiCache::bumpTours();

        return new TourResource($tour);
    }

    public function destroy(Tour $tour): JsonResponse
    {
        $this->authorize('delete', $tour);

        $this->tours->delete($tour);
        ApiCache::bumpTours();

        return response()->json(status: 204);
    }
}
