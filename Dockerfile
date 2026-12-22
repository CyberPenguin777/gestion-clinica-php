FROM php:8.4-apache
ENV CLINICA_DEMO=1
COPY index.php /var/www/html/
