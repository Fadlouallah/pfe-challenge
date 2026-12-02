#!/bin/sh
#
# Entrypoint applicatif : prépare l'application au démarrage du conteneur, puis
# passe la main à l'entrypoint FrankenPHP d'origine.
#
#   1. Installe les dépendances Composer si vendor/ est absent (clone vierge :
#      en dev le code est monté en volume, le vendor/ de l'image est masqué).
#   2. Génère un APP_SECRET local (dans .env.local, jamais commité) s'il manque.
#   3. Attend que la base réponde, applique les migrations Doctrine.
#   4. Charge les fixtures au tout premier démarrage uniquement (marqueur dans
#      le volume var/, afin de ne pas écraser les données à chaque redémarrage).
#
set -e

# On ne prépare l'application que lorsque le conteneur démarre le serveur
# (la commande par défaut commence par « --config … »). Les invocations
# ponctuelles (docker compose run php bin/console …) passent directement.
case "$1" in
    --*|frankenphp)
        cd /app

        if [ ! -f vendor/autoload_runtime.php ]; then
            echo "[init] Installation des dépendances Composer..."
            composer install --prefer-dist --no-progress --no-interaction
        fi

        if [ ! -d assets/vendor ]; then
            echo "[init] Téléchargement des assets front (importmap)..."
            php bin/console importmap:install
        fi

        if [ -z "${APP_SECRET}" ] && ! grep -qsE '^APP_SECRET=.+' .env.local 2>/dev/null; then
            echo "[init] Génération d'un APP_SECRET local (.env.local)..."
            printf '\nAPP_SECRET=%s\n' "$(php -r 'echo bin2hex(random_bytes(16));')" >> .env.local
        fi

        echo "[init] Attente de la base de données..."
        until php bin/console dbal:run-sql "SELECT 1" --no-interaction >/dev/null 2>&1; do
            sleep 2
        done

        echo "[init] Application des migrations Doctrine..."
        php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

        if [ ! -f var/.bootstrap-done ]; then
            echo "[init] Premier démarrage : chargement des données de démonstration..."
            php bin/console doctrine:fixtures:load --no-interaction
            mkdir -p var && touch var/.bootstrap-done
        fi

        echo "[init] Application prête : http://localhost:8000"
        ;;
esac

exec docker-php-entrypoint "$@"
