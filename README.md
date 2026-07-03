# 政府無障礙電商暨智慧客服 API Demo

以 **Laravel 12 Controller-Service-Repository** 架構示範的作品集專案，模擬政府 Portal 無障礙標案 + 電商平台業務場景，同時涵蓋兩份職缺（電商 CRUD ↔ 高併發／HA／AI 串接）技能光譜。

> 面試／作品集展示流程請見 [DEMO.md](DEMO.md)。

## 架構分層

```
Controller  → 僅做請求驗證與呼叫，回傳 API Resource
Service     → 商業邏輯、DB Transaction、快取、外部 API（AI）呼叫
Repository  → 隔離 Eloquent 查詢細節，透過 Interface 綁定，方便單元測試 mock
```

```
app/
├── Http/Controllers/Api/   # Auth, Category, Product, Order, A11yReport, Assistant
├── Http/Requests/          # FormRequest 驗證 + authorize()
├── Http/Resources/         # API 回傳格式
├── Services/                # 商業邏輯（含 Ai/ 子目錄：OpenAI／Gemini 可切換）
├── Repositories/
│   ├── Contracts/           # Interface
│   └── Eloquent/            # 實作
└── Providers/RepositoryServiceProvider.php   # 介面綁定 + AI 供應商切換

packages/chialien/a11y-scanner/   # 自訂 Composer package，framework-agnostic 無障礙掃描器
```

## 功能模組

| 模組 | 對應職缺技能 |
|---|---|
| 商品／分類 CRUD | PHP/Laravel 電商開發、SQL |
| 訂單結帳（`OrderService::checkout`） | DB Transaction + `lockForUpdate` 悲觀鎖，防高併發超賣 |
| 無障礙掃描（`A11yScanService` + `chialien/a11y-scanner`） | 自訂 Package／Library 開發經驗、政府 Portal 無障礙背景 |
| AI 智慧客服（`AssistantService`） | AI API（OpenAI／Gemini）串接，透過 `.env` 的 `AI_DRIVER` 切換 |
| Swagger／OpenAPI 文件 | RESTful API 設計 + OpenAPI 文件撰寫經驗 |
| Docker + Nginx + MySQL 主從 + Redis | Docker、CI/CD、HA／Load Balancer／Master-Replica 概念 |

## 環境需求

- PHP 8.3+、Composer
- MySQL/MariaDB（本機開發用；亦可用 Docker）
- Redis（快取／Queue，Docker 環境已含）

## 一鍵啟動（本機）

```bash
./start.sh          # 預設 port 8000
./start.sh 8080     # 指定 port
```

會自動依序執行：`composer install`（若無 vendor）→ 建立 `.env`（若不存在）→ 檢查資料庫連線 → `migrate` → 產生 Swagger 文件 → 啟動 `php artisan serve`。

> 執行前請先確保 MySQL/MariaDB 已啟動，且 `.env` 的 `DB_*` 連線資訊正確（首次會用 `.env.example` 的預設值建立 `.env`）。

## 本機啟動（手動步驟，不使用 Docker）

```bash
composer install
cp .env.example .env
php artisan key:generate
# 修改 .env 的 DB_* 連線資訊後：
php artisan migrate
php artisan l5-swagger:generate
php artisan serve
```

- API 文件：http://127.0.0.1:8000/api/documentation
- 若要啟用 AI 客服，於 `.env` 設定 `OPENAI_API_KEY`（或 `AI_DRIVER=gemini` + `GEMINI_API_KEY`）

## 展示腳本：高併發搶購（防超賣）

```bash
./scripts/demo-concurrent-checkout.sh --fresh [PORT] [STOCK] [CUSTOMERS]
# 範例：6 位顧客同時搶購庫存只剩 2 件的商品
./scripts/demo-concurrent-checkout.sh --fresh 8000 2 6
```

會自動建立管理員、上架限量商品、註冊多名顧客，讓大家同時送出結帳請求，最後驗證：成功搶購數 ≤ 庫存、失敗者收到 422 + 明確錯誤訊息、最終庫存不會變負數——證明 `OrderService::checkout` 的 `DB::transaction` + `lockForUpdate` 悲觀鎖有效防止高併發超賣。

## Docker 啟動

```bash
docker compose up -d --build
docker compose exec app php artisan migrate

# 首次啟動後，建立 MySQL 主從複寫（示範 HA 架構）
./docker/mysql/setup-replication.sh
```

- App：http://localhost:8080
- Nginx → PHP-FPM(app) → MySQL Primary(3306) / Replica(3307，唯讀) → Redis(6379)

> `docker-compose.yml` 內的資料庫密碼為本機示範用預設值，正式環境請務必改為強密碼並改用密鑰管理工具。

## 測試

```bash
php artisan test        # Feature（HTTP 端對端）+ Unit（Service 搭配 Mockery mock Repository）
vendor/bin/pint --test  # 程式碼風格檢查
```

- `tests/Feature/Api/OrderApiTest.php`：驗證結帳成功扣庫存、庫存不足時交易 rollback。
- `tests/Unit/Services/OrderServiceTest.php`：完全 mock `ProductRepositoryInterface`／`OrderRepositoryInterface`，證明 CSR 分層讓商業邏輯可獨立於資料庫測試。

## CI/CD

`.github/workflows/ci.yml`：安裝依賴 → Pint 檢查 → migrate → 測試 → build Docker image。

## API 端點總覽

| Method | Path | 說明 | 認證 |
|---|---|---|---|
| POST | /api/register, /api/login | 註冊／登入取得 Sanctum Token | - |
| GET | /api/categories, /api/products | 分類／商品列表 | - |
| POST | /api/products | 新增商品 | 管理員 |
| POST | /api/orders | 結帳下單 | 會員 |
| POST | /api/a11y-reports | 無障礙掃描 | 會員 |
| POST | /api/products/{product}/ask | AI 商品問答 | 會員 |

完整規格請見 `/api/documentation`（Swagger UI）。
