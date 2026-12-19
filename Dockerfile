# Use the official PHP image with Apache
FROM php:7.4-apache
EXPOSE 80
# Install necessary PHP extensions
RUN sed -i -e 's|deb.debian.org/debian-security|archive.debian.org/debian-security|g' -e 's|deb.debian.org/debian|archive.debian.org/debian|g' -e '/-updates/d' /etc/apt/sources.list \
    && apt-get -o Acquire::Check-Valid-Until=false update && apt-get install -y \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    zlib1g-dev \
    libzip-dev \
    zip \
    unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) gd \
    && docker-php-ext-install pdo pdo_mysql \
    && docker-php-ext-install zip

# copy contents into directory
COPY . /var/www/html

# Set appropriate permissions
RUN chown -R www-data:www-data /var/www/html
RUN chmod -R 755 /var/www/html

# Set working directory
WORKDIR /var/www/html
# Railway: runtime config reads MYSQL* env vars
RUN cp /var/www/html/config.docker.php /var/www/html/config.php
RUN cp -r /var/www/html/paymentGateway/. /var/www/html/system/paymentgateway/
RUN sed -i "s/\r$//" /var/www/html/docker-entrypoint.sh && chmod +x /var/www/html/docker-entrypoint.sh
CMD ["/var/www/html/docker-entrypoint.sh"]
