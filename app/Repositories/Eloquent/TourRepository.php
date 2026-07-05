<?php

namespace App\Repositories\Eloquent;

use App\Models\Tour;
use App\Repositories\Contracts\TourRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

/**
 * Eloquent implementation of the tour repository contract.
 */
class TourRepository implements TourRepositoryInterface
{
    public function paginate(array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        return Tour::query()
            ->with('images')
            ->when(
                $filters['search'] ?? null,
                fn ($query, string $search) => $query->where('name', 'like', "%{$search}%")
            )
            ->when(
                $filters['min_days'] ?? null,
                fn ($query, int $days) => $query->where('duration_days', '>=', $days)
            )
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findOrFail(int $id): Tour
    {
        return Tour::query()->with('images')->findOrFail($id);
    }

    public function findBySlugOrFail(string $slug): Tour
    {
        return Tour::query()->with('images')->where('slug', $slug)->firstOrFail();
    }

    public function create(array $attributes): Tour
    {
        return Tour::query()->create($attributes);
    }

    public function update(Tour $tour, array $attributes): Tour
    {
        $tour->update($attributes);

        return $tour->refresh();
    }

    public function delete(Tour $tour): void
    {
        $tour->delete();
    }

    public function uniqueSlug(string $base, ?int $ignoreId = null): string
    {
        $slug = Str::slug($base) ?: 'tour';
        $original = $slug;
        $i = 2;

        while (
            Tour::query()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$original}-{$i}";
            $i++;
        }

        return $slug;
    }
}
