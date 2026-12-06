# Railway / Docker image for the PHP admin panel + API.
# (On shared hosting you don't need this: just upload the admin/ folder.)
FROM php:8.3-apache
RUN docker-php-ext-install pdo_mysql \
 && a2enmod rewrite headers \
 && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf \
 && { echo 'upload_max_filesize=20M'; echo 'post_max_size=60M'; echo 'memory_limit=256M'; echo 'expose_php=Off'; echo 'date.timezone=Asia/Kolkata'; } > /usr/local/etc/php/conf.d/app.ini
COPY . /var/www/html/
RUN rm -f /var/www/html/config.local.php /var/www/html/Dockerfile \
 && mkdir -p /var/www/html/uploads && cp /var/www/html/uploads/.htaccess /etc/ie-uploads.htaccess && chown -R www-data:www-data /var/www/html/uploads
# Railway gives the port in $PORT
CMD ["sh", "-c", "rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.* && ln -sf ../mods-available/mpm_prefork.load /etc/apache2/mods-enabled/mpm_prefork.load && ln -sf ../mods-available/mpm_prefork.conf /etc/apache2/mods-enabled/mpm_prefork.conf && sed -i \"s/Listen 80/Listen ${PORT:-80}/\" /etc/apache2/ports.conf && sed -i \"s/:80>/:${PORT:-80}>/\" /etc/apache2/sites-available/000-default.conf && mkdir -p /var/www/html/uploads && cp /etc/ie-uploads.htaccess /var/www/html/uploads/.htaccess && chown -R www-data:www-data /var/www/html/uploads && apache2-foreground"]
