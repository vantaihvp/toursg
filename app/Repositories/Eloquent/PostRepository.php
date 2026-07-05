<?php

namespace App\Repositories\Eloquent;

use App\Models\Post;
use App\Repositories\Contracts\PostRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class PostRepository implements PostRepositoryInterface
{
    public function paginate(array $filters = [], int $perPage = 10, bool $onlyPublished = true): LengthAwarePaginator
    {
        return Post::query()
            ->with('author')
            ->when($onlyPublished, fn ($q) => $q->published())
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where('title', 'like', "%{$s}%"))
            ->when($filters['category'] ?? null, fn ($q, $c) => $q->where('category', $c))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->latest($onlyPublished ? 'published_at' : 'created_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findOrFail(int $id): Post
    {
        return Post::query()->with('author')->findOrFail($id);
    }

    public function findPublishedBySlugOrFail(string $slug): Post
    {
        return Post::query()->with('author')->published()->where('slug', $slug)->firstOrFail();
    }

    public function create(array $attributes): Post
    {
        return Post::query()->create($attributes);
    }

    public function update(Post $post, array $attributes): Post
    {
        $post->update($attributes);

        return $post->refresh();
    }

    public function delete(Post $post): void
    {
        $post->delete();
    }

    public function uniqueSlug(string $base, ?int $ignoreId = null): string
    {
        $slug = Str::slug($base) ?: 'post';
        $original = $slug;
        $i = 2;

        while (
            Post::query()->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$original}-{$i}";
            $i++;
        }

        return $slug;
    }
}
