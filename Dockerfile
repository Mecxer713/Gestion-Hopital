# Gestion Hôpital (MedicarePro)
# @author Mecxer Inc. | © 2026 Mecxer Inc.

FROM composer:2 AS dependances
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts

FROM node:22-slim AS interface
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
# La configuration de Tailwind et de Ziggy lit des fichiers de vendor.
COPY --from=dependances /app/vendor ./vendor
RUN npm run build

FROM ubuntu:24.04
ENV DEBIAN_FRONTEND=noninteractive
RUN apt-get update \
    && apt-get install -y --no-install-recommends apache2 libapache2-mod-php8.3 php8.3-cli php8.3-pgsql php8.3-gd php8.3-zip \
        php8.3-mbstring php8.3-xml php8.3-curl php8.3-intl postgresql-client-16 openssl ca-certificates curl tzdata \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/* /var/www/html/index.html
COPY deploiement/local/php.ini /etc/php/8.3/apache2/conf.d/99-medicarepro.ini
COPY deploiement/local/php.ini /etc/php/8.3/cli/conf.d/99-medicarepro.ini
COPY deploiement/local/apache.conf /etc/apache2/sites-available/000-default.conf
WORKDIR /var/www/html
COPY --from=dependances /app .
COPY --from=interface /app/public/build ./public/build
COPY deploiement/local/demarrer.sh /usr/local/bin/demarrer
RUN chmod +x /usr/local/bin/demarrer && chown -R www-data:www-data storage bootstrap/cache
ENTRYPOINT ["demarrer"]
CMD ["apachectl", "-D", "FOREGROUND"]
