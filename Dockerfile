# ---- Build frontend ----
FROM node:20-alpine AS frontend
WORKDIR /app
RUN corepack enable
COPY package.json pnpm-lock.yaml ./
RUN pnpm install --frozen-lockfile
COPY vite.config.js ./
COPY src ./src
RUN pnpm build

# ---- Runtime ----
FROM dunglas/frankenphp:1-php8.4-alpine AS runtime
WORKDIR /app

RUN install-php-extensions pdo_pgsql

# Production PHP settings
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Backend
COPY api ./api
COPY database ./database

# Frontend build output
COPY --from=frontend /app/dist ./public

# Caddy config
COPY Caddyfile /etc/caddy/Caddyfile

ENV PORT=80
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
