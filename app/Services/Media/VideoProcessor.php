<?php

namespace App\Services\Media;

use App\Models\MediaAsset;
use App\Models\MediaVariant;
use Illuminate\Support\Facades\Storage;

class VideoProcessor
{
    protected WatermarkService $watermarkService;

    public function __construct(WatermarkService $watermarkService)
    {
        $this->watermarkService = $watermarkService;
    }

    public function process(MediaAsset $asset): void
    {
        $ffmpegPath = config('media.binaries.ffmpeg');
        $ffprobePath = config('media.binaries.ffprobe', dirname($ffmpegPath) . '/ffprobe');
        
        if (!$ffmpegPath || !file_exists($ffmpegPath)) {
            throw new \Exception('FFmpeg binary not found');
        }

        $sourcePath = Storage::disk($asset->disk)->path($asset->storage_key_original);
        
        if (!file_exists($sourcePath)) {
            throw new \Exception("Source file not found: {$sourcePath}");
        }

        $variantsDisk = config('media.storage.variants_disk', 'media');
        $baseKey = 'processed/' . $asset->uuid;

        $this->extractThumbnail($asset, $sourcePath, $baseKey, $variantsDisk, $ffmpegPath);

        $this->generateHls($asset, $sourcePath, $baseKey, $variantsDisk, $ffmpegPath);

        $this->updateAssetMetadata($asset, $sourcePath, $ffprobePath);
    }

    protected function extractThumbnail(
        MediaAsset $asset,
        string $sourcePath,
        string $baseKey,
        string $variantsDisk,
        string $ffmpegPath
    ): void {
        $thumbnailConfig = config('media.video.thumbnail', []);
        $time = $thumbnailConfig['time'] ?? '00:00:05';
        $width = $thumbnailConfig['width'] ?? 640;
        $height = $thumbnailConfig['height'] ?? 360;

        $thumbnailKey = "{$baseKey}/thumb.jpg";
        $thumbnailPath = Storage::disk($variantsDisk)->path($thumbnailKey);
        
        $directory = dirname($thumbnailPath);
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $command = sprintf(
            '%s -i %s -ss %s -vframes 1 -vf "scale=%d:%d:force_original_aspect_ratio=decrease" -y %s 2>&1',
            escapeshellarg($ffmpegPath),
            escapeshellarg($sourcePath),
            $time,
            $width,
            $height,
            escapeshellarg($thumbnailPath)
        );

        exec($command, $output, $returnCode);

        if ($returnCode !== 0 || !file_exists($thumbnailPath)) {
            $command = sprintf(
                '%s -i %s -ss 00:00:01 -vframes 1 -vf "scale=%d:%d:force_original_aspect_ratio=decrease" -y %s 2>&1',
                escapeshellarg($ffmpegPath),
                escapeshellarg($sourcePath),
                $width,
                $height,
                escapeshellarg($thumbnailPath)
            );
            exec($command, $output, $returnCode);
        }

        if (file_exists($thumbnailPath)) {
            $this->watermarkService->applyToImage($thumbnailPath, $asset);

            MediaVariant::updateOrCreate(
                [
                    'media_asset_id' => $asset->id,
                    'variant_type' => 'thumb',
                ],
                [
                    'storage_key' => $thumbnailKey,
                    'disk' => $variantsDisk,
                    'mime_type' => 'image/jpeg',
                    'size' => filesize($thumbnailPath),
                    'width' => $width,
                    'height' => $height,
                    'watermarked' => true,
                ]
            );
        }
    }

    protected function generateHls(
        MediaAsset $asset,
        string $sourcePath,
        string $baseKey,
        string $variantsDisk,
        string $ffmpegPath
    ): void {
        $hlsConfig = config('media.video.hls', []);
        $segmentDuration = $hlsConfig['segment_duration'] ?? 10;
        $videoBitrate = $hlsConfig['video_bitrate'] ?? '2000k';
        $audioBitrate = $hlsConfig['audio_bitrate'] ?? '128k';
        $resolution = $hlsConfig['resolution'] ?? '1280x720';

        $hlsDir = "{$baseKey}/hls";
        $hlsPath = Storage::disk($variantsDisk)->path($hlsDir);
        
        if (!is_dir($hlsPath)) {
            mkdir($hlsPath, 0755, true);
        }

        $playlistPath = $hlsPath . '/playlist.m3u8';
        $segmentPattern = $hlsPath . '/segment_%03d.ts';

        $command = sprintf(
            '%s -i %s -c:v libx264 -c:a aac -b:v %s -b:a %s -vf "scale=%s:force_original_aspect_ratio=decrease" ' .
            '-hls_time %d -hls_playlist_type vod -hls_segment_filename %s -y %s 2>&1',
            escapeshellarg($ffmpegPath),
            escapeshellarg($sourcePath),
            $videoBitrate,
            $audioBitrate,
            $resolution,
            $segmentDuration,
            escapeshellarg($segmentPattern),
            escapeshellarg($playlistPath)
        );

        exec($command, $output, $returnCode);

        if ($returnCode !== 0) {
            throw new \Exception("HLS generation failed: " . implode("\n", $output));
        }

        MediaVariant::updateOrCreate(
            [
                'media_asset_id' => $asset->id,
                'variant_type' => 'hls',
            ],
            [
                'storage_key' => "{$hlsDir}/playlist.m3u8",
                'disk' => $variantsDisk,
                'mime_type' => 'application/vnd.apple.mpegurl',
                'size' => filesize($playlistPath),
                'watermarked' => false,
            ]
        );
    }

    protected function updateAssetMetadata(MediaAsset $asset, string $sourcePath, string $ffprobePath): void
    {
        $metadata = $asset->metadata ?? [];

        if (file_exists($ffprobePath)) {
            $command = sprintf(
                '%s -v quiet -print_format json -show_format -show_streams %s',
                escapeshellarg($ffprobePath),
                escapeshellarg($sourcePath)
            );

            exec($command, $output, $returnCode);

            if ($returnCode === 0) {
                $info = json_decode(implode('', $output), true);
                
                if ($info) {
                    $metadata['duration'] = (int) ($info['format']['duration'] ?? 0);
                    $metadata['bitrate'] = (int) ($info['format']['bit_rate'] ?? 0);
                    
                    foreach ($info['streams'] ?? [] as $stream) {
                        if ($stream['codec_type'] === 'video') {
                            $metadata['video_codec'] = $stream['codec_name'] ?? null;
                            $metadata['width'] = $stream['width'] ?? null;
                            $metadata['height'] = $stream['height'] ?? null;
                            $metadata['fps'] = eval('return ' . ($stream['r_frame_rate'] ?? '0') . ';');
                        } elseif ($stream['codec_type'] === 'audio') {
                            $metadata['audio_codec'] = $stream['codec_name'] ?? null;
                            $metadata['audio_channels'] = $stream['channels'] ?? null;
                            $metadata['sample_rate'] = $stream['sample_rate'] ?? null;
                        }
                    }
                }
            }
        }

        $asset->update(['metadata' => $metadata]);
    }
}
