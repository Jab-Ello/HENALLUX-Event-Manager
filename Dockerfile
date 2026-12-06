# Image pret-a-l'emploi Nginx + PHP-FPM (PHP 8.2), tres utilisee pour
# deployer Laravel sur des hebergeurs type Render/Railway sans avoir a
# ecrire sa propre configuration Nginx/PHP-FPM.
FROM richarvey/nginx-php-fpm:3.1.6

COPY . .

# Config de l'image de base
ENV SKIP_COMPOSER=1
ENV WEBROOT=/var/www/html/public
ENV PHP_ERRORS_STDERR=1
ENV RUN_SCRIPTS=1
ENV REAL_IP_HEADER=1

# Composer est execute par scripts/00-laravel-deploy.sh au demarrage du
# conteneur (RUN_SCRIPTS=1 ci-dessus), pas ici, pour toujours utiliser les
# dependances les plus recentes autorisees par composer.lock sans avoir a
# reconstruire l'image a chaque fois.
ENV COMPOSER_ALLOW_SUPERUSER=1

ENV APP_ENV=production
ENV APP_DEBUG=false
ENV LOG_CHANNEL=stderr

CMD ["/start.sh"]
