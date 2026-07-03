#!/usr/bin/env bash
# 一鍵啟動本機開發環境：安裝依賴 → 準備 .env → migrate → 產生 Swagger 文件 → 啟動 dev server
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")"

PORT="${1:-8000}"

if ! command -v php >/dev/null 2>&1; then
  echo "找不到 php，請先安裝 PHP 8.3+" >&2
  exit 1
fi

if ! command -v composer >/dev/null 2>&1; then
  echo "找不到 composer，請先安裝 Composer" >&2
  exit 1
fi

if [ ! -d vendor ]; then
  echo "==> 安裝 Composer 依賴"
  composer install --no-interaction
fi

if [ ! -f .env ]; then
  echo "==> 建立 .env"
  cp .env.example .env
  php artisan key:generate --ansi
fi

echo "==> 檢查資料庫連線"
if ! php artisan db:show >/dev/null 2>&1; then
  echo "無法連線資料庫，請確認 .env 的 DB_HOST/DB_DATABASE/DB_USERNAME/DB_PASSWORD 是否正確，" >&2
  echo "或改用 Docker：docker compose up -d --build" >&2
  exit 1
fi

echo "==> 執行 migrate"
php artisan migrate --force

echo "==> 產生 Swagger 文件"
php artisan l5-swagger:generate

echo "==> 啟動開發伺服器 http://127.0.0.1:${PORT}"
echo "    API 文件：http://127.0.0.1:${PORT}/api/documentation"
php artisan serve --port="${PORT}"
