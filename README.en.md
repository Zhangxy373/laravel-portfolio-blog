# Portfolio Blog Platform

[简体中文](README.zh-Hans.md) | [繁體中文](README.zh-Hant.md) | [English](README.en.md)

Portfolio Blog Platform is a Laravel 11 + Filament 3 web application for running a personal website with:

- A modern homepage (hero background albums for light and dark themes)
- An About page with profile sections and resume export
- A Blog module with Markdown content
- A Portfolio module for PDF / PPT showcase, image collections, and videos
- A unified admin panel for content, media, comments, settings, and analytics

The project is designed for trilingual sites (`zh-hans`, `zh-hant`, `en`) and includes media processing, signed URL protection, theme switching, and moderation workflows.

## 1. Core Features

### Frontend

- Locale-prefixed routes: `/{locale}` where locale is `zh-hans`, `zh-hant`, or `en`
- Homepage sections: Hero, About preview, Blog preview, Portfolio preview, footer
- Theme modes: light, dark, system
- Theme-aware homepage hero background albums:
  - `Light Theme Gallery`
  - `Dark Theme Gallery`
- Blog cards and portfolio cards with cover, title, excerpt, tags, likes, comments
- Skeleton loading states for image-heavy cards

### Content

- Blog posts support Markdown with images, code blocks, formulas, and tables
- Portfolio items support media-driven display (PDF/image/video)
- Per-locale translation records with fallback behavior
- Draft/published status management per translation

### About and Resume

- About profile settings (avatar, name, education, statement) in 3 languages
- Social/contact fields (email, GitHub, Google Scholar, Xiaohongshu, Bilibili, WeChat, YouTube, Zhihu)
- Structured profile sections (education, publications, internships, awards, and more)
- Resume export endpoint per locale

### Admin Backoffice

- English admin UI copy
- Dashboard data board widgets:
  - site overview stats
  - publishing activity trend
  - top content by views
- Create/edit flow for blog and portfolio content
- Media upload + async processing
- Comment moderation and security audit data

### Security and Performance

- Signed media URL access
- Rate limiting (login/comment/search/signature)
- Activity and security event logging
- Queue-based media processing
- Cached settings retrieval and optimized admin queries

## 2. Tech Stack

- Backend: PHP 8.2+, Laravel 11
- Admin: Filament 3
- Frontend: Blade, Tailwind CSS, Alpine.js, Vite
- Database: MySQL/MariaDB
- Media library: spatie/laravel-medialibrary
- Optional production acceleration: Redis

## 3. Project Structure

```text
app/
  Filament/              Admin resources, pages, widgets
  Http/                  Controllers and middleware
  Jobs/                  Queue jobs (media processing)
  Models/                Eloquent models
  Services/Media/        Image/video/document processors
config/                  App, media, filesystem, security config
database/
  migrations/            Schema definitions
  seeders/               Demo and initial data
docs/                    Deployment and operation docs
resources/
  js/                    Alpine logic (theme, waterfall, hero)
  views/                 Blade pages/components
routes/                  Web/API routes
storage/                 Uploaded files and generated variants
```

## 4. Requirements

### Required

- PHP 8.2+
- Composer 2+
- Node.js 18+ and npm
- MySQL 5.7+ or MariaDB 10.3+

### Required for full media pipeline

- FFmpeg (video processing)
- LibreOffice (PPT/PPTX to PDF)
- ImageMagick or PHP Imagick extension (image/PDF watermark workflow)

If these binaries are missing, uploads can still work, but related media conversion jobs may fail.

## 5. Local Deployment (Windows + XAMPP)

### 5.1 Prepare project

```powershell
cd C:\xampp\htdocs\portfolio-blog-platform
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
```

### 5.2 Configure `.env`

Use values based on your local setup. Example:

```env
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3307
DB_DATABASE=portfolio_blog
DB_USERNAME=root
DB_PASSWORD=

QUEUE_CONNECTION=database
CACHE_STORE=database
SESSION_DRIVER=database

FFMPEG_PATH=C:/ffmpeg/bin/ffmpeg.exe
LIBREOFFICE_PATH=C:/Program Files/LibreOffice/program/soffice.exe
IMAGEMAGICK_PATH=C:/Program Files/ImageMagick-7.1.1-Q16-HDRI/magick.exe
```

### 5.3 Initialize database

```sql
CREATE DATABASE portfolio_blog CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```powershell
php artisan migrate --seed
php artisan storage:link
```

### 5.4 Build assets and run services

```powershell
npm run build
php artisan serve
php artisan queue:work
```

Access URLs:

- Frontend: `http://127.0.0.1:8000`
- Admin: `http://127.0.0.1:8000/admin`

### 5.5 Default seeded users

- Admin: `admin@portfolio.local` / `password`
- Editor: `editor@portfolio.local` / `password`
- User: `user@portfolio.local` / `password`

## 6. Production Deployment (Ubuntu + Nginx + PHP-FPM)

A full step-by-step server guide is in `docs/deploy-aliyun-ecs.md`.

Quick reference flow:

1. Install system dependencies: PHP 8.2, Composer, Node.js, MySQL, Nginx.
2. Clone code to server.
3. Install dependencies:
   - `composer install --no-dev --optimize-autoloader`
   - `npm install && npm run build`
4. Create and configure `.env` (`APP_ENV=production`, `APP_DEBUG=false`, production DB/queue/cache values).
5. Run initialization:
   - `php artisan key:generate`
   - `php artisan migrate --force`
   - `php artisan storage:link`
6. Cache for production:
   - `php artisan config:cache`
   - `php artisan route:cache`
   - `php artisan view:cache`
7. Configure Nginx root to `/public`.
8. Start queue workers via Supervisor or systemd.

## 7. Queue Worker and Process Supervision

Media conversion is asynchronous. Run workers in persistent mode in production.

Example Supervisor program:

```ini
[program:portfolio-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/portfolio/artisan queue:work --sleep=3 --tries=3 --timeout=300
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
numprocs=2
user=www-data
redirect_stderr=true
stdout_logfile=/var/log/supervisor/portfolio-worker.log
```

Then:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start portfolio-worker:*
```

## 8. Admin Operations

- Main admin guide: `docs/admin-backoffice-guide.md`
- Key admin areas:
  - Dashboard
  - Contents
  - Comments
  - Media Assets
  - Profile Sections
  - Site Settings
  - Users

Homepage hero background albums are managed in:

`Admin -> Site Settings -> Site Info -> Home Hero Background Albums`

## 9. Testing and Verification

Recommended checks after deployment:

```powershell
php artisan test
php artisan optimize:clear
npm run build
```

Manual smoke checks:

1. Visit `/{locale}` for all 3 locales.
2. Switch theme modes and verify homepage background album changes.
3. Create a blog post and a portfolio item from admin.
4. Upload media and confirm queue processing completes.
5. Open dashboard widgets and confirm data rendering.

## 10. Troubleshooting

- `Undefined variable` in Blade:
  - Clear cache: `php artisan optimize:clear`
- Media processing stuck in pending:
  - Check queue worker process and `jobs` table
- Video/PPT conversion failed:
  - Verify `FFMPEG_PATH` or `LIBREOFFICE_PATH`
- Admin pages are slow:
  - Ensure production cache commands are applied

## 11. Additional Documentation

- [Admin Backoffice Guide](docs/admin-backoffice-guide.md)
- [Deploy to Aliyun ECS](docs/deploy-aliyun-ecs.md)
- [Self-check Report](docs/self-check.md)
- [Assumptions and Design Decisions](docs/assumptions.md)

## 12. License

MIT
