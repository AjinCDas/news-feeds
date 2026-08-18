FROM drupal:11-apache

WORKDIR /opt/drupal

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Copy Composer files
COPY composer.json composer.lock ./

# Install Drupal dependencies
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader

# Copy Drupal application codebase
COPY . .

# Enable Apache rewrite
RUN a2enmod rewrite

# Setup writable directories and permissions for Drupal
RUN mkdir -p web/sites/default/files \
    && chown -R www-data:www-data web/sites/default \
    && chmod -R 775 web/sites/default \
    && chmod 666 web/sites/default/settings.php

EXPOSE 80

CMD ["apache2-foreground"]