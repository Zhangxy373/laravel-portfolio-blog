<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MediaAsset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MediaController extends Controller
{
    public function getSignedUrl(Request $request, string $uuid): JsonResponse
    {
        $variant = (string) $request->query('variant', 'preview');
        $expires = min(max((int) $request->query('expires', 30), 5), 240);

        $media = MediaAsset::query()
            ->with('variants')
            ->where('uuid', $uuid)
            ->firstOrFail();

        $signedUrl = $media->getSignedUrl($variant, $expires);

        if (!$signedUrl) {
            return response()->json([
                'message' => 'Variant not found.',
            ], 404);
        }

        return response()->json([
            'uuid' => $media->uuid,
            'variant' => $variant,
            'signed_url' => $signedUrl,
            'expires_in_minutes' => $expires,
        ]);
    }
}

