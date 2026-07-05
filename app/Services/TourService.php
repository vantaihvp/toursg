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

    public function create(TourData $data): Tour
    {
        return $this->tours->create($data->toAttributes());
    }

    public function update(Tour $tour, TourData $data): Tour
    {
        return $this->tours->update($tour, $data->toAttributes());
    }

    public function delete(Tour $tour): void
    {
        $this->tours->delete($tour);
    }
}
