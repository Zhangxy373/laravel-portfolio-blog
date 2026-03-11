<?php

namespace App\Jobs;

use App\Models\MediaAsset;
use App\Services\Media\ImageProcessor;
use App\Services\Media\VideoProcessor;
use App\Services\Media\DocumentProcessor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessMediaAsset implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;
    public int $timeout = 300;

    public function __construct(
        public MediaAsset $mediaAsset
    ) {}

    public function handle(): void
    {
        if ($this->mediaAsset->status === 'processing') {
            return;
        }

        $this->mediaAsset->markAsProcessing();

        try {
            $processor = match ($this->mediaAsset->type) {
                'image' => app(ImageProcessor::class),
                'video' => app(VideoProcessor::class),
                'document' => app(DocumentProcessor::class),
                default => throw new \Exception("Unsupported media type: {$this->mediaAsset->type}"),
            };

            $processor->process($this->mediaAsset);

            $this->mediaAsset->markAsSucceeded();

            Log::channel('audit')->info('Media asset processed successfully', [
                'media_asset_id' => $this->mediaAsset->id,
                'type' => $this->mediaAsset->type,
            ]);
        } catch (\Exception $e) {
            $this->mediaAsset->markAsFailed($e->getMessage());

            Log::channel('audit')->error('Media asset processing failed', [
                'media_asset_id' => $this->mediaAsset->id,
                'error' => $e->getMessage(),
            ]);

            if (!$this->mediaAsset->canRetry()) {
                $this->fail($e);
            } else {
                throw $e;
            }
        }
    }

    public function uniqueId(): string
    {
        return 'process-media-' . $this->mediaAsset->id;
    }

    public function tags(): array
    {
        return [
            'media-processing',
            'media:' . $this->mediaAsset->id,
            'type:' . $this->mediaAsset->type,
        ];
    }
}
