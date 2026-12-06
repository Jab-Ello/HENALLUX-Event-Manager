#!/usr/bin/env bash
# Execute automatiquement au demarrage du conteneur (voir Dockerfile,
# RUN_SCRIPTS=1 - convention de l'image richarvey/nginx-php-fpm).
set -e

echo "Installation des dependances (composer)..."
composer install --no-dev --optimize-autoloader --no-interaction --working-dir=/var/www/html

echo "Mise en cache de la configuration..."
php artisan config:cache

echo "Mise en cache des routes..."
php artisan route:cache

echo "Mise a jour de la base de donnees (migrations)..."
php artisan migrate --force

echo "Verification des donnees de demarrage (seeding si base vide)..."
php artisan henallux:seed-if-empty
