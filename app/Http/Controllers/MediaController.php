<?php

namespace App\Http\Controllers;

use App\Models\MediaAccessLog;
use App\Models\MediaAsset;
use App\Models\MediaVariant;
use App\Models\SecurityEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    public function serve(Request $request, string $uuid, string $variant)
    {
        $asset = MediaAsset::where('uuid', $uuid)->firstOrFail();
        $mediaVariant = $asset->getVariant($variant);

        if (!$mediaVariant) {
            MediaAccessLog::logAccess($asset, $variant, false, 'Variant not found');
            abort(404, 'Variant not found');
        }

        if (!$mediaVariant->exists()) {
            MediaAccessLog::logAccess($asset, $variant, false, 'File not found');
            abort(404, 'File not found');
        }

        $this->ensureVariantCanBeServed($asset, $mediaVariant);

        MediaAccessLog::logAccess(
            $asset,
            $variant,
            true,
            null,
            hash('sha256', $request->fullUrl())
        );

        $disk = Storage::disk($mediaVariant->disk);
        $mimeType = $mediaVariant->mime_type ?? 'application/octet-stream';
        $headers = $this->buildSecureHeaders(
            $mimeType,
            $mediaVariant->size,
            $asset->original_name
        );

        return new StreamedResponse(function () use ($disk, $mediaVariant) {
            $stream = $disk->readStream($mediaVariant->storage_key);
            fpassthru($stream);
            fclose($stream);
        }, 200, $headers);
    }

    public function serveHls(Request $request, string $uuid, string $file)
    {
        $asset = MediaAsset::where('uuid', $uuid)->firstOrFail();

        if ($asset->type !== 'video') {
            abort(404);
        }

        $baseKey = dirname($asset->variants->first()?->storage_key ?? '');
        $hlsPath = $baseKey . '/hls/' . $file;
        $disk = Storage::disk(config('media.storage.variants_disk', 'media'));

        if (!$disk->exists($hlsPath)) {
            MediaAccessLog::logAccess($asset, 'hls', false, 'HLS file not found');
            abort(404);
        }

        if (!$this->canServePublicVariant('hls')) {
            MediaAccessLog::logAccess($asset, 'hls', false, 'HLS access denied');

            SecurityEvent::log(
                SecurityEvent::TYPE_UNAUTHORIZED_ACCESS,
                SecurityEvent::SEVERITY_WARNING,
                [
                    'url' => $request->fullUrl(),
                    'variant' => 'hls',
                    'media_asset_id' => $asset->id,
                ]
            );

            abort(403, 'HLS access denied');
        }

        $extension = pathinfo($file, PATHINFO_EXTENSION);
        $mimeType = match ($extension) {
            'm3u8' => 'application/vnd.apple.mpegurl',
            'ts' => 'video/MP2T',
            default => 'application/octet-stream',
        };

        MediaAccessLog::logAccess(
            $asset,
            'hls',
            true,
            null,
            hash('sha256', $request->fullUrl())
        );

        return new StreamedResponse(function () use ($disk, $hlsPath) {
            $stream = $disk->readStream($hlsPath);
            fpassthru($stream);
            fclose($stream);
        }, 200, $this->buildSecureHeaders($mimeType, $disk->size($hlsPath), basename($file)));
    }

    protected function ensureVariantCanBeServed(MediaAsset $asset, MediaVariant $mediaVariant): void
    {
        if (auth()->user()?->isEditor()) {
            return;
        }

        if (!$this->canServePublicVariant($mediaVariant->variant_type)) {
            MediaAccessLog::logAccess($asset, $mediaVariant->variant_type, false, 'Variant blocked');

            SecurityEvent::log(
                SecurityEvent::TYPE_UNAUTHORIZED_ACCESS,
                SecurityEvent::SEVERITY_WARNING,
                [
                    'url' => request()->fullUrl(),
                    'variant' => $mediaVariant->variant_type,
                    'media_asset_id' => $asset->id,
                ]
            );

            abort(403, 'Variant is not available for public delivery');
        }

        $allowedNonWatermarked = config('media.protection.non_watermarked_public_variants', ['thumb', 'hls']);

        if (!$mediaVariant->watermarked && !in_array($mediaVariant->variant_type, $allowedNonWatermarked, true)) {
            MediaAccessLog::logAccess($asset, $mediaVariant->variant_type, false, 'Unwatermarked variant blocked');

            SecurityEvent::log(
                SecurityEvent::TYPE_UNAUTHORIZED_ACCESS,
                SecurityEvent::SEVERITY_WARNING,
                [
                    'url' => request()->fullUrl(),
                    'variant' => $mediaVariant->variant_type,
                    'media_asset_id' => $asset->id,
                    'reason' => 'unwatermarked_variant',
                ]
            );

            abort(403, 'Unwatermarked media cannot be delivered publicly');
        }
    }

    protected function canServePublicVariant(string $variantType): bool
    {
        return in_array(
            $variantType,
            config('media.protection.public_variants', ['thumb', 'preview', 'medium', 'hd', 'pdf', 'hls']),
            true
        );
    }

    protected function buildSecureHeaders(string $mimeType, ?int $contentLength = null, ?string $filename = null): array
    {
        $safeFilename = $filename ? addcslashes($filename, "\"\\") : 'media';

        $headers = [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
            'Content-Disposition' => 'inline; filename="' . $safeFilename . '"',
            'Accept-Ranges' => 'none',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'same-origin',
            'Cross-Origin-Resource-Policy' => 'same-origin',
            'X-Robots-Tag' => 'noindex, nofollow, noimageindex, noarchive, nosnippet',
        ];

        if ($contentLength !== null) {
            $headers['Content-Length'] = (string) $contentLength;
        }

        return $headers;
    }
}
