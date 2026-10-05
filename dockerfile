FROM dolibarr/dolibarr:24.0.0

# Copiar los módulos personalizados de Río Palomo
COPY ./dolibarr-custom /var/www/html/custom

# Dar permisos de lectura y escritura a Dolibarr/ModuleBuilder
RUN chown -R www-data:www-data /var/www/html/custom \
    && chmod -R 755 /var/www/html/custom