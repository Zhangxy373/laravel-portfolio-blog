<div class="p-4">
    @php
        $previewUrl = null;
        $variant = null;
        
        if ($media->type === 'image') {
            $variant = $media->variants->firstWhere('variant_type', 'large') 
                      ?? $media->variants->firstWhere('variant_type', 'medium')
                      ?? $media->variants->first();
        } elseif ($media->type === 'video') {
            $variant = $media->variants->firstWhere('variant_type', 'preview')
                      ?? $media->variants->firstWhere('variant_type', 'thumb')
                      ?? $media->variants->first();
        } elseif ($media->type === 'document') {
            $variant = $media->variants->firstWhere('variant_type', 'pdf')
                      ?? $media->variants->firstWhere('variant_type', 'thumb');
        }
        
        if ($variant) {
            $previewUrl = $media->getSignedUrl($variant->variant_type);
        }
    @endphp

    @if($media->type === 'image' && $previewUrl)
        <div class="flex justify-center">
            <img src="{{ $previewUrl }}" alt="{{ $media->original_name }}" class="max-w-full max-h-[60vh] rounded-lg shadow-lg">
        </div>
    @elseif($media->type === 'video' && $previewUrl)
        <div class="flex justify-center">
            <video controls class="max-w-full max-h-[60vh] rounded-lg shadow-lg" preload="metadata">
                <source src="{{ $previewUrl }}" type="{{ $media->mime_type }}">
                {{ __('Your browser does not support the video tag.') }}
            </video>
        </div>
    @elseif($media->type === 'document' && $previewUrl)
        <div class="text-center space-y-4">
            <div class="w-20 h-20 mx-auto bg-red-100 dark:bg-red-900/30 rounded-xl flex items-center justify-center">
                <svg class="w-10 h-10 text-red-600 dark:text-red-400" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6zM6 20V4h7v5h5v11H6z"/>
                </svg>
            </div>
            <div>
                <p class="font-medium text-gray-900 dark:text-white">{{ $media->original_name }}</p>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ number_format($media->size / 1024 / 1024, 2) }} MB</p>
            </div>
            <a href="{{ $previewUrl }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-2 px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
                {{ __('Open Preview') }}
            </a>
        </div>
    @else
        <div class="text-center py-8">
            <div class="w-16 h-16 mx-auto bg-gray-100 dark:bg-gray-800 rounded-full flex items-center justify-center mb-4">
                <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <p class="text-gray-500 dark:text-gray-400">{{ __('Preview not available') }}</p>
            @if($media->status === 'pending' || $media->status === 'processing')
                <p class="text-sm text-gray-400 mt-2">{{ __('File is being processed...') }}</p>
            @endif
        </div>
    @endif

    {{-- Media Info --}}
    <div class="mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
        <dl class="grid grid-cols-2 gap-4 text-sm">
            <div>
                <dt class="text-gray-500 dark:text-gray-400">{{ __('Type') }}</dt>
                <dd class="font-medium text-gray-900 dark:text-white capitalize">{{ $media->type }}</dd>
            </div>
            <div>
                <dt class="text-gray-500 dark:text-gray-400">{{ __('Size') }}</dt>
                <dd class="font-medium text-gray-900 dark:text-white">
                    @if($media->size < 1024)
                        {{ $media->size }} B
                    @elseif($media->size < 1048576)
                        {{ number_format($media->size / 1024, 2) }} KB
                    @else
                        {{ number_format($media->size / 1048576, 2) }} MB
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-gray-500 dark:text-gray-400">{{ __('MIME Type') }}</dt>
                <dd class="font-medium text-gray-900 dark:text-white">{{ $media->mime_type }}</dd>
            </div>
            <div>
                <dt class="text-gray-500 dark:text-gray-400">{{ __('Status') }}</dt>
                <dd>
                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium
                        {{ match($media->status) {
                            'succeeded' => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300',
                            'processing' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300',
                            'pending' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300',
                            'failed' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300',
                            default => 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-300',
                        } }}">
                        {{ ucfirst($media->status) }}
                    </span>
                </dd>
            </div>
            @if($media->metadata && isset($media->metadata['width']))
            <div>
                <dt class="text-gray-500 dark:text-gray-400">{{ __('Dimensions') }}</dt>
                <dd class="font-medium text-gray-900 dark:text-white">{{ $media->metadata['width'] }} x {{ $media->metadata['height'] }}</dd>
            </div>
            @endif
            <div>
                <dt class="text-gray-500 dark:text-gray-400">{{ __('UUID') }}</dt>
                <dd class="font-medium text-gray-900 dark:text-white font-mono text-xs">{{ $media->uuid }}</dd>
            </div>
        </dl>
    </div>

    {{-- Variants --}}
    @if($media->variants->isNotEmpty())
    <div class="mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
        <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">{{ __('Available Variants') }}</h4>
        <div class="flex flex-wrap gap-2">
            @foreach($media->variants as $v)
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300">
                    {{ $v->variant_type }}
                    @if($v->width && $v->height)
                        <span class="ml-1 text-gray-400">({{ $v->width }}x{{ $v->height }})</span>
                    @endif
                </span>
            @endforeach
        </div>
    </div>
    @endif
</div>
