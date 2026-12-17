# syntax=docker/dockerfile:1

# ========== STAGE 1: BUILD (Node.js) ==========
FROM node:22.23.5-alpine3.25 AS build

WORKDIR /app

# Manifest disalin lebih dulu agar cache npm tetap dipakai selama
# package.json dan package-lock.json tidak berubah.
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY . .

# Alamat API diatur saat build lewat build arg / variabel lingkungan.
# Default "/api" berarti permintaan diteruskan oleh Nginx ke service backend.
ARG VITE_API_URL=/api
ENV VITE_API_URL=$VITE_API_URL

RUN npm run build

# ========== STAGE 2: RUNTIME (Nginx) ==========
FROM nginx:1.30.9-alpine3.24 AS runtime

# Perbarui paket OS bawaan Alpine agar temuan Trivy pada libxml2, libxslt,
# OpenSSL, busybox, dan pustaka lain yang sudah punya tambalan ikut selesai.
RUN apk upgrade --no-cache \
    && sed -i -e '/^user /d' -e 's@^pid .*;@pid /tmp/nginx.pid;@' /etc/nginx/nginx.conf \
    && chown -R nginx:nginx /var/cache/nginx

COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=build /app/dist /usr/share/nginx/html

USER nginx
EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD wget -q -O /dev/null http://127.0.0.1:8080/ || exit 1
