FROM php:8.2-apache

# Установка системных зависимостей
RUN apt-get update && apt-get install -y \
    libzip-dev \
    zip \
    unzip \
    && docker-php-ext-install pdo pdo_mysql zip

# Включение всех необходимых модулей Apache
RUN a2enmod rewrite headers deflate expires

# Настройка Apache
RUN echo "ServerName localhost" >> /etc/apache2/apache2.conf

# Копирование файлов приложения
COPY . /var/www/html/

# Установка прав на папки
RUN chown -R www-data:www-data /var/www/html/ \
    && chmod -R 755 /var/www/html/ \
    && chmod -R 777 /var/www/html/logs/

# Установка рабочей директории
WORKDIR /var/www/html

EXPOSE 80