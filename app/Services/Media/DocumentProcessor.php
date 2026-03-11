<?php

namespace App\Services\Media;

use App\Models\MediaAsset;
use App\Models\MediaVariant;
use Illuminate\Support\Facades\Storage;

class DocumentProcessor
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

        $variantsDisk = config('media.storage.variants_disk', 'media');
        $baseKey = 'processed/' . $asset->uuid;

        $isPptx = str_contains($asset->mime_type, 'presentation') || 
                  str_contains($asset->mime_type, 'powerpoint') ||
                  str_ends_with(strtolower($asset->original_name), '.pptx') ||
                  str_ends_with(strtolower($asset->original_name), '.ppt');

        if ($isPptx) {
            $pdfPath = $this->convertToPdf($sourcePath, $baseKey, $variantsDisk);
            
            if ($pdfPath) {
                $this->watermarkService->applyToPdf($pdfPath, $asset);
                
                MediaVariant::updateOrCreate(
                    [
                        'media_asset_id' => $asset->id,
                        'variant_type' => 'pdf',
                    ],
                    [
                        'storage_key' => "{$baseKey}/preview.pdf",
                        'disk' => $variantsDisk,
                        'mime_type' => 'application/pdf',
                        'size' => filesize($pdfPath),
                        'watermarked' => true,
                    ]
                );
            }
        } elseif ($asset->mime_type === 'application/pdf') {
            $previewPath = Storage::disk($variantsDisk)->path("{$baseKey}/preview.pdf");
            $directory = dirname($previewPath);
            if (!is_dir($directory)) {
                mkdir($directory, 0755, true);
            }
            
            copy($sourcePath, $previewPath);
            $this->watermarkService->applyToPdf($previewPath, $asset);
            
            MediaVariant::updateOrCreate(
                [
                    'media_asset_id' => $asset->id,
                    'variant_type' => 'pdf',
                ],
                [
                    'storage_key' => "{$baseKey}/preview.pdf",
                    'disk' => $variantsDisk,
                    'mime_type' => 'application/pdf',
                    'size' => filesize($previewPath),
                    'watermarked' => true,
                ]
            );
        }

        $this->generateThumbnail($asset, $baseKey, $variantsDisk);
    }

    protected function convertToPdf(string $sourcePath, string $baseKey, string $variantsDisk): ?string
    {
        $libreofficePath = config('media.binaries.libreoffice');
        
        if (!$libreofficePath || !file_exists($libreofficePath)) {
            throw new \Exception('LibreOffice binary not found');
        }

        $outputDir = Storage::disk($variantsDisk)->path("{$baseKey}");
        
        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $command = sprintf(
            '%s --headless --convert-to pdf --outdir %s %s 2>&1',
            escapeshellarg($libreofficePath),
            escapeshellarg($outputDir),
            escapeshellarg($sourcePath)
        );

        exec($command, $output, $returnCode);

        if ($returnCode !== 0) {
            throw new \Exception("LibreOffice conversion failed: " . implode("\n", $output));
        }

        $originalBasename = pathinfo($sourcePath, PATHINFO_FILENAME);
        $convertedPdf = $outputDir . '/' . $originalBasename . '.pdf';
        $finalPdf = $outputDir . '/preview.pdf';

        if (file_exists($convertedPdf)) {
            rename($convertedPdf, $finalPdf);
            return $finalPdf;
        }

        $pdfFiles = glob($outputDir . '/*.pdf');
        if (!empty($pdfFiles)) {
            rename($pdfFiles[0], $finalPdf);
            return $finalPdf;
        }

        return null;
    }

    protected function generateThumbnail(MediaAsset $asset, string $baseKey, string $variantsDisk): void
    {
        $pdfVariant = $asset->variants->firstWhere('variant_type', 'pdf');
        
        if (!$pdfVariant) {
            return;
        }

        $pdfPath = Storage::disk($variantsDisk)->path($pdfVariant->storage_key);
        $thumbPath = Storage::disk($variantsDisk)->path("{$baseKey}/thumb.jpg");

        if (extension_loaded('imagick')) {
            try {
                $imagick = new \Imagick();
                $imagick->setResolution(150, 150);
                $imagick->readImage($pdfPath . '[0]');
                $imagick->setImageFormat('jpeg');
                $imagick->thumbnailImage(300, 400, true);
                $imagick->writeImage($thumbPath);
                $imagick->destroy();

                MediaVariant::updateOrCreate(
                    [
                        'media_asset_id' => $asset->id,
                        'variant_type' => 'thumb',
                    ],
                    [
                        'storage_key' => "{$baseKey}/thumb.jpg",
                        'disk' => $variantsDisk,
                        'mime_type' => 'image/jpeg',
                        'size' => filesize($thumbPath),
                        'width' => 300,
                        'height' => 400,
                        'watermarked' => false,
                    ]
                );
            } catch (\Exception $e) {
            }
        }
    }
}
