<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MediaAccessLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'media_asset_id',
        'variant_type',
        'user_id',
        'ip_address',
        'user_agent',
        'referer',
        'signature_hash',
        'access_granted',
        'denial_reason',
    ];

    protected function casts(): array
    {
        return [
            'access_granted' => 'boolean',
        ];
    }

    public function mediaAsset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function logAccess(
        MediaAsset $asset,
        string $variantType,
        bool $granted,
        ?string $denialReason = null,
        ?string $signatureHash = null
    ): self {
        $user = auth()->user();
        $request = request();

        return self::create([
            'media_asset_id' => $asset->id,
            'variant_type' => $variantType,
            'user_id' => $user?->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'referer' => $request->header('Referer'),
            'signature_hash' => $signatureHash,
            'access_granted' => $granted,
            'denial_reason' => $denialReason,
        ]);
    }

    public function scopeGranted($query)
    {
        return $query->where('access_granted', true);
    }

    public function scopeDenied($query)
    {
        return $query->where('access_granted', false);
    }

    public function scopeForAsset($query, int $assetId)
    {
        return $query->where('media_asset_id', $assetId);
    }

    public function scopeRecent($query, int $hours = 24)
    {
        return $query->where('created_at', '>=', now()->subHours($hours));
    }
}
