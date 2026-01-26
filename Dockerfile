# Usamos una imagen oficial de PHP con Apache
FROM php:8.2-apache

# Instalamos dependencias del sistema y extensiones de PHP requeridas
# (git, unzip y libcurl son necesarios para trabajar bien)
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libonig-dev \
    libcurl4-openssl-dev \
    && docker-php-ext-install pdo_mysql mbstring curl

# Habilitamos el módulo rewrite de Apache (útil para URLs amigables)
RUN a2enmod rewrite

# Copiamos todos los archivos de tu proyecto al contenedor
COPY . /var/www/html/

# Configuramos permisos: Apache corre como 'www-data'
# Aseguramos que pueda escribir en la carpeta de logs
RUN mkdir -p /var/www/html/logs \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

# Exponemos el puerto 80
EXPOSE 80
