FROM php:8.3-cli-alpine

WORKDIR /app

# Cargar configuración de límites PHP del proyecto
COPY uploads.ini /usr/local/etc/php/conf.d/uploads.ini

# Copiar los archivos de la tienda
COPY . /app

# Limpiar metadatos locales, normalizar fin de línea y guardar semilla de /app/data
# (necesario porque el Railway Volume montado en /app/data oculta el contenido de la imagen)
RUN rm -rf /app/.git /app/scratch \
    && sed -i 's/\r$//' /app/entrypoint.sh \
    && chmod +x /app/entrypoint.sh \
    && mkdir -p /app/seed \
    && cp -r /app/data/. /app/seed/

ENV PHP_CLI_SERVER_WORKERS=4

EXPOSE 8080

ENTRYPOINT ["/app/entrypoint.sh"]
