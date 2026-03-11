<?php

namespace App\Services\Media;

use App\Models\MediaAsset;

class WatermarkService
{
    protected string $text;
    protected float $opacity;
    protected string $position;
    protected bool $tiled;
    protected int $fontSize;
    protected string $fontColor;

    public function __construct()
    {
        $this->text = config('media.watermark.text', config('app.name'));
        $this->opacity = config('media.watermark.opacity', 0.3);
        $this->position = config('media.watermark.position', 'bottom-right');
        $this->tiled = config('media.watermark.tiled', false);
        $this->fontSize = config('media.watermark.font_size', 24);
        $this->fontColor = config('media.watermark.font_color', '#ffffff');
    }

    public function applyToImage(string $imagePath, MediaAsset $asset): void
    {
        if (!file_exists($imagePath)) {
            return;
        }

        $watermarkText = $this->generateWatermarkText($asset);

        if (extension_loaded('imagick')) {
            $this->applyWithImagick($imagePath, $watermarkText);
        } elseif (extension_loaded('gd')) {
            $this->applyWithGD($imagePath, $watermarkText);
        }
    }

    public function applyToPdf(string $pdfPath, MediaAsset $asset): void
    {
        $watermarkText = $this->generateWatermarkText($asset);

        if (extension_loaded('imagick')) {
            $this->applyWatermarkToPdfWithImagick($pdfPath, $watermarkText);
        }
    }

    protected function generateWatermarkText(MediaAsset $asset): string
    {
        $parts = [
            $this->text,
            $asset->uuid,
            date('Y-m-d'),
        ];

        $user = auth()->user();
        if ($user) {
            $parts[] = substr($user->getEmailHash(), 0, 8);
        }

        return implode(' | ', array_filter($parts));
    }

    protected function applyWithImagick(string $imagePath, string $text): void
    {
        $image = new \Imagick($imagePath);
        $draw = new \ImagickDraw();

        $draw->setFont('Helvetica');
        $draw->setFontSize($this->fontSize);
        $draw->setFillColor(new \ImagickPixel($this->fontColor));
        $draw->setFillOpacity($this->opacity);

        $width = $image->getImageWidth();
        $height = $image->getImageHeight();

        if ($this->tiled) {
            $metrics = $image->queryFontMetrics($draw, $text);
            $textWidth = $metrics['textWidth'];
            $textHeight = $metrics['textHeight'];

            for ($y = 50; $y < $height; $y += $textHeight + 100) {
                for ($x = 50; $x < $width; $x += $textWidth + 100) {
                    $image->annotateImage($draw, $x, $y, -30, $text);
                }
            }
        } else {
            $metrics = $image->queryFontMetrics($draw, $text);
            $textWidth = $metrics['textWidth'];
            $textHeight = $metrics['textHeight'];

            [$x, $y] = $this->calculatePosition($width, $height, $textWidth, $textHeight);
            $image->annotateImage($draw, $x, $y, 0, $text);
        }

        $format = strtolower($image->getImageFormat());
        $image->writeImage($imagePath);
        $image->destroy();
    }

    protected function applyWithGD(string $imagePath, string $text): void
    {
        $info = getimagesize($imagePath);
        $mime = $info['mime'];

        $image = match ($mime) {
            'image/jpeg' => imagecreatefromjpeg($imagePath),
            'image/png' => imagecreatefrompng($imagePath),
            'image/webp' => imagecreatefromwebp($imagePath),
            default => null,
        };

        if (!$image) {
            return;
        }

        $width = imagesx($image);
        $height = imagesy($image);

        $rgb = sscanf($this->fontColor, '#%02x%02x%02x');
        $color = imagecolorallocatealpha(
            $image, 
            $rgb[0], 
            $rgb[1], 
            $rgb[2], 
            (int) ((1 - $this->opacity) * 127)
        );

        $fontPath = null;
        $useTTF = false;

        if ($this->tiled) {
            $textWidth = imagefontwidth(5) * strlen($text);
            $textHeight = imagefontheight(5);

            for ($y = 50; $y < $height; $y += $textHeight + 100) {
                for ($x = 50; $x < $width; $x += $textWidth + 100) {
                    imagestring($image, 5, $x, $y, $text, $color);
                }
            }
        } else {
            $textWidth = imagefontwidth(5) * strlen($text);
            $textHeight = imagefontheight(5);

            [$x, $y] = $this->calculatePosition($width, $height, $textWidth, $textHeight);
            imagestring($image, 5, $x, $y, $text, $color);
        }

        match ($mime) {
            'image/jpeg' => imagejpeg($image, $imagePath, 90),
            'image/png' => imagepng($image, $imagePath),
            'image/webp' => imagewebp($image, $imagePath, 90),
        };

        imagedestroy($image);
    }

    protected function applyWatermarkToPdfWithImagick(string $pdfPath, string $text): void
    {
        try {
            $pdf = new \Imagick();
            $pdf->setResolution(150, 150);
            $pdf->readImage($pdfPath);
            
            $pageCount = $pdf->getNumberImages();
            
            for ($i = 0; $i < $pageCount; $i++) {
                $pdf->setIteratorIndex($i);
                
                $draw = new \ImagickDraw();
                $draw->setFont('Helvetica');
                $draw->setFontSize($this->fontSize);
                $draw->setFillColor(new \ImagickPixel($this->fontColor));
                $draw->setFillOpacity($this->opacity * 0.5);

                $width = $pdf->getImageWidth();
                $height = $pdf->getImageHeight();

                if ($this->tiled) {
                    $metrics = $pdf->queryFontMetrics($draw, $text);
                    $textWidth = $metrics['textWidth'];
                    $textHeight = $metrics['textHeight'];

                    for ($y = 100; $y < $height; $y += $textHeight + 150) {
                        for ($x = 50; $x < $width; $x += $textWidth + 150) {
                            $pdf->annotateImage($draw, $x, $y, -30, $text);
                        }
                    }
                } else {
                    $metrics = $pdf->queryFontMetrics($draw, $text);
                    [$x, $y] = $this->calculatePosition($width, $height, $metrics['textWidth'], $metrics['textHeight']);
                    $pdf->annotateImage($draw, $x, $y, 0, $text);
                }
            }

            $pdf->writeImages($pdfPath, true);
            $pdf->destroy();
        } catch (\Exception $e) {
        }
    }

    protected function calculatePosition(int $imageWidth, int $imageHeight, float $textWidth, float $textHeight): array
    {
        $padding = 20;

        return match ($this->position) {
            'top-left' => [$padding, $textHeight + $padding],
            'top-right' => [$imageWidth - $textWidth - $padding, $textHeight + $padding],
            'bottom-left' => [$padding, $imageHeight - $padding],
            'bottom-right' => [$imageWidth - $textWidth - $padding, $imageHeight - $padding],
            'center' => [($imageWidth - $textWidth) / 2, ($imageHeight + $textHeight) / 2],
            default => [$imageWidth - $textWidth - $padding, $imageHeight - $padding],
        };
    }
}
