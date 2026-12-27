<?php

namespace App\Repositories\Eloquent;

use App\Models\Moment;
use App\Repositories\Contracts\MomentRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class MomentRepository implements MomentRepositoryInterface
{
    public function all(bool $onlyActive = true): Collection
    {
        return Moment::query()
            ->when($onlyActive, fn ($q) => $q->active())
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function findOrFail(int $id): Moment
    {
        return Moment::query()->findOrFail($id);
    }

    public function create(array $attributes): Moment
    {
        return Moment::query()->create($attributes);
    }

    public function update(Moment $moment, array $attributes): Moment
    {
        $moment->update($attributes);

        return $moment->refresh();
    }

    public function delete(Moment $moment): void
    {
        $moment->delete();
    }
}
