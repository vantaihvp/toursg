#!/usr/bin/env bash
#
# deploy.sh — Triển khai / cập nhật ứng dụng trên host (cPanel / shared hosting).
#
# Cách dùng (chạy tại thư mục gốc project trên host):
#   bash deploy.sh            # deploy/cập nhật bình thường
#   bash deploy.sh --seed     # chạy kèm db:seed (chỉ nên dùng lần đầu, DB trống)
#   bash deploy.sh --no-cache # bỏ qua bước cache config/route/view (khi debug)
#
# Ghi đè đường dẫn PHP nếu host dùng bản riêng:
#   PHP_BIN=/usr/local/bin/php83 bash deploy.sh
#
set -euo pipefail

# ---- Cấu hình có thể override qua biến môi trường ----
PHP_BIN="${PHP_BIN:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"

# ---- Tuỳ chọn dòng lệnh ----
RUN_SEED=false
DO_CACHE=true
for arg in "$@"; do
    case "$arg" in
        --seed)     RUN_SEED=true ;;
        --no-cache) DO_CACHE=false ;;
        *) echo "Tham số không hợp lệ: $arg"; exit 1 ;;
    esac
done

cd "$(dirname "$0")"
echo "==> Triển khai tại: $(pwd)"

# 0) Tạo các thư mục runtime mà Git không lưu (rỗng) — thiếu là lỗi ghi session/cache/log.
echo "==> Đảm bảo thư mục storage/framework tồn tại"
mkdir -p storage/framework/sessions \
         storage/framework/views \
         storage/framework/cache/data \
         storage/app/public \
         storage/logs \
         bootstrap/cache

# 1) Xoá con trỏ Vite dev — nếu còn, host sẽ nạp asset từ localhost và vỡ giao diện.
if [ -f public/hot ]; then
    echo "==> Xoá public/hot (con trỏ Vite dev)"
    rm -f public/hot
fi

# 2) Kiểm tra đã build asset chưa (không build trên host).
if [ ! -f public/build/manifest.json ] && [ ! -f public/build/.vite/manifest.json ]; then
    echo "!!  CẢNH BÁO: không thấy public/build/manifest.json"
    echo "!!  Hãy chạy 'npm run build' ở máy local và upload thư mục public/build."
fi

# 3) Cài dependencies PHP (bản production, không gồm dev).
echo "==> composer install (production)"
"$COMPOSER_BIN" install --no-dev --optimize-autoloader --no-interaction --prefer-dist

# 4) Đảm bảo có .env và APP_KEY.
if [ ! -f .env ]; then
    echo "!!  Chưa có file .env — hãy tạo .env trước khi deploy."; exit 1
fi
if ! grep -q "^APP_KEY=base64:" .env; then
    echo "==> Sinh APP_KEY"
    "$PHP_BIN" artisan key:generate --force
fi

# 5) Migrate database (an toàn, không hỏi xác nhận).
echo "==> php artisan migrate --force"
"$PHP_BIN" artisan migrate --force

if [ "$RUN_SEED" = true ]; then
    echo "==> php artisan db:seed --force"
    "$PHP_BIN" artisan db:seed --force
fi

# 6) Liên kết storage (bỏ qua nếu đã có).
if [ ! -e public/storage ]; then
    echo "==> php artisan storage:link"
    "$PHP_BIN" artisan storage:link
fi

# 7) Phân quyền thư mục ghi.
echo "==> Đặt quyền cho storage/ và bootstrap/cache"
chmod -R 775 storage bootstrap/cache 2>/dev/null || true

# 8) Cache cấu hình cho production (tăng tốc).
if [ "$DO_CACHE" = true ]; then
    echo "==> Cache config / route / view"
    "$PHP_BIN" artisan optimize:clear
    "$PHP_BIN" artisan config:cache
    "$PHP_BIN" artisan route:cache
    "$PHP_BIN" artisan view:cache
else
    echo "==> Bỏ qua cache (xoá cache cũ cho chắc)"
    "$PHP_BIN" artisan optimize:clear
fi

# 9) Xoá cache phản hồi API (moments/slides/settings/tours) để nạp dữ liệu mới nhất.
echo "==> Xoá cache API công khai"
"$PHP_BIN" artisan cache:clear || true

echo "==> HOÀN TẤT. Nhớ trỏ Document Root của tên miền về thư mục 'public/'."
