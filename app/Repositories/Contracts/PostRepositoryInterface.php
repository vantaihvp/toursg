<?php

namespace App\Repositories\Contracts;

use App\Models\Post;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PostRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = [], int $perPage = 10, bool $onlyPublished = true): LengthAwarePaginator;

    public function findOrFail(int $id): Post;

    public function findPublishedBySlugOrFail(string $slug): Post;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Post;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Post $post, array $attributes): Post;

    public function delete(Post $post): void;

    public function uniqueSlug(string $base, ?int $ignoreId = null): string;
}
