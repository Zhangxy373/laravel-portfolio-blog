<?php

namespace App\Services\Media;

use App\Models\MediaAsset;
use App\Models\MediaVariant;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageProcessor
{
    protected WatermarkService $watermarkService;

    public function __construct(WatermarkService $watermarkService)
    {
        $this->watermarkService = $watermarkService;
    }

    public function process(MediaAsset $asset): void
    {
        $sourcePath = Storage::disk($asset->disk)->path($asset->storage_key_original);
        
        if (!file_exists($sourcePath)) {
            throw new \Exception("Source file not found: {$sourcePath}");
        }

        $sizes = config('media.image.sizes', []);
        $quality = config('media.image.quality', 85);
        $format = config('media.image.format', 'webp');
        $stripGps = config('media.image.strip_exif_gps', true);
        
        $variantsDisk = config('media.storage.variants_disk', 'media');
        $baseKey = 'processed/' . $asset->uuid;

        foreach ($sizes as $sizeName => $sizeConfig) {
            $variantKey = "{$baseKey}/{$sizeName}.{$format}";
            $variantPath = Storage::disk($variantsDisk)->path($variantKey);
            
            $directory = dirname($variantPath);
            if (!is_dir($directory)) {
                mkdir($directory, 0755, true);
            }

            $this->resizeImage(
                $sourcePath,
                $variantPath,
                $sizeConfig['width'],
                $sizeConfig['height'],
                $quality,
                $format,
                $stripGps
            );

            if ($sizeConfig['watermark'] ?? false) {
                $this->watermarkService->applyToImage($variantPath, $asset);
            }

            $imageInfo = getimagesize($variantPath);

            MediaVariant::updateOrCreate(
                [
                    'media_asset_id' => $asset->id,
                    'variant_type' => $sizeName,
                ],
                [
                    'storage_key' => $variantKey,
                    'disk' => $variantsDisk,
                    'mime_type' => "image/{$format}",
                    'size' => filesize($variantPath),
                    'width' => $imageInfo[0] ?? null,
                    'height' => $imageInfo[1] ?? null,
                    'watermarked' => $sizeConfig['watermark'] ?? false,
                ]
            );
        }

        $this->updateAssetMetadata($asset, $sourcePath);
    }

    protected function resizeImage(
        string $source,
        string $destination,
        int $maxWidth,
        int $maxHeight,
        int $quality,
        string $format,
        bool $stripGps
    ): void {
        $imagickPath = config('media.binaries.imagemagick');
        
        if ($imagickPath && file_exists($imagickPath)) {
            $this->resizeWithImageMagick($source, $destination, $maxWidth, $maxHeight, $quality, $format, $stripGps, $imagickPath);
        } elseif (extension_loaded('imagick')) {
            $this->resizeWithImagickExtension($source, $destination, $maxWidth, $maxHeight, $quality, $format, $stripGps);
        } elseif (extension_loaded('gd')) {
            $this->resizeWithGD($source, $destination, $maxWidth, $maxHeight, $quality, $format);
        } else {
            throw new \Exception('No image processing library available');
        }
    }

    protected function resizeWithImageMagick(
        string $source,
        string $destination,
        int $maxWidth,
        int $maxHeight,
        int $quality,
        string $format,
        bool $stripGps,
        string $imagickPath
    ): void {
        $stripOption = $stripGps ? '-strip' : '';
        $command = sprintf(
            '%s %s -resize %dx%d\> -quality %d %s %s:%s',
            escapeshellarg($imagickPath),
            escapeshellarg($source),
            $maxWidth,
            $maxHeight,
            $quality,
            $stripOption,
            $format,
            escapeshellarg($destination)
        );

        exec($command, $output, $returnCode);

        if ($returnCode !== 0) {
            throw new \Exception("ImageMagick resize failed with code {$returnCode}");
        }
    }

    protected function resizeWithImagickExtension(
        string $source,
        string $destination,
        int $maxWidth,
        int $maxHeight,
        int $quality,
        string $format,
        bool $stripGps
    ): void {
        $imagick = new \Imagick($source);
        
        if ($stripGps) {
            $profiles = $imagick->getImageProfiles('*', false);
            foreach ($profiles as $profile) {
                if (stripos($profile, 'exif') !== false || stripos($profile, 'gps') !== false) {
                    $imagick->removeImageProfile($profile);
                }
            }
        }

        $imagick->thumbnailImage($maxWidth, $maxHeight, true);
        $imagick->setImageFormat($format);
        $imagick->setImageCompressionQuality($quality);
        $imagick->writeImage($destination);
        $imagick->destroy();
    }

    protected function resizeWithGD(
        string $source,
        string $destination,
        int $maxWidth,
        int $maxHeight,
        int $quality,
        string $format
    ): void {
        $info = getimagesize($source);
        $mime = $info['mime'];

        $sourceImage = match ($mime) {
            'image/jpeg' => imagecreatefromjpeg($source),
            'image/png' => imagecreatefrompng($source),
            'image/gif' => imagecreatefromgif($source),
            'image/webp' => imagecreatefromwebp($source),
            default => throw new \Exception("Unsupported image type: {$mime}"),
        };

        $origWidth = imagesx($sourceImage);
        $origHeight = imagesy($sourceImage);

        $ratio = min($maxWidth / $origWidth, $maxHeight / $origHeight);
        $newWidth = (int) ($origWidth * $ratio);
        $newHeight = (int) ($origHeight * $ratio);

        $newImage = imagecreatetruecolor($newWidth, $newHeight);
        
        if ($format === 'png' || $format === 'webp') {
            imagealphablending($newImage, false);
            imagesavealpha($newImage, true);
        }

        imagecopyresampled($newImage, $sourceImage, 0, 0, 0, 0, $newWidth, $newHeight, $origWidth, $origHeight);

        match ($format) {
            'jpeg', 'jpg' => imagejpeg($newImage, $destination, $quality),
            'png' => imagepng($newImage, $destination, (int) (9 - ($quality / 100 * 9))),
            'webp' => imagewebp($newImage, $destination, $quality),
            default => throw new \Exception("Unsupported output format: {$format}"),
        };

        imagedestroy($sourceImage);
        imagedestroy($newImage);
    }

    protected function updateAssetMetadata(MediaAsset $asset, string $sourcePath): void
    {
        $imageInfo = getimagesize($sourcePath);
        
        $metadata = $asset->metadata ?? [];
        $metadata['original_width'] = $imageInfo[0] ?? null;
        $metadata['original_height'] = $imageInfo[1] ?? null;
        
        if (function_exists('exif_read_data') && in_array($asset->mime_type, ['image/jpeg', 'image/tiff'])) {
            $exif = @exif_read_data($sourcePath);
            if ($exif) {
                $metadata['exif'] = [
                    'camera' => $exif['Model'] ?? null,
                    'exposure' => $exif['ExposureTime'] ?? null,
                    'aperture' => $exif['FNumber'] ?? null,
                    'iso' => $exif['ISOSpeedRatings'] ?? null,
                    'focal_length' => $exif['FocalLength'] ?? null,
                    'date_taken' => $exif['DateTimeOriginal'] ?? null,
                ];
            }
        }

        $asset->update(['metadata' => $metadata]);
    }
}
