# Image de DEVELOPPEMENT LOCAL (utilisee par docker-compose.yml).
# Ne pas confondre avec le Dockerfile a la racine, prevu pour la production.
# Le code n'est pas copie dans l'image : il est monte depuis le PC (volume),
# donc toute modification est visible immediatement, sans reconstruire.
FROM php:8.2-cli

# Extension zip : necessaire a l'import/export Excel (app/Support/Xlsx).
# Extension pdo_pgsql : la production tourne sur PostgreSQL ; permet de
# faire tourner l'application ou ses tests sur une base PostgreSQL jetable.
# pdo_sqlite, mbstring, openssl, curl, dom... sont deja inclus dans l'image.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libzip-dev libpq-dev unzip git \
    && docker-php-ext-install zip opcache pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

# OPcache aussi en CLI (le serveur "php -S" est un processus CLI) : evite de
# relire/recompiler tout vendor/ a chaque requete a travers le partage de
# fichiers Windows -> Docker, qui est lent. Les modifications du code restent
# prises en compte immediatement (validate_timestamps).
RUN { \
      echo 'opcache.enable=1'; \
      echo 'opcache.enable_cli=1'; \
      echo 'opcache.validate_timestamps=1'; \
      echo 'opcache.revalidate_freq=2'; \
      echo 'opcache.memory_consumption=192'; \
      echo 'opcache.max_accelerated_files=20000'; \
      echo 'realpath_cache_size=4096K'; \
      echo 'realpath_cache_ttl=600'; \
    } > /usr/local/etc/php/conf.d/zz-dev-perf.ini

# Composer, pour reinstaller vendor/ sans l'avoir sur le PC.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
