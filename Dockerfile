
FROM php:8.3-apache

WORKDIR /var/www/html

COPY ui/ /var/www/html/
COPY event_catalog_service/ /var/www/event_catalog_service/
COPY event_repository/ /var/www/event_repository/

EXPOSE 80
