FROM dolibarr/dolibarr:24.0.0

# Copiar los módulos personalizados de Río Palomo
COPY ./dolibarr-custom /var/www/html/custom

# Dar permisos a Dolibarr
RUN chown -R www-data:www-data /var/www/html/custom