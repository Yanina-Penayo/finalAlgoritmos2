# Dockerfile
FROM php:8.2-apache

# Instalar extensiones necesarias
RUN apt-get update && apt-get install -y \
    libzip-dev zip unzip \
    && docker-php-ext-install mysqli pdo pdo_mysql \
    && a2enmod rewrite

# Habilitar mail si es necesario
RUN apt-get install -y sendmail

# Composer opcional (útil para PHPMailer si lo instalás así)
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Copiar manualmente PHPMailer y FPDF si no usás Composer
# Podés hacerlo desde tu carpeta ./www
