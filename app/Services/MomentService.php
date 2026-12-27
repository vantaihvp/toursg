<?php

namespace App\Services;

use App\Models\Moment;
use App\Repositories\Contracts\MomentRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Business logic for scrapbook moments (home-page photo strip).
 */
class MomentService
{
    public function __construct(
        private readonly MomentRepositoryInterface $moments,
    ) {}

    /**
     * @return Collection<int, Moment>
     */
    public function list(bool $onlyActive = true): Collection
    {
        return $this->moments->all($onlyActive);
    }

    public function find(int $id): Moment
    {
        return $this->moments->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Moment
    {
        return $this->moments->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Moment $moment, array $attributes): Moment
    {
        return $this->moments->update($moment, $attributes);
    }

    public function delete(Moment $moment): void
    {
        $this->moments->delete($moment);
    }
}
