<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class MediaVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'media_asset_id',
        'variant_type',
        'storage_key',
        'disk',
        'mime_type',
        'size',
        'width',
        'height',
        'duration',
        'watermarked',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'watermarked' => 'boolean',
            'metadata' => 'array',
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'duration' => 'integer',
        ];
    }

    public function mediaAsset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class);
    }

    public function getPath(): string
    {
        return Storage::disk($this->disk)->path($this->storage_key);
    }

    public function getUrl(): string
    {
        return Storage::disk($this->disk)->url($this->storage_key);
    }

    public function exists(): bool
    {
        return Storage::disk($this->disk)->exists($this->storage_key);
    }

    public function getContents(): ?string
    {
        if (!$this->exists()) {
            return null;
        }
        return Storage::disk($this->disk)->get($this->storage_key);
    }

    public function delete(): bool
    {
        Storage::disk($this->disk)->delete($this->storage_key);
        return parent::delete();
    }
}
