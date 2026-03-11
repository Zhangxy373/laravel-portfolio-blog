# Portfolio Blog Platform

A full-featured personal portfolio and blog platform built with Laravel 11, Filament 3, and Tailwind CSS. Supports multilingual content (zh-Hans, zh-Hant, en), theme switching, and comprehensive media management with watermarking.

## Features

- **Multilingual Support**: Chinese (Simplified & Traditional) and English with URL-based locale routing
- **Theme System**: Light, Dark, and System-follow modes with no flash on page load
- **Content Management**: Posts, Portfolio items, Pages, Photos with per-language draft/publish workflow
- **Media Processing**: Async pipeline for images, videos (HLS), and documents (PPTX→PDF)
- **Watermarking**: Configurable visible watermarks with dynamic metadata
- **Comments & Likes**: User interaction with email verification requirement
- **Security**: Rate limiting by content, signed URLs, audit logging, security events
- **Admin Panel**: Built with Filament for comprehensive backend management

## Requirements

- PHP 8.2+
- MySQL 5.7+ / MariaDB 10.3+
- Composer 2.x
- Node.js 18+ & npm
- FFmpeg (for video processing)
- LibreOffice (for PPTX conversion)
- ImageMagick or PHP Imagick extension (for image processing)

## Local Development Setup (XAMPP)

### Prerequisites

1. **XAMPP** installed with MySQL running on port **3307**
2. **Composer**: Download from https://getcomposer.org/
3. **Node.js**: Download from https://nodejs.org/
4. **FFmpeg**: Download from https://ffmpeg.org/download.html
5. **LibreOffice**: Download from https://www.libreoffice.org/download/
6. **ImageMagick**: Download from https://imagemagick.org/script/download.php

### Installation Steps

1. **Clone/Copy project to XAMPP htdocs**
   ```bash
   # Copy the project to xampp/htdocs/portfolio-blog-platform
   cd C:\xampp\htdocs\portfolio-blog-platform
   ```

2. **Install PHP dependencies**
   ```bash
   composer install
   ```

3. **Install Node dependencies**
   ```bash
   npm install
   ```

4. **Configure environment**
   ```bash
   copy .env.example .env
   php artisan key:generate
   ```

5. **Edit .env file** - The default configuration uses:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3307
   DB_DATABASE=portfolio_blog
   DB_USERNAME=root
   DB_PASSWORD=
   
   # Configure binary paths (Windows examples)
   FFMPEG_PATH=C:/ffmpeg/bin/ffmpeg.exe
   LIBREOFFICE_PATH=C:/Program Files/LibreOffice/program/soffice.exe
   IMAGEMAGICK_PATH=C:/Program Files/ImageMagick-7.1.1-Q16-HDRI/magick.exe
   ```

6. **Create database**
   ```bash
   # In MySQL (via phpMyAdmin or command line)
   CREATE DATABASE portfolio_blog CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

7. **Run migrations and seeders**
   ```bash
   php artisan migrate
   php artisan db:seed
   ```

8. **Create storage link**
   ```bash
   php artisan storage:link
   ```

9. **Build frontend assets**
   ```bash
   npm run build
   ```

10. **Configure Apache Virtual Host**
    
    Add to `C:\xampp\apache\conf\extra\httpd-vhosts.conf`:
    ```apache
    <VirtualHost *:80>
        ServerName portfolio.local
        DocumentRoot "C:/xampp/htdocs/portfolio-blog-platform/public"
        <Directory "C:/xampp/htdocs/portfolio-blog-platform/public">
            Options Indexes FollowSymLinks
            AllowOverride All
            Require all granted
        </Directory>
    </VirtualHost>
    ```

11. **Add to hosts file** (`C:\Windows\System32\drivers\etc\hosts`):
    ```
    127.0.0.1 portfolio.local
    ```

12. **Restart Apache** and visit http://portfolio.local

### Running Queue Worker

For local development with database driver:
```bash
php artisan queue:work --queue=default
```

### Default Credentials

- **Admin**: admin@portfolio.local / password
- **Editor**: editor@portfolio.local / password
- **User**: user@portfolio.local / password

Admin panel: http://portfolio.local/admin

## Directory Structure

```
├── app/
│   ├── Filament/          # Filament admin resources
│   ├── Http/
│   │   ├── Controllers/   # Frontend controllers
│   │   └── Middleware/    # Custom middleware
│   ├── Jobs/              # Queue jobs
│   ├── Models/            # Eloquent models
│   ├── Services/          # Business logic services
│   │   └── Media/         # Media processing services
│   └── View/Components/   # Blade components
├── config/                # Configuration files
├── database/
│   ├── migrations/        # Database migrations
│   └── seeders/           # Database seeders
├── docs/                  # Documentation
├── public/                # Web root
├── resources/
│   ├── css/               # Stylesheets
│   ├── js/                # JavaScript
│   └── views/             # Blade templates
├── routes/                # Route definitions
└── storage/               # File storage
```

## Production Deployment

See [docs/deploy-aliyun-ecs.md](docs/deploy-aliyun-ecs.md) for detailed deployment instructions.

## Documentation

- [Assumptions](docs/assumptions.md) - Design decisions and assumptions
- [Deploy to Aliyun ECS](docs/deploy-aliyun-ecs.md) - Production deployment guide
- [Self-check Report](docs/self-check.md) - Feature verification checklist

## License

MIT License
