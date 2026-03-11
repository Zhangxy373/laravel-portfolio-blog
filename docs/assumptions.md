# Design Assumptions and Decisions

This document records the design assumptions made during development and the rationale behind key decisions.

## Database Design

### Content Model
- **Single Table Inheritance**: Used a single `contents` table with `type` field to differentiate posts, portfolios, pages, and photos. This simplifies querying and maintains referential integrity.
- **Separate I18n Tables**: All translatable content uses separate `*_i18n` tables instead of JSON columns for better query performance and indexing.
- **Slug Per Locale**: Each locale can have its own slug, allowing for localized URLs.

### User Model
- **Simple Role System**: Used enum-based roles (admin, editor, user) instead of a full RBAC system for simplicity. Upgrade path: integrate spatie/laravel-permission.
- **Password Hashing**: Default to Argon2id as specified, with bcrypt as fallback.

### Media Model
- **UUID for Public Reference**: Media assets use UUID in public URLs to prevent enumeration attacks.
- **Variants Storage**: Each processed variant (thumb, preview, hd, hls) is stored separately with metadata.
- **Original Files Protected**: Original files are stored in a non-public disk and never exposed directly.

## Media Processing

### Image Processing Priority
1. ImageMagick binary (if configured)
2. PHP Imagick extension
3. PHP GD extension (fallback with limited features)

### Video Processing
- **FFmpeg Required**: Video processing absolutely requires FFmpeg. No fallback implemented.
- **HLS Output**: Videos are converted to HLS format for adaptive streaming and DRM compatibility.
- **Thumbnail Extraction**: Thumbnail extracted at 5 seconds, falling back to 1 second if video is shorter.

### Document Processing
- **LibreOffice Required**: PPTX to PDF conversion requires LibreOffice headless mode.
- **PDF Watermarking**: Uses Imagick for PDF watermarking. If Imagick is not available, PDFs will be served without watermarks (documented limitation).

## Watermarking

### Visible Watermarks
- **Dynamic Content**: Watermarks include site name, asset UUID, timestamp, and user email hash (when authenticated).
- **Position Options**: bottom-right (default), top-left, top-right, bottom-left, center, or tiled.
- **Opacity**: Configurable via environment variable, default 30%.

### Invisible Fingerprint (Future Implementation)
- Currently implemented as: metadata fingerprint + access logging.
- Upgrade path: Steganography library integration for true invisible fingerprinting.

## Security Decisions

### Rate Limiting
- **Content-based Aggregation**: Rate limits are aggregated by content_id to prevent bypass via locale switching.
- **IP-based Fallback**: For unauthenticated users, rate limiting falls back to IP-based.
- **Configurable Thresholds**: All rate limits configurable via environment variables.

### Signed URLs
- **Expiry**: Default 30 minutes, configurable.
- **Referer Check**: Optional referer/origin validation for hotlink protection.
- **Access Logging**: All media access (granted or denied) is logged.

### CAPTCHA
- **Not Implemented in V1**: Placeholder for CAPTCHA integration exists. Recommended: hCaptcha or Turnstile for production.
- **Trigger Conditions**: Would trigger on repeated failures or suspicious patterns.

## i18n Decisions

### URL Structure
- **Locale Prefix**: All routes use `/{locale}/` prefix (zh-hans, zh-hant, en).
- **Redirect Root**: Root URL redirects to default locale (zh-hans).
- **Fallback Display**: When content is not available in requested locale, shows default locale content with a notice.

### Translation Strategy
- **Database Translations**: Content translations stored in database for dynamic management.
- **Static Translations**: UI strings use Laravel's translation files.

## Theme System

### Flash Prevention
- **Cookie-based**: Theme preference stored in cookie with 1-year expiry.
- **Early Script**: Theme is applied before body renders via inline script in `<head>`.
- **System Follow**: Listens to `prefers-color-scheme` media query for system theme.

## Queue Configuration

### Development
- **Database Driver**: Default for local development, no additional services required.
- **Synchronous Option**: Can set `QUEUE_CONNECTION=sync` for debugging.

### Production
- **Redis Recommended**: Switch to Redis driver for better performance.
- **Supervisor**: Use Supervisor for process management.

## Storage Configuration

### Development
- **Local Filesystem**: All files stored locally in `storage/app/`.
- **Disk Separation**: 
  - `originals`: Private disk for original uploads
  - `media`: Public-ish disk for processed variants (served via signed URLs)
  - `public`: Public disk for static assets

### Production
- **Aliyun OSS**: Switch to OSS driver for scalability.
- **CDN Integration**: Configure CDN domain for variant serving.

## Future Upgrade Paths

1. **Search**: Replace database LIKE queries with Elasticsearch/Meilisearch.
2. **Caching**: Add Redis caching for content and settings.
3. **CDN**: Integrate with CDN for static assets and media.
4. **CAPTCHA**: Integrate hCaptcha or Cloudflare Turnstile.
5. **Invisible Watermarks**: Integrate steganography library.
6. **OAuth**: Add social login options.
7. **API**: Expand API for mobile app consumption.
