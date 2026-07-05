<?php

namespace App\Services;

use App\DataTransferObjects\PostData;
use App\Models\Post;
use App\Repositories\Contracts\PostRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Business logic for blog posts.
 */
class PostService
{
    public function __construct(
        private readonly PostRepositoryInterface $posts,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function list(array $filters = [], int $perPage = 10, bool $onlyPublished = true): LengthAwarePaginator
    {
        return $this->posts->paginate($filters, $perPage, $onlyPublished);
    }

    public function find(int $id): Post
    {
        return $this->posts->findOrFail($id);
    }

    public function findPublishedBySlug(string $slug): Post
    {
        return $this->posts->findPublishedBySlugOrFail($slug);
    }

    public function create(PostData $data, ?int $authorId = null): Post
    {
        $attributes = $data->toAttributes();
        $attributes['slug'] = $this->posts->uniqueSlug($data->slug ?: $data->title);
        $attributes['user_id'] = $authorId;

        return $this->posts->create($attributes);
    }

    public function update(Post $post, PostData $data): Post
    {
        $attributes = $data->toAttributes();
        $attributes['slug'] = $this->posts->uniqueSlug($data->slug ?: $data->title, $post->id);

        return $this->posts->update($post, $attributes);
    }

    public function delete(Post $post): void
    {
        $this->posts->delete($post);
    }
}
