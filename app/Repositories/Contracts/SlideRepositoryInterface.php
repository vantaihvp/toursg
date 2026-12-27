<?php

namespace App\Repositories\Contracts;

use App\Models\Slide;
use Illuminate\Database\Eloquent\Collection;

interface SlideRepositoryInterface
{
    /**
     * @return Collection<int, Slide>
     */
    public function all(bool $onlyActive = true): Collection;

    public function findOrFail(int $id): Slide;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Slide;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Slide $slide, array $attributes): Slide;

    public function delete(Slide $slide): void;
}
