# 展示腳本：如何依需求展示系統

針對兩份職缺的技能光譜，分兩段展示，各自對應不同需求重點。

## 展示前準備

```bash
./start.sh
```

一鍵完成 `composer install` → `.env` → `migrate` → 產生 Swagger 文件 → 啟動 dev server。開 `http://127.0.0.1:8000/api/documentation` 備用。

## 段落一：電商 CRUD／PHP 基礎（對應 6mdf9）

1. 用 Swagger UI 直接操作（不用背 curl 指令）：`http://127.0.0.1:8000/api/documentation`
2. 走一遍：註冊會員 → 建分類 → 建商品 → 商品列表關鍵字搜尋 → 更新／刪除商品
3. 打開 [app/Repositories/Eloquent/ProductRepository.php](app/Repositories/Eloquent/ProductRepository.php) 講 SQL 索引設計（`category_id + is_active` 複合索引）與 `paginate` 查詢

## 段落二：架構／高併發／DevOps（對應 82d1y，重點）

1. **RESTful API + Swagger**：打開 [app/Http/Controllers/Api/ProductController.php](app/Http/Controllers/Api/ProductController.php) 秀 `#[OA\...]` 屬性如何自動產文件

2. **CSR 分層可測試性**：
   ```bash
   php artisan test
   ```
   秀 [tests/Unit/Services/OrderServiceTest.php](tests/Unit/Services/OrderServiceTest.php) 完全 mock Repository、不碰資料庫

3. **高併發防超賣**：
   ```bash
   ./scripts/demo-concurrent-checkout.sh --fresh 8000 2 6
   ```
   6 位顧客同時搶購庫存只剩 2 件的商品，現場看結果：剛好 2 人成功（201）、4 人收到 422「庫存不足」，最終庫存歸零、無超賣。背後靠 `OrderService::checkout` 的 `DB::transaction` + `lockForUpdate` 悲觀鎖。

4. **自訂 Package**：
   ```bash
   composer show chialien/a11y-scanner
   ```
   秀它是獨立 `packages/` 目錄、無 Laravel 依賴，再打 `POST /api/a11y-reports` 對一個真實網址做無障礙掃描，回傳 WCAG 問題清單（呼應政府 Portal 無障礙背景）

5. **AI API 串接**：`.env` 切換 `AI_DRIVER=openai` / `gemini`，打 `POST /api/products/{id}/ask` 展示不改 Service 程式碼就能換供應商

6. **Docker + HA**：
   ```bash
   docker compose up -d --build
   ./docker/mysql/setup-replication.sh
   ```
   秀 Nginx + PHP-FPM + MySQL 主從 + Redis 拓樸，展示 Master-Replica 複寫狀態

7. **CI/CD**：秀 [.github/workflows/ci.yml](.github/workflows/ci.yml)，若有推到 GitHub 可直接秀 Actions 執行紀錄

## 收尾

```bash
php artisan migrate:fresh --force
```

展示結束後重置資料庫，恢復乾淨狀態。
