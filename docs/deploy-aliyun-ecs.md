# Deploying to Aliyun ECS

This guide covers deploying the Portfolio Blog Platform to an Aliyun ECS instance running Ubuntu.

## Server Requirements

- Ubuntu 22.04 LTS
- 2+ CPU cores
- 4GB+ RAM
- 40GB+ SSD

## 1. Initial Server Setup

```bash
# Update system
sudo apt update && sudo apt upgrade -y

# Install essential tools
sudo apt install -y curl wget git unzip software-properties-common
```

## 2. Install PHP 8.2

```bash
# Add PHP repository
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update

# Install PHP and extensions
sudo apt install -y php8.2-fpm php8.2-cli php8.2-mysql php8.2-xml \
    php8.2-curl php8.2-mbstring php8.2-zip php8.2-gd php8.2-imagick \
    php8.2-redis php8.2-bcmath php8.2-intl

# Verify installation
php -v
```

## 3. Install MySQL 8.0

```bash
# Install MySQL
sudo apt install -y mysql-server

# Secure installation
sudo mysql_secure_installation

# Create database and user
sudo mysql -e "CREATE DATABASE portfolio_blog CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
sudo mysql -e "CREATE USER 'portfolio'@'localhost' IDENTIFIED BY 'your_secure_password';"
sudo mysql -e "GRANT ALL PRIVILEGES ON portfolio_blog.* TO 'portfolio'@'localhost';"
sudo mysql -e "FLUSH PRIVILEGES;"
```

## 4. Install Redis

```bash
sudo apt install -y redis-server
sudo systemctl enable redis-server
sudo systemctl start redis-server
```

## 5. Install Nginx

```bash
sudo apt install -y nginx
sudo systemctl enable nginx
```

## 6. Install Composer

```bash
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
```

## 7. Install Node.js

```bash
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash -
sudo apt install -y nodejs
```

## 8. Install FFmpeg

```bash
sudo apt install -y ffmpeg
ffmpeg -version
```

## 9. Install LibreOffice

```bash
sudo apt install -y libreoffice-core libreoffice-writer libreoffice-calc libreoffice-impress --no-install-recommends
```

## 10. Deploy Application

```bash
# Create application directory
sudo mkdir -p /var/www/portfolio
sudo chown -R $USER:www-data /var/www/portfolio

# Clone or upload project
cd /var/www/portfolio
# If using git:
git clone your-repo-url .
# Or upload via SFTP

# Install dependencies
composer install --no-dev --optimize-autoloader
npm install
npm run build

# Configure environment
cp .env.example .env
nano .env  # Edit with production values
```

### Production .env Configuration

```env
APP_NAME="Portfolio Blog"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=portfolio_blog
DB_USERNAME=portfolio
DB_PASSWORD=your_secure_password

CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis

REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=smtp
MAIL_HOST=smtp.your-provider.com
MAIL_PORT=465
MAIL_USERNAME=your-email
MAIL_PASSWORD=your-password
MAIL_ENCRYPTION=ssl
MAIL_FROM_ADDRESS=noreply@yourdomain.com

# Binary paths
FFMPEG_PATH=/usr/bin/ffmpeg
LIBREOFFICE_PATH=/usr/bin/soffice
IMAGEMAGICK_PATH=/usr/bin/convert

# OSS Configuration (if using)
OSS_ACCESS_KEY_ID=your_key_id
OSS_ACCESS_KEY_SECRET=your_key_secret
OSS_BUCKET=your_bucket
OSS_ENDPOINT=oss-cn-hangzhou.aliyuncs.com
OSS_REGION=cn-hangzhou
```

### Finalize Installation

```bash
# Generate key
php artisan key:generate

# Run migrations
php artisan migrate --force

# Seed initial data (optional)
php artisan db:seed

# Create storage link
php artisan storage:link

# Cache configuration
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Set permissions
sudo chown -R www-data:www-data /var/www/portfolio/storage
sudo chown -R www-data:www-data /var/www/portfolio/bootstrap/cache
sudo chmod -R 775 /var/www/portfolio/storage
sudo chmod -R 775 /var/www/portfolio/bootstrap/cache
```

## 11. Configure Nginx

Create `/etc/nginx/sites-available/portfolio`:

```nginx
server {
    listen 80;
    server_name yourdomain.com www.yourdomain.com;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    server_name yourdomain.com www.yourdomain.com;
    root /var/www/portfolio/public;

    index index.php;

    ssl_certificate /etc/letsencrypt/live/yourdomain.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/yourdomain.com/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers ECDHE-ECDSA-AES128-GCM-SHA256:ECDHE-RSA-AES128-GCM-SHA256:ECDHE-ECDSA-AES256-GCM-SHA384:ECDHE-RSA-AES256-GCM-SHA384;
    ssl_prefer_server_ciphers off;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";
    add_header X-XSS-Protection "1; mode=block";

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }

    client_max_body_size 100M;
}
```

Enable the site:

```bash
sudo ln -s /etc/nginx/sites-available/portfolio /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

## 12. SSL Certificate with Certbot

```bash
# Install Certbot
sudo apt install -y certbot python3-certbot-nginx

# Obtain certificate
sudo certbot --nginx -d yourdomain.com -d www.yourdomain.com

# Auto-renewal is configured automatically
# Test renewal
sudo certbot renew --dry-run
```

## 13. Configure Supervisor for Queue Worker

Create `/etc/supervisor/conf.d/portfolio-worker.conf`:

```ini
[program:portfolio-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/portfolio/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/portfolio/storage/logs/worker.log
stopwaitsecs=3600
```

Start Supervisor:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start portfolio-worker:*
```

## 14. Configure Cron for Scheduled Tasks

Edit crontab for www-data:

```bash
sudo crontab -u www-data -e
```

Add:

```cron
* * * * * cd /var/www/portfolio && php artisan schedule:run >> /dev/null 2>&1
```

## 15. Aliyun OSS Configuration

### Create OSS Bucket

1. Log into Aliyun Console
2. Navigate to OSS
3. Create a bucket in your preferred region
4. Set bucket ACL to "Private"

### Configure Bucket Permissions

1. Go to Bucket → Access Control → Bucket Policy
2. Add policy to allow your application to read/write

### Configure Referer Whitelist (Anti-hotlinking)

1. Go to Bucket → Data Security → Hotlink Protection
2. Enable hotlink protection
3. Add your domain to whitelist: `*.yourdomain.com`

### Update .env for OSS

```env
FILESYSTEM_DISK=oss

OSS_ACCESS_KEY_ID=your_access_key_id
OSS_ACCESS_KEY_SECRET=your_access_key_secret
OSS_BUCKET=your_bucket_name
OSS_ENDPOINT=oss-cn-hangzhou.aliyuncs.com
OSS_REGION=cn-hangzhou
OSS_CDN_DOMAIN=cdn.yourdomain.com  # If using CDN
OSS_SSL=true
```

### Switching from Local to OSS

1. Update `.env` as shown above
2. Clear config cache: `php artisan config:clear`
3. Migrate existing files (optional):
   ```bash
   # Use a script or tool to sync existing files to OSS
   ```

## 16. Switching Queue from Database to Redis

1. Update `.env`:
   ```env
   QUEUE_CONNECTION=redis
   ```

2. Clear config cache:
   ```bash
   php artisan config:clear
   ```

3. Restart queue workers:
   ```bash
   sudo supervisorctl restart portfolio-worker:*
   ```

## 17. Backup Strategy

### Database Backup

Create `/var/www/portfolio/backup.sh`:

```bash
#!/bin/bash
DATE=$(date +%Y%m%d_%H%M%S)
mysqldump -u portfolio -p'your_password' portfolio_blog | gzip > /var/backups/portfolio/db_$DATE.sql.gz
find /var/backups/portfolio -name "db_*.sql.gz" -mtime +7 -delete
```

Add to crontab:
```cron
0 2 * * * /var/www/portfolio/backup.sh
```

### File Backup

If using local storage, backup `/var/www/portfolio/storage/app` regularly.

## Troubleshooting

### Common Issues

1. **Permission Denied**: Check ownership and permissions on storage and bootstrap/cache directories.

2. **500 Error**: Check `storage/logs/laravel.log` for details.

3. **Queue Not Processing**: Verify Supervisor is running and check worker logs.

4. **Media Processing Failed**: Verify FFmpeg, LibreOffice, and ImageMagick are installed and paths are correct.

### Useful Commands

```bash
# View Laravel logs
tail -f /var/www/portfolio/storage/logs/laravel.log

# View queue worker logs
tail -f /var/www/portfolio/storage/logs/worker.log

# Restart queue workers
sudo supervisorctl restart portfolio-worker:*

# Clear all caches
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
```
