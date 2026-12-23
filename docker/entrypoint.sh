#!/bin/sh
set -e
php artisan package:discover --ansi >/dev/null
php artisan optimize >/dev/null
# Chỉ container web chạy migration; worker và scheduler chờ nó khoẻ rồi mới lên.
if [ "$RUN_MIGRATIONS" = "true" ]; then
    php artisan migrate --force
fi
exec "$@"
