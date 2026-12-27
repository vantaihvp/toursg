<?php

namespace App\Repositories\Eloquent;

use App\Models\Slide;
use App\Repositories\Contracts\SlideRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class SlideRepository implements SlideRepositoryInterface
{
    public function all(bool $onlyActive = true): Collection
    {
        return Slide::query()
            ->when($onlyActive, fn ($q) => $q->active())
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function findOrFail(int $id): Slide
    {
        return Slide::query()->findOrFail($id);
    }

    public function create(array $attributes): Slide
    {
        return Slide::query()->create($attributes);
    }

    public function update(Slide $slide, array $attributes): Slide
    {
        $slide->update($attributes);

        return $slide->refresh();
    }

    public function delete(Slide $slide): void
    {
        $slide->delete();
    }
}
