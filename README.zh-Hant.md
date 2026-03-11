# Portfolio Blog Platform

[简体中文](README.zh-Hans.md) | [繁體中文](README.zh-Hant.md) | [English](README.en.md)

Portfolio Blog Platform 是一個基於 Laravel 11 + Filament 3 的個人網站系統，支援：

- 現代化首頁（支援淺色/暗色主題獨立背景圖冊）
- About 個人頁（含結構化簡介與履歷匯出）
- Blog 部落格模組（Markdown 內容）
- Portfolio 作品集模組（PDF/PPT 展示、科研繪圖集、影片）
- 統一後台（內容、媒體、留言、設定、數據看板）

專案面向三語站點（`zh-hans`、`zh-hant`、`en`），並包含媒體處理、簽名連結保護、主題切換與留言審核流程。

## 1. 核心功能

### 前台

- 語言前綴路由：`/{locale}`，支援 `zh-hans`、`zh-hant`、`en`
- 首頁結構：Hero、About 預覽、Blog 預覽、Portfolio 預覽、頁尾
- 主題模式：淺色、暗色、跟隨系統
- 首頁背景圖冊可依主題自動切換：
  - `Light Theme Gallery`
  - `Dark Theme Gallery`
- Blog 卡片與作品卡片包含封面、標題、摘要、標籤、按讚數、留言數
- 圖片內容提供骨架屏載入

### 內容

- Blog 文章支援 Markdown（圖片、程式碼區塊、公式、表格）
- Portfolio 支援多媒體展示（PDF / 圖片 / 影片）
- 每筆內容支援多語翻譯與回退顯示
- 翻譯可獨立設定草稿/發佈狀態

### About 與履歷

- About 資料支援三語設定（頭像、姓名、學歷、個人陳述）
- 聯絡與社群欄位（Email、GitHub、Google Scholar、小紅書、Bilibili、微信、YouTube、知乎）
- 支援學歷、研究成果、實習、競賽獎項等結構化區塊
- 支援按語言匯出履歷

### 管理後台

- 後台提示文案統一英文
- Dashboard 網站數據看板：
  - 總覽統計
  - 最近 14 天內容發佈趨勢
  - 熱門內容（依瀏覽量）
- 完整 Blog/Portfolio 新增與編輯流程
- 媒體上傳與非同步處理
- 留言審核與安全稽核資料查看

### 安全與效能

- 媒體簽名 URL 存取控制
- 介面限流（登入/留言/搜尋/簽名）
- 操作日誌與安全事件日誌
- 佇列驅動的媒體處理
- 站點設定快取與後台查詢優化

## 2. 技術棧

- 後端：PHP 8.2+、Laravel 11
- 後台：Filament 3
- 前端：Blade、Tailwind CSS、Alpine.js、Vite
- 資料庫：MySQL / MariaDB
- 媒體管理：spatie/laravel-medialibrary
- 生產環境可選加速：Redis

## 3. 專案結構

```text
app/
  Filament/              後台資源、頁面、元件
  Http/                  控制器與中介層
  Jobs/                  佇列任務（媒體處理）
  Models/                Eloquent 模型
  Services/Media/        圖片/影片/文件處理服務
config/                  應用、媒體、儲存、安全設定
database/
  migrations/            資料庫遷移
  seeders/               初始與示範資料
docs/                    維運與部署文件
resources/
  js/                    Alpine 互動邏輯（主題、瀑布流、首頁背景）
  views/                 Blade 頁面與元件
routes/                  路由定義
storage/                 上傳檔案與產生檔案
```

## 4. 執行環境需求

### 必要

- PHP 8.2+
- Composer 2+
- Node.js 18+ 與 npm
- MySQL 5.7+ 或 MariaDB 10.3+

### 完整媒體處理必要

- FFmpeg（影片處理）
- LibreOffice（PPT/PPTX 轉 PDF）
- ImageMagick 或 PHP Imagick 擴充（圖片/PDF 浮水印流程）

若缺少上述二進位程式，基本上傳可能可用，但相關媒體轉換任務會失敗。

## 5. 本機部署（Windows + XAMPP）

### 5.1 準備專案

```powershell
cd C:\xampp\htdocs\portfolio-blog-platform
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
```

### 5.2 設定 `.env`

請依本機環境調整，範例：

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

### 5.3 初始化資料庫

```sql
CREATE DATABASE portfolio_blog CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```powershell
php artisan migrate --seed
php artisan storage:link
```

### 5.4 建置與啟動

```powershell
npm run build
php artisan serve
php artisan queue:work
```

存取網址：

- 前台：`http://127.0.0.1:8000`
- 後台：`http://127.0.0.1:8000/admin`

### 5.5 預設種子帳號

- Admin：`admin@portfolio.local` / `password`
- Editor：`editor@portfolio.local` / `password`
- User：`user@portfolio.local` / `password`

## 6. 正式環境部署（Ubuntu + Nginx + PHP-FPM）

完整部署流程請見：`docs/deploy-aliyun-ecs.md`。

快速流程：

1. 安裝依賴：PHP 8.2、Composer、Node.js、MySQL、Nginx。
2. 拉取專案程式碼。
3. 安裝依賴：
   - `composer install --no-dev --optimize-autoloader`
   - `npm install && npm run build`
4. 設定正式 `.env`（`APP_ENV=production`、`APP_DEBUG=false`、資料庫/快取/佇列設定）。
5. 初始化：
   - `php artisan key:generate`
   - `php artisan migrate --force`
   - `php artisan storage:link`
6. 啟用快取：
   - `php artisan config:cache`
   - `php artisan route:cache`
   - `php artisan view:cache`
7. Nginx 根目錄指向 `/public`。
8. 使用 Supervisor 或 systemd 管理佇列程序。

## 7. 佇列與程序託管

媒體轉換為非同步任務，正式環境應常駐執行 worker。

Supervisor 範例：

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

執行：

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start portfolio-worker:*
```

## 8. 後台維運入口

- 後台操作文件：`docs/admin-backoffice-guide.md`
- 核心模組：
  - Dashboard
  - Contents
  - Comments
  - Media Assets
  - Profile Sections
  - Site Settings
  - Users

首頁主題背景圖冊管理路徑：

`Admin -> Site Settings -> Site Info -> Home Hero Background Albums`

## 9. 測試與驗收

部署後建議執行：

```powershell
php artisan test
php artisan optimize:clear
npm run build
```

人工冒煙檢查：

1. 造訪三種語言首頁 `/{locale}`。
2. 切換主題並確認首頁背景圖冊同步切換。
3. 後台新增一篇 Blog 與一篇 Portfolio。
4. 上傳媒體並確認佇列處理成功。
5. 開啟 Dashboard，確認資料卡片正常渲染。

## 10. 常見問題

- Blade 出現 `Undefined variable`：
  - 執行 `php artisan optimize:clear`
- 媒體處理長時間 pending：
  - 檢查 `queue:work` 程序與 `jobs` 資料表
- 影片/PPT 轉換失敗：
  - 檢查 `FFMPEG_PATH` 與 `LIBREOFFICE_PATH`
- 後台回應慢：
  - 確認已執行正式環境快取命令

## 11. 相關文件

- [後台管理員指南](docs/admin-backoffice-guide.md)
- [阿里雲 ECS 部署指南](docs/deploy-aliyun-ecs.md)
- [自檢報告](docs/self-check.md)
- [設計假設說明](docs/assumptions.md)

## 12. License

MIT
