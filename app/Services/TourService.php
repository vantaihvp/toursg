<?php

namespace App\Services;

use App\DataTransferObjects\TourData;
use App\Models\Tour;
use App\Repositories\Contracts\TourRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Business logic for tours. Sits between controllers and the repository so
 * controllers stay thin and orchestration/rules live in one testable place.
 */
class TourService
{
    public function __construct(
        private readonly TourRepositoryInterface $tours,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function list(array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        return $this->tours->paginate($filters, $perPage);
    }

    public function find(int $id): Tour
    {
        return $this->tours->findOrFail($id);
    }

    public function findBySlug(string $slug): Tour
    {
        return $this->tours->findBySlugOrFail($slug);
    }

    public function create(TourData $data): Tour
    {
        $attributes = $data->toAttributes();
        $attributes['slug'] = $this->tours->uniqueSlug($data->slug ?: $data->name);

        return $this->tours->create($attributes);
    }

    public function update(Tour $tour, TourData $data): Tour
    {
        $attributes = $data->toAttributes();
        $attributes['slug'] = $this->tours->uniqueSlug($data->slug ?: $data->name, $tour->id);

        return $this->tours->update($tour, $attributes);
    }

    public function delete(Tour $tour): void
    {
        $this->tours->delete($tour);
    }
}
