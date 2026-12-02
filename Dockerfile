FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y ca-certificates \
    && docker-php-ext-install pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY ui/ /var/www/html/
COPY config/ /var/www/config/
COPY event_catalog_service/ /var/www/event_catalog_service/
COPY event_repository/ /var/www/event_repository/
COPY participation_service/ /var/www/participation_service/
COPY participation_repository/ /var/www/participation_repository/

EXPOSE 80
