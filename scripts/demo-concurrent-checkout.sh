#!/usr/bin/env bash
# 一鍵展示：N 位顧客同時搶購庫存只剩 STOCK 件的商品，證明 OrderService::checkout
# 用 DB Transaction + lockForUpdate 悲觀鎖防止高併發超賣。
#
# 用法：
#   ./scripts/demo-concurrent-checkout.sh [PORT] [STOCK] [CUSTOMERS]
#   ./scripts/demo-concurrent-checkout.sh --fresh   # 展示前先 migrate:fresh 清空資料庫
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."

FRESH=false
if [ "${1:-}" = "--fresh" ]; then
  FRESH=true
  shift
fi

PORT="${1:-8000}"
STOCK="${2:-1}"
CUSTOMERS="${3:-5}"
BASE="http://127.0.0.1:${PORT}/api"
TMP_DIR="$(mktemp -d)"
STARTED_SERVER=false

cleanup() {
  if [ "$STARTED_SERVER" = true ] && [ -n "${SERVER_PID:-}" ]; then
    kill "$SERVER_PID" 2>/dev/null || true
  fi
  rm -rf "$TMP_DIR"
}
trap cleanup EXIT

if [ "$FRESH" = true ]; then
  echo "==> migrate:fresh（清空資料庫）"
  php artisan migrate:fresh --force
fi

if ! curl -s -o /dev/null "${BASE}/products"; then
  echo "==> port ${PORT} 尚未啟動，背景啟動 php artisan serve"
  php artisan serve --port="${PORT}" > "${TMP_DIR}/serve.log" 2>&1 &
  SERVER_PID=$!
  STARTED_SERVER=true
  for _ in $(seq 1 20); do
    curl -s -o /dev/null "${BASE}/products" && break
    sleep 0.3
  done
fi

json_get() {
  php -r 'echo json_decode(file_get_contents("php://stdin"))->'"$1"' ?? "";'
}

SUFFIX=$(date +%s)

echo "==> 建立管理員並上架商品（庫存 = ${STOCK}）"
ADMIN_EMAIL="race-admin-${SUFFIX}@example.com"
ADMIN_TOKEN=$(curl -s -X POST "${BASE}/register" -H 'Content-Type: application/json' \
  -d "{\"name\":\"Race Admin\",\"email\":\"${ADMIN_EMAIL}\",\"password\":\"password123\",\"password_confirmation\":\"password123\"}" \
  | json_get token)
php artisan tinker --execute="App\Models\User::where('email','${ADMIN_EMAIL}')->update(['role'=>'admin']);" >/dev/null

CATEGORY_ID=$(curl -s -X POST "${BASE}/categories" -H "Authorization: Bearer ${ADMIN_TOKEN}" -H 'Content-Type: application/json' \
  -d "{\"name\":\"限量搶購-${SUFFIX}\",\"slug\":\"race-cat-${SUFFIX}\"}" | json_get 'data->id')

PRODUCT_JSON=$(curl -s -X POST "${BASE}/products" -H "Authorization: Bearer ${ADMIN_TOKEN}" -H 'Content-Type: application/json' \
  -d "{\"category_id\":${CATEGORY_ID},\"name\":\"限量商品-${SUFFIX}\",\"slug\":\"race-product-${SUFFIX}\",\"price\":999,\"stock\":${STOCK}}")
PRODUCT_ID=$(echo "$PRODUCT_JSON" | json_get 'data->id')
echo "    商品 #${PRODUCT_ID}，庫存 ${STOCK}"

echo "==> 註冊 ${CUSTOMERS} 位顧客"
declare -a TOKENS=()
for i in $(seq 1 "$CUSTOMERS"); do
  TOKEN=$(curl -s -X POST "${BASE}/register" -H 'Content-Type: application/json' \
    -d "{\"name\":\"Customer ${i}\",\"email\":\"race-customer-${SUFFIX}-${i}@example.com\",\"password\":\"password123\",\"password_confirmation\":\"password123\"}" \
    | json_get token)
  TOKENS+=("$TOKEN")
done

echo "==> ${CUSTOMERS} 位顧客同時搶購（每人下單 qty=1）"
RACE_PIDS=()
for i in $(seq 1 "$CUSTOMERS"); do
  (
    STATUS=$(curl -s -o "${TMP_DIR}/resp_${i}.json" -w "%{http_code}" -X POST "${BASE}/orders" \
      -H "Authorization: Bearer ${TOKENS[$((i - 1))]}" -H 'Content-Type: application/json' \
      -d "{\"items\":[{\"product_id\":${PRODUCT_ID},\"qty\":1}]}")
    echo "$STATUS" > "${TMP_DIR}/status_${i}.txt"
  ) &
  RACE_PIDS+=("$!")
done
# 只等搶購那幾個背景 PID，不能用不帶參數的 wait——
# 它會連同稍早用 & 啟動、故意持續運行的 php artisan serve 一起等，導致腳本永久卡住。
for pid in "${RACE_PIDS[@]}"; do
  wait "$pid"
done

echo
echo "==> 結果"
SUCCESS=0
for i in $(seq 1 "$CUSTOMERS"); do
  STATUS=$(cat "${TMP_DIR}/status_${i}.txt")
  if [ "$STATUS" = "201" ]; then
    SUCCESS=$((SUCCESS + 1))
    echo "  Customer ${i}: ✅ 搶購成功 (HTTP ${STATUS})"
  else
    MESSAGE=$(cat "${TMP_DIR}/resp_${i}.json" | json_get 'errors->items[0]' 2>/dev/null || echo "")
    echo "  Customer ${i}: ❌ 失敗 (HTTP ${STATUS}) ${MESSAGE}"
  fi
done

FINAL_STOCK=$(curl -s "${BASE}/products/${PRODUCT_ID}" | json_get 'data->stock')
echo
echo "==> 驗證：成功搶購 ${SUCCESS} 件，預期剩餘庫存 = $((STOCK - SUCCESS))，實際剩餘庫存 = ${FINAL_STOCK}"
if [ "$FINAL_STOCK" = "$((STOCK - SUCCESS))" ] && [ "$SUCCESS" -le "$STOCK" ]; then
  echo "    ✅ 沒有超賣，lockForUpdate + Transaction 生效"
else
  echo "    ⚠️ 數字不符，請檢查"
fi
