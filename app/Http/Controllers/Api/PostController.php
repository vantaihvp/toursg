<?php

namespace App\Http\Controllers\Api;

use App\DataTransferObjects\PostData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Post\StorePostRequest;
use App\Http\Requests\Post\UpdatePostRequest;
use App\Http\Resources\PostResource;
use App\Models\Post;
use App\Services\PostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;

/**
 * Thin RESTful controller for blog posts. Public reads show published posts;
 * an authenticated content manager can list all (incl. drafts) with ?all=1.
 */
class PostController extends Controller
{
    public function __construct(
        private readonly PostService $posts,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $wantsAll = $request->boolean('all') && ($request->user()?->role->canManageContent() ?? false);

        $posts = $this->posts->list(
            filters: $request->only('search', 'category', 'status'),
            perPage: (int) $request->integer('per_page', $wantsAll ? 20 : 9),
            onlyPublished: ! $wantsAll,
        );

        $collection = PostResource::collection($posts);

        // Global status counts for the CMS filter tabs.
        if ($wantsAll) {
            $collection->additional(['counts' => [
                'all' => Post::query()->count(),
                'published' => Post::query()->where('status', 'published')->count(),
                'draft' => Post::query()->where('status', 'draft')->count(),
            ]]);
        }

        return $collection;
    }

    public function showBySlug(string $slug): PostResource
    {
        return new PostResource($this->posts->findPublishedBySlug($slug));
    }

    public function show(Post $post): PostResource
    {
        $this->authorize('update', $post); // editing context

        return new PostResource($post->load('author'));
    }

    public function store(StorePostRequest $request): JsonResponse
    {
        $post = $this->posts->create(PostData::fromArray($request->validated()), $request->user()->id);

        return (new PostResource($post->load('author')))->response()->setStatusCode(201);
    }

    public function update(UpdatePostRequest $request, Post $post): PostResource
    {
        $this->authorize('update', $post);

        $post = $this->posts->update($post, PostData::fromArray($request->validated()));

        return new PostResource($post->load('author'));
    }

    public function destroy(Post $post): JsonResponse
    {
        $this->authorize('delete', $post);

        if ($post->image) {
            Storage::disk('public')->delete($post->image);
        }
        $this->posts->delete($post);

        return response()->json(status: 204);
    }

    /**
     * Upload / replace the featured image.
     */
    public function uploadImage(Request $request, Post $post): PostResource
    {
        $this->authorize('update', $post);
        $request->validate([
            'file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);

        if ($post->image) {
            Storage::disk('public')->delete($post->image);
        }
        $post->update(['image' => $request->file('file')->store("posts/{$post->id}", 'public')]);

        return new PostResource($post->load('author'));
    }

    public function destroyImage(Post $post): JsonResponse
    {
        $this->authorize('update', $post);

        if ($post->image) {
            Storage::disk('public')->delete($post->image);
            $post->update(['image' => null]);
        }

        return response()->json(status: 204);
    }
}
