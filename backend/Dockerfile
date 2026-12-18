# syntax=docker/dockerfile:1

# Versi dikunci dengan tag lengkap + digest agar build bisa diulang persis.
# Varian alpine dipilih karena paling kecil.
ARG FRANKENPHP_IMAGE=dunglas/frankenphp:1.14.2-php8.3-alpine@sha256:d30cba75fe7e66b0e8b69c7b3b73b72d97d109f89a3bd4ba9ddcedac9a54e487
ARG COMPOSER_IMAGE=composer:2.11.4@sha256:d301f89c4b4af25be5c735b80cac42e3caaa06c638006b10fa81ab39c4d92646

FROM ${COMPOSER_IMAGE} AS composer-bin

# ---------- base: runtime PHP + ekstensi yang dipakai aplikasi ----------
FROM ${FRANKENPHP_IMAGE} AS base
# install-php-extensions memasang dependensi build lalu membuangnya lagi,
# jadi header -dev tidak tertinggal di image akhir.
# apk upgrade menarik tambalan keamanan paket OS yang sudah rilis setelah
# digest base image dibuat (ditemukan lewat Trivy).
RUN apk upgrade --no-cache \
    && install-php-extensions pdo_mysql gd zip opcache

# ---------- vendor: composer hanya ada di stage ini ----------
FROM base AS vendor
COPY --from=composer-bin /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist \
        --no-interaction --no-progress
COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && tr -d '\r' < docker-entrypoint.sh > /tmp/entrypoint \
    && mv /tmp/entrypoint docker-entrypoint.sh \
    # Pisahkan folder yang harus bisa ditulis supaya di stage runtime folder
    # tersebut dibuat baru oleh COPY --chown (folder yang sudah ada tidak
    # ikut diubah pemiliknya oleh COPY --chown).
    && mkdir -p /writable/bootstrap \
    && mv storage /writable/storage \
    && mv bootstrap/cache /writable/bootstrap/cache

# ---------- runtime ----------
FROM base AS runtime

ARG APP_UID=10001
ARG APP_GID=10001

# User tanpa shell login dan tanpa home. FrankenPHP bawaan diberi
# capability bind port <1024; dicabut karena kita listen di 8080.
RUN apk add --no-cache --virtual .cap-tools libcap-utils \
    && setcap -r /usr/local/bin/frankenphp \
    && apk del .cap-tools \
    && addgroup -S -g ${APP_GID} app \
    && adduser -S -D -H -u ${APP_UID} -G app -s /sbin/nologin app \
    && chown -R app:app /config/caddy /data/caddy

WORKDIR /app

# Kode aplikasi milik root (hanya bisa dibaca oleh user app) ...
COPY --from=vendor /app /app
# ... kecuali folder yang memang harus ditulis Laravel saat runtime.
COPY --from=vendor --chown=app:app /writable/storage /app/storage
COPY --from=vendor --chown=app:app /writable/bootstrap/cache /app/bootstrap/cache

USER app

EXPOSE 8080

HEALTHCHECK --interval=10s --timeout=5s --start-period=10s --retries=3 \
    CMD wget -q -O /dev/null http://127.0.0.1:8080/health || exit 1

ENTRYPOINT ["sh", "/app/docker-entrypoint.sh"]
CMD ["frankenphp", "php-server", "--root", "public/", "--listen", ":8080"]
