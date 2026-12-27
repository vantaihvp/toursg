<?php

namespace App\Repositories\Contracts;

use App\Models\Moment;
use Illuminate\Database\Eloquent\Collection;

interface MomentRepositoryInterface
{
    /**
     * @return Collection<int, Moment>
     */
    public function all(bool $onlyActive = true): Collection;

    public function findOrFail(int $id): Moment;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Moment;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Moment $moment, array $attributes): Moment;

    public function delete(Moment $moment): void;
}
