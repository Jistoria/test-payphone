FROM php:8.2-apache

# 1. Instalar dependencias del sistema y extensiones
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libonig-dev \
    libcurl4-openssl-dev \
    && docker-php-ext-install pdo_mysql mbstring curl

# 2. Habilitar mod_rewrite
RUN a2enmod rewrite

# 3. Copiar el código fuente
COPY . /var/www/html/

# 4. PASO CRÍTICO: Configurar permisos "de fábrica"
# - Creamos la carpeta logs (por si no existe)
# - Cambiamos el dueño a www-data (el usuario de Apache)
# - Damos permisos de escritura
RUN mkdir -p /var/www/html/logs \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html \
    && chmod -R 777 /var/www/html/logs

# Exponer puerto
EXPOSE 80