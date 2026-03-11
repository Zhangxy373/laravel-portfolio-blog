<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class MediaAsset extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'type',
        'original_name',
        'mime_type',
        'size',
        'storage_key_original',
        'disk',
        'status',
        'error_message',
        'retry_count',
        'fingerprint',
        'metadata',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'size' => 'integer',
            'retry_count' => 'integer',
        ];
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(MediaVariant::class);
    }

    public function contents(): BelongsToMany
    {
        return $this->belongsToMany(Content::class, 'content_media')
            ->withPivot(['collection', 'sort_order', 'meta'])
            ->withTimestamps();
    }

    public function accessLogs(): HasMany
    {
        return $this->hasMany(MediaAccessLog::class);
    }

    public function getVariant(string $variantType): ?MediaVariant
    {
        return $this->variants->firstWhere('variant_type', $variantType);
    }

    public function hasVariant(string $variantType): bool
    {
        return $this->variants->contains('variant_type', $variantType);
    }

    public function getSignedUrl(string $variantType = 'preview', int $expiryMinutes = null): ?string
    {
        $expiryMinutes = $expiryMinutes ?? config('media.signed_url.expiry_minutes', 30);
        $variant = $this->getVariant($variantType);
        
        if (!$variant) {
            return null;
        }

        return URL::temporarySignedRoute(
            'media.serve',
            now()->addMinutes($expiryMinutes),
            [
                'uuid' => $this->uuid,
                'variant' => $variantType,
            ]
        );
    }

    public function getPreviewUrl(int $expiryMinutes = null): ?string
    {
        return $this->getSignedUrl('preview', $expiryMinutes);
    }

    public function getThumbnailUrl(int $expiryMinutes = null): ?string
    {
        return $this->getSignedUrl('thumb', $expiryMinutes);
    }

    public function getFirstAvailableVariant(array $variantTypes): ?MediaVariant
    {
        foreach ($variantTypes as $variantType) {
            $variant = $this->getVariant($variantType);

            if ($variant) {
                return $variant;
            }
        }

        return $this->variants->first();
    }

    public function getFirstAvailableSignedUrl(array $variantTypes, int $expiryMinutes = null): ?string
    {
        $variant = $this->getFirstAvailableVariant($variantTypes);

        return $variant
            ? $this->getSignedUrl($variant->variant_type, $expiryMinutes)
            : null;
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeProcessing($query)
    {
        return $query->where('status', 'processing');
    }

    public function scopeSucceeded($query)
    {
        return $query->where('status', 'succeeded');
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function markAsProcessing(): void
    {
        $this->update(['status' => 'processing']);
    }

    public function markAsSucceeded(): void
    {
        $this->update([
            'status' => 'succeeded',
            'error_message' => null,
        ]);
    }

    public function markAsFailed(string $errorMessage): void
    {
        $this->update([
            'status' => 'failed',
            'error_message' => $errorMessage,
            'retry_count' => $this->retry_count + 1,
        ]);
    }

    public function canRetry(): bool
    {
        $maxRetries = config('media.processing.max_retries', 3);
        return $this->retry_count < $maxRetries;
    }

    public function resetForRetry(): void
    {
        $this->update([
            'status' => 'pending',
            'error_message' => null,
        ]);
    }

    public function isImage(): bool
    {
        return $this->type === 'image';
    }

    public function isVideo(): bool
    {
        return $this->type === 'video';
    }

    public function isDocument(): bool
    {
        return $this->type === 'document';
    }

    public function getOriginalPath(): string
    {
        return Storage::disk($this->disk)->path($this->storage_key_original);
    }

    public function isReferenced(): bool
    {
        return $this->contents()->exists();
    }
}
