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

# Première requête d'une route en dev : la compilation (conteneur + templates) peut
# dépasser les 30 s par défaut. On relève la limite pour éviter un échec ponctuel ;
# les requêtes suivantes, servies depuis le cache, sont immédiates.
RUN printf "max_execution_time = 300\nmemory_limit = 256M\n" > "$PHP_INI_DIR/conf.d/zz-app.ini"

# --- Build applicatif ---
# On copie d'abord ce qui définit les dépendances pour profiter du cache de couches.
# Les dépendances (y compris de dev) sont installées DANS l'image : montées via un
# volume Docker rapide (cf. compose.override.yaml), elles évitent la lenteur de lecture
# de vendor/ à travers un bind mount (notamment sous Windows) à la compilation du cache.
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-scripts --prefer-dist --no-progress || true

COPY . .
RUN composer install --prefer-dist --no-progress --optimize-autoloader --no-scripts || true

# Entrypoint applicatif : dépendances, APP_SECRET, migrations et fixtures au
# démarrage, puis passage à l'entrypoint FrankenPHP d'origine.
COPY .docker/php/docker-entrypoint.sh /usr/local/bin/app-entrypoint
RUN chmod +x /usr/local/bin/app-entrypoint
ENTRYPOINT ["app-entrypoint"]
# Définir ENTRYPOINT réinitialise le CMD hérité : on redéclare donc la commande
# FrankenPHP d'origine (sert le front controller Symfony depuis /app/public).
CMD ["--config", "/etc/frankenphp/Caddyfile", "--adapter", "caddyfile"]
