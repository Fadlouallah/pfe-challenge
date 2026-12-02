# Image applicative : FrankenPHP (PHP 8.4 + serveur web Caddy intégré)
FROM dunglas/frankenphp:1-php8.4

# Extensions PHP requises par le sujet.
# install-php-extensions (fourni par l'image) installe aussi les libs système nécessaires
# et ignore les extensions déjà présentes dans l'image de base.
RUN install-php-extensions \
        pdo_mysql \
        intl \
        mbstring \
        xml \
        ctype \
        iconv \
        zip \
        curl \
        opcache \
        bcmath \
        gd \
        apcu

# Composer 2 (binaire depuis l'image officielle)
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1

WORKDIR /app

# Configuration PHP de base (ajustable par environnement)
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# --- Build applicatif (utilisé pour l'image "livrable" ; en dev le code est monté en volume) ---
# On copie d'abord ce qui définit les dépendances pour profiter du cache de couches.
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --prefer-dist --no-progress || true

COPY . .
RUN composer install --no-dev --prefer-dist --no-progress --optimize-autoloader || true

# Entrypoint applicatif : dépendances, APP_SECRET, migrations et fixtures au
# démarrage, puis passage à l'entrypoint FrankenPHP d'origine.
COPY .docker/php/docker-entrypoint.sh /usr/local/bin/app-entrypoint
RUN chmod +x /usr/local/bin/app-entrypoint
ENTRYPOINT ["app-entrypoint"]
# Définir ENTRYPOINT réinitialise le CMD hérité : on redéclare donc la commande
# FrankenPHP d'origine (sert le front controller Symfony depuis /app/public).
CMD ["--config", "/etc/frankenphp/Caddyfile", "--adapter", "caddyfile"]
