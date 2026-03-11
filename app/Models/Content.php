<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Content extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'type',
        'visibility',
        'pinned',
        'featured',
        'author_id',
        'views_count',
        'likes_count',
        'comments_count',
    ];

    protected function casts(): array
    {
        return [
            'pinned' => 'boolean',
            'featured' => 'boolean',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(ContentI18n::class);
    }

    public function translation(string $locale = null): ?ContentI18n
    {
        $locale = $locale ?? app()->getLocale();
        return $this->translations->firstWhere('locale', strtolower($locale));
    }

    public function getTranslationOrFallback(string $locale = null): ?ContentI18n
    {
        $locale = $locale ?? app()->getLocale();
        $translation = $this->translation($locale);
        
        if (!$translation) {
            $defaultLocale = config('app.default_locale', 'zh-hans');
            $translation = $this->translation($defaultLocale);
        }
        
        return $translation;
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'content_category');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'content_tag');
    }

    public function series(): BelongsToMany
    {
        return $this->belongsToMany(Series::class, 'content_series')
            ->withPivot('order');
    }

    public function media(): BelongsToMany
    {
        return $this->belongsToMany(MediaAsset::class, 'content_media')
            ->withPivot(['collection', 'sort_order', 'meta'])
            ->withTimestamps()
            ->orderByPivot('sort_order');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function approvedComments(): HasMany
    {
        return $this->hasMany(Comment::class)->where('status', 'approved');
    }

    public function likes(): HasMany
    {
        return $this->hasMany(Like::class);
    }

    public function scopePublished($query)
    {
        return $query->whereHas('translations', function ($q) {
            $q->where('status', 'published')
                ->where(function ($q2) {
                    $q2->whereNull('published_at')
                        ->orWhere('published_at', '<=', now());
                });
        });
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function scopePublic($query)
    {
        return $query->where('visibility', 'public');
    }

    public function scopeFeatured($query)
    {
        return $query->where('featured', true);
    }

    public function scopePinned($query)
    {
        return $query->where('pinned', true);
    }

    public function scopeWithLocale($query, string $locale)
    {
        return $query->with(['translations' => function ($q) use ($locale) {
            $q->where('locale', strtolower($locale));
        }]);
    }

    public function isPublished(string $locale = null): bool
    {
        $translation = $this->translation($locale);
        if (!$translation) {
            return false;
        }
        
        return $translation->status === 'published' 
            && ($translation->published_at === null || $translation->published_at <= now());
    }

    public function hasTranslation(string $locale): bool
    {
        return $this->translations->contains('locale', strtolower($locale));
    }

    public function getCompletedLocales(): array
    {
        return $this->translations
            ->where('status', 'published')
            ->pluck('locale')
            ->toArray();
    }

    public function incrementViews(): void
    {
        $this->increment('views_count');
    }
}
