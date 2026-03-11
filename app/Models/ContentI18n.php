<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

class ContentI18n extends Model
{
    use HasFactory, HasSlug;

    protected $table = 'content_i18n';

    protected $fillable = [
        'content_id',
        'locale',
        'slug',
        'title',
        'excerpt',
        'body',
        'body_format',
        'seo_title',
        'seo_description',
        'seo_image',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('title')
            ->saveSlugsTo('slug')
            ->slugsShouldBeNoLongerThan(100);
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published')
            ->where(function ($q) {
                $q->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    public function scopeLocale($query, string $locale)
    {
        return $query->where('locale', strtolower($locale));
    }

    public function isPublished(): bool
    {
        return $this->status === 'published' 
            && ($this->published_at === null || $this->published_at <= now());
    }

    public function getUrl(): string
    {
        $type = $this->content->type;
        $routeName = match ($type) {
            'post' => 'blog.show',
            'portfolio' => 'portfolio.show',
            'page' => 'page.show',
            default => 'blog.show',
        };

        return route($routeName, [
            'locale' => $this->locale,
            'slug' => $this->slug,
        ]);
    }

    public function getSeoTitle(): string
    {
        return $this->seo_title ?: $this->title;
    }

    public function getSeoDescription(): string
    {
        if ($this->seo_description) {
            return $this->seo_description;
        }

        if ($this->excerpt) {
            return strip_tags($this->excerpt);
        }

        return mb_substr(strip_tags($this->body ?? ''), 0, 160);
    }
}
