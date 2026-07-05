<?php

namespace App\Http\Controllers\Api;

use App\DataTransferObjects\TourData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tour\StoreTourRequest;
use App\Http\Requests\Tour\UpdateTourRequest;
use App\Http\Resources\TourResource;
use App\Models\Tour;
use App\Services\TourService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Thin RESTful controller for tours. Authorisation is enforced by TourPolicy
 * (auto-mapped via authorizeResource); orchestration lives in TourService.
 */
class TourController extends Controller
{
    public function __construct(
        private readonly TourService $tours,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $tours = $this->tours->list(
            filters: $request->only('search', 'min_days'),
            perPage: (int) $request->integer('per_page', 12),
        );

        return TourResource::collection($tours);
    }

    public function store(StoreTourRequest $request): JsonResponse
    {
        $tour = $this->tours->create(TourData::fromArray($request->validated()));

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
    public function showBySlug(string $slug): TourResource
    {
        return new TourResource($this->tours->findBySlug($slug));
    }

    public function update(UpdateTourRequest $request, Tour $tour): TourResource
    {
        $this->authorize('update', $tour);

        $tour = $this->tours->update($tour, TourData::fromArray($request->validated()));

        return new TourResource($tour);
    }

    public function destroy(Tour $tour): JsonResponse
    {
        $this->authorize('delete', $tour);

        $this->tours->delete($tour);

        return response()->json(status: 204);
    }
}
