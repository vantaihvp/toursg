<?php

namespace App\Services;

use App\Models\Slide;
use App\Repositories\Contracts\SlideRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Business logic for hero slides (home-page slideshow).
 */
class SlideService
{
    public function __construct(
        private readonly SlideRepositoryInterface $slides,
    ) {}

    /**
     * @return Collection<int, Slide>
     */
    public function list(bool $onlyActive = true): Collection
    {
        return $this->slides->all($onlyActive);
    }

    public function find(int $id): Slide
    {
        return $this->slides->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Slide
    {
        return $this->slides->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Slide $slide, array $attributes): Slide
    {
        return $this->slides->update($slide, $attributes);
    }

    public function delete(Slide $slide): void
    {
        $this->slides->delete($slide);
    }
}
