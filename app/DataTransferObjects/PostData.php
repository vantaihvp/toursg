<?php

namespace App\DataTransferObjects;

use Illuminate\Support\Carbon;

/**
 * Immutable DTO carrying validated blog-post input into the service layer.
 */
final readonly class PostData
{
    /**
     * @param  array<int, string>  $tags
     */
    public function __construct(
        public string $title,
        public ?string $slug,
        public ?string $excerpt,
        public ?string $content,
        public ?string $category,
        public array $tags,
        public string $status,
        public ?string $publishedAt,
        public ?string $metaTitle,
        public ?string $metaDescription,
        public ?string $focusKeyword,
        public bool $noindex,
    ) {}

    /**
     * @param  array<string, mixed>  $v
     */
    public static function fromArray(array $v): self
    {
        return new self(
            title: $v['title'],
            slug: $v['slug'] ?? null,
            excerpt: $v['excerpt'] ?? null,
            content: $v['content'] ?? null,
            category: $v['category'] ?? null,
            tags: array_values(array_filter($v['tags'] ?? [])),
            status: $v['status'] ?? 'draft',
            publishedAt: $v['published_at'] ?? null,
            metaTitle: $v['meta_title'] ?? null,
            metaDescription: $v['meta_description'] ?? null,
            focusKeyword: $v['focus_keyword'] ?? null,
            noindex: (bool) ($v['noindex'] ?? false),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        // A published post without an explicit date gets "now".
        $publishedAt = $this->publishedAt ? Carbon::parse($this->publishedAt) : null;
        if ($this->status === 'published' && ! $publishedAt) {
            $publishedAt = now();
        }

        return [
            'title' => $this->title,
            'excerpt' => $this->excerpt,
            'content' => $this->content,
            'category' => $this->category,
            'tags' => $this->tags,
            'status' => $this->status,
            'published_at' => $publishedAt,
            'meta_title' => $this->metaTitle,
            'meta_description' => $this->metaDescription,
            'focus_keyword' => $this->focusKeyword,
            'noindex' => $this->noindex,
        ];
    }
}
