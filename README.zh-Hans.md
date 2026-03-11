# Portfolio Blog Platform

[简体中文](README.zh-Hans.md) | [繁體中文](README.zh-Hant.md) | [English](README.en.md)

Portfolio Blog Platform 是一个基于 Laravel 11 + Filament 3 的个人网站系统，支持：

- 现代化首页（支持浅色/暗色主题独立背景图册）
- About 个人页（含结构化简介和简历导出）
- Blog 博客模块（Markdown 内容）
- Portfolio 作品集模块（PDF/PPT 展示、科研绘图集、视频）
- 统一后台（内容、媒体、评论、设置、数据看板）

项目面向三语站点（`zh-hans`、`zh-hant`、`en`），并包含媒体处理、签名链接保护、主题切换和评论审核流程。

## 1. 核心功能

### 前台

- 基于语言前缀的路由：`/{locale}`，支持 `zh-hans`、`zh-hant`、`en`
- 首页结构：Hero、About 预览、Blog 预览、Portfolio 预览、页脚
- 主题模式：浅色、暗色、跟随系统
- 首页背景图册按主题自动切换：
  - `Light Theme Gallery`
  - `Dark Theme Gallery`
- 博客卡片与作品卡片包含封面、标题、摘要、标签、点赞数、评论数
- 图片类内容提供骨架屏加载

### 内容

- Blog 帖子支持 Markdown（图片、代码块、公式、表格）
- Portfolio 支持多媒体展示（PDF / 图片 / 视频）
- 每条内容支持多语言翻译和回退展示
- 翻译可独立设置草稿/发布状态

### About 与简历

- About 资料支持三语配置（头像、姓名、教育、个人陈述）
- 联系方式与社交链接（邮箱、GitHub、Google Scholar、小红书、Bilibili、微信、YouTube、知乎）
- 支持教育经历、科研成果、实习、竞赛奖项等结构化版块
- 支持按语言导出简历

### 管理后台

- 后台提示词统一英文
- Dashboard 网站数据看板：
  - 总览统计
  - 近 14 天内容发布趋势
  - 热门内容（按浏览量）
- 完整的 Blog/Portfolio 新建与编辑流程
- 媒体上传与异步处理
- 评论审核和安全审计数据查看

### 安全与性能

- 媒体签名 URL 访问控制
- 接口限流（登录/评论/搜索/签名）
- 操作日志与安全事件日志
- 队列驱动的媒体处理
- 站点设置缓存与后台查询优化

## 2. 技术栈

- 后端：PHP 8.2+、Laravel 11
- 后台：Filament 3
- 前端：Blade、Tailwind CSS、Alpine.js、Vite
- 数据库：MySQL / MariaDB
- 媒体管理：spatie/laravel-medialibrary
- 生产环境可选加速：Redis

## 3. 项目结构

```text
app/
  Filament/              后台资源、页面、组件
  Http/                  控制器与中间件
  Jobs/                  队列任务（媒体处理）
  Models/                Eloquent 模型
  Services/Media/        图片/视频/文档处理服务
config/                  应用、媒体、存储、安全配置
database/
  migrations/            数据库迁移
  seeders/               初始与演示数据
docs/                    运维与部署文档
resources/
  js/                    Alpine 交互逻辑（主题、瀑布流、首页背景）
  views/                 Blade 页面与组件
routes/                  路由定义
storage/                 上传文件与生成文件
```

## 4. 运行环境要求

### 必需

- PHP 8.2+
- Composer 2+
- Node.js 18+ 与 npm
- MySQL 5.7+ 或 MariaDB 10.3+

### 完整媒体处理必需

- FFmpeg（视频处理）
- LibreOffice（PPT/PPTX 转 PDF）
- ImageMagick 或 PHP Imagick 扩展（图片/PDF 水印流程）

若缺少上述二进制程序，基础上传可能可用，但相关媒体转换任务会失败。

## 5. 本地部署（Windows + XAMPP）

### 5.1 准备项目

```powershell
cd C:\xampp\htdocs\portfolio-blog-platform
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
```

### 5.2 配置 `.env`

请根据本地环境调整，示例：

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

### 5.3 初始化数据库

```sql
CREATE DATABASE portfolio_blog CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```powershell
php artisan migrate --seed
php artisan storage:link
```

### 5.4 构建与启动

```powershell
npm run build
php artisan serve
php artisan queue:work
```

访问地址：

- 前台：`http://127.0.0.1:8000`
- 后台：`http://127.0.0.1:8000/admin`

### 5.5 默认种子账号

- Admin：`admin@portfolio.local` / `password`
- Editor：`editor@portfolio.local` / `password`
- User：`user@portfolio.local` / `password`

## 6. 生产部署（Ubuntu + Nginx + PHP-FPM）

完整部署流程见：`docs/deploy-aliyun-ecs.md`。

快速流程：

1. 安装依赖：PHP 8.2、Composer、Node.js、MySQL、Nginx。
2. 拉取项目代码。
3. 安装依赖：
   - `composer install --no-dev --optimize-autoloader`
   - `npm install && npm run build`
4. 配置生产 `.env`（`APP_ENV=production`、`APP_DEBUG=false`、数据库/缓存/队列配置）。
5. 初始化：
   - `php artisan key:generate`
   - `php artisan migrate --force`
   - `php artisan storage:link`
6. 打开缓存：
   - `php artisan config:cache`
   - `php artisan route:cache`
   - `php artisan view:cache`
7. Nginx 根目录指向 `/public`。
8. 使用 Supervisor 或 systemd 管理队列进程。

## 7. 队列与进程托管

媒体转换是异步任务，生产环境应常驻运行队列消费者。

Supervisor 示例：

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

执行：

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start portfolio-worker:*
```

## 8. 后台运维入口

- 后台使用文档：`docs/admin-backoffice-guide.md`
- 核心模块：
  - Dashboard
  - Contents
  - Comments
  - Media Assets
  - Profile Sections
  - Site Settings
  - Users

首页主题背景图册管理路径：

`Admin -> Site Settings -> Site Info -> Home Hero Background Albums`

## 9. 测试与验收

部署后建议执行：

```powershell
php artisan test
php artisan optimize:clear
npm run build
```

人工冒烟检查：

1. 访问三种语言首页 `/{locale}`。
2. 切换主题并确认首页背景图册同步切换。
3. 后台新建一条 Blog 和一条 Portfolio。
4. 上传媒体并确认队列处理成功。
5. 打开 Dashboard 并确认数据卡片正常渲染。

## 10. 常见问题

- Blade 报 `Undefined variable`：
  - 执行 `php artisan optimize:clear`
- 媒体处理一直 pending：
  - 检查 `queue:work` 进程和 `jobs` 表
- 视频/PPT 转换失败：
  - 检查 `FFMPEG_PATH` 与 `LIBREOFFICE_PATH`
- 后台响应慢：
  - 确认已执行生产缓存命令

## 11. 相关文档

- [后台管理员指南](docs/admin-backoffice-guide.md)
- [阿里云 ECS 部署指南](docs/deploy-aliyun-ecs.md)
- [自检报告](docs/self-check.md)
- [设计假设说明](docs/assumptions.md)

## 12. License

MIT
