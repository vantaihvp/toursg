<?php

namespace App\Repositories\Contracts;

use App\Models\Tour;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Repository abstraction for tours. Controllers/services depend on this
 * contract, not on Eloquent — so the persistence layer can be swapped
 * (cache, external API, another ORM) without touching business code.
 */
interface TourRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = [], int $perPage = 12): LengthAwarePaginator;

    public function findOrFail(int $id): Tour;

    public function findBySlugOrFail(string $slug): Tour;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Tour;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Tour $tour, array $attributes): Tour;

    public function delete(Tour $tour): void;

    /**
     * Build a URL-safe slug that is unique across tours.
     */
    public function uniqueSlug(string $base, ?int $ignoreId = null): string;
}
