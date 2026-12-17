FROM php:8.3-cli-alpine
RUN apk add --no-cache libpq-dev \
    && docker-php-ext-install pdo_pgsql
WORKDIR /app
COPY index.php .
EXPOSE 4000
CMD ["php", "-S", "0.0.0.0:4000", "index.php"]
