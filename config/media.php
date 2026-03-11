<?php

return [

    'binaries' => [
        'ffmpeg' => env('FFMPEG_PATH', '/usr/bin/ffmpeg'),
        'ffprobe' => env('FFPROBE_PATH', env('FFMPEG_PATH') ? dirname(env('FFMPEG_PATH')) . '/ffprobe' : '/usr/bin/ffprobe'),
        'libreoffice' => env('LIBREOFFICE_PATH', '/usr/bin/soffice'),
        'imagemagick' => env('IMAGEMAGICK_PATH', '/usr/bin/convert'),
    ],

    'watermark' => [
        'text' => env('WATERMARK_TEXT', 'Portfolio'),
        'opacity' => (float) env('WATERMARK_OPACITY', 0.3),
        'position' => env('WATERMARK_POSITION', 'bottom-right'),
        'tiled' => (bool) env('WATERMARK_TILED', false),
        'font_size' => env('WATERMARK_FONT_SIZE', 24),
        'font_color' => env('WATERMARK_FONT_COLOR', '#ffffff'),
    ],

    'signed_url' => [
        'expiry_minutes' => (int) env('SIGNED_URL_EXPIRY_MINUTES', 30),
        'allowed_origins' => array_filter(explode(',', env('ALLOWED_ORIGINS', ''))),
    ],

    'protection' => [
        'block_suspicious_bots' => (bool) env('MEDIA_BLOCK_SUSPICIOUS_BOTS', true),
        'suspicious_user_agents' => [
            'bot',
            'crawler',
            'spider',
            'curl',
            'wget',
            'python-requests',
            'python-urllib',
            'scrapy',
            'headless',
            'phantomjs',
            'selenium',
            'go-http-client',
            'apachebench',
            'libwww-perl',
        ],
        'allowed_fetch_sites' => ['same-origin', 'same-site', 'none'],
        'public_variants' => ['thumb', 'preview', 'medium', 'hd', 'pdf', 'hls'],
        'non_watermarked_public_variants' => ['thumb', 'hls'],
    ],

    'image' => [
        'sizes' => [
            'thumb' => ['width' => 150, 'height' => 150, 'watermark' => false],
            'preview' => ['width' => 800, 'height' => 600, 'watermark' => true],
            'hd' => ['width' => 1920, 'height' => 1080, 'watermark' => true],
        ],
        'quality' => 85,
        'format' => 'webp',
        'strip_exif_gps' => true,
    ],

    'video' => [
        'hls' => [
            'segment_duration' => 10,
            'playlist_type' => 'vod',
            'video_bitrate' => '2000k',
            'audio_bitrate' => '128k',
            'resolution' => '1280x720',
        ],
        'thumbnail' => [
            'time' => '00:00:05',
            'width' => 640,
            'height' => 360,
        ],
    ],

    'document' => [
        'preview_format' => 'pdf',
        'page_limit' => 50,
        'dpi' => 150,
    ],

    'processing' => [
        'max_retries' => 3,
        'retry_delay' => 60,
        'timeout' => 300,
    ],

    'storage' => [
        'originals_disk' => env('ORIGINALS_DISK', 'originals'),
        'variants_disk' => env('VARIANTS_DISK', 'media'),
        'public_disk' => env('PUBLIC_DISK', 'public'),
    ],

];
