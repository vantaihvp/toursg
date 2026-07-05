<?php

namespace App\Http\Resources;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * @mixin Post
 */
class PostResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $words = str_word_count(strip_tags((string) $this->content));

        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'excerpt' => $this->excerpt ?: Str::limit(strip_tags((string) $this->content), 160),
            'content' => $this->content,
            'image' => $this->image,
            'image_url' => $this->imageUrl(),
            'category' => $this->category,
            'tags' => $this->tags ?? [],
            'status' => $this->status,
            'published_at' => $this->published_at?->toIso8601String(),
            'published_label' => $this->published_at?->translatedFormat('d M, Y'),
            'reading_time' => max(1, (int) ceil($words / 200)),
            'author' => $this->whenLoaded('author', fn () => [
                'name' => $this->author?->name,
            ]),

            // SEO
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'focus_keyword' => $this->focus_keyword,
            'noindex' => $this->noindex,
            'url' => url('/blog/'.$this->slug),

            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
