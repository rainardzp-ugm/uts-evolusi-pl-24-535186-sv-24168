# syntax=docker/dockerfile:1

# ---------- Stage 1: build Vue ----------
# Versi dikunci dengan tag lengkap + digest; varian alpine paling kecil.
FROM node:22.24.0-alpine3.25@sha256:83d923b3c7447fd998cbada9d918d67f64efc7375a104f4ce681f0e8cd496400 AS build-stage
WORKDIR /app

# Default /api karena request di-reverse-proxy oleh Nginx ke backend
ARG VITE_API_BASE_URL=/api
ENV VITE_API_BASE_URL=$VITE_API_BASE_URL

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
# Type-check dijalankan di CI; di sini cukup bundle produksi.
RUN npm run build-only \
    && tr -d '\r' < .nginx.conf > /tmp/default.conf

# ---------- Stage 2: serve dengan Nginx non-root ----------
# nginx-unprivileged berjalan sebagai uid 101 dan listen di 8080,
# jadi tidak butuh root maupun capability bind port <1024.
FROM nginxinc/nginx-unprivileged:1.31.7-alpine3.24@sha256:b5047b9b76845eac124358373c6852377c52e4b05834a47647e955dd91cb8f1e AS production-stage

# Tambalan paket OS yang rilis setelah digest base image dibuat (temuan Trivy).
# Butuh root sebentar, lalu kembali ke user nginx di bawah.
USER root
RUN apk upgrade --no-cache

# File statis cukup dibaca; tetap milik root agar tidak bisa diubah proses nginx.
COPY --from=build-stage /app/dist /usr/share/nginx/html
COPY --from=build-stage /tmp/default.conf /etc/nginx/conf.d/default.conf

USER nginx

EXPOSE 8080

HEALTHCHECK --interval=10s --timeout=5s --start-period=5s --retries=3 \
    CMD wget -q -O /dev/null http://127.0.0.1:8080/ || exit 1

CMD ["nginx", "-g", "daemon off;"]
