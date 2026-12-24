<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/** A blog post, written in Admin > Blog. */
class Post extends Model
{
    protected $fillable = ['slug', 'title', 'answer', 'body', 'art', 'author', 'category_id', 'meta_title', 'meta_description', 'is_published', 'published_at'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'published_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** Newest first. A post with a later date waits for that day. */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)->where('published_at', '<=', now())->latest('published_at')->latest('id');
    }

    public function isVisible(): bool
    {
        return $this->is_published && $this->published_at?->isPast();
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }

    public function summary(int $length = 160): string
    {
        return Str::limit($this->meta_description ?: $this->answer ?: strip_tags((string) $this->html()), $length);
    }

    /** Markdown with raw HTML removed and unsafe links dropped. */
    public function html(): HtmlString
    {
        return new HtmlString(Str::markdown($this->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]));
    }
}
