FROM php:8.4-apache

# Aktifkan ekstensi MySQL (PDO & MySQLi) serta mod_rewrite
RUN docker-php-ext-install pdo pdo_mysql mysqli \
    && a2enmod rewrite

# Atur ServerName Apache & zona waktu PHP ke WIB (Asia/Jakarta)
RUN echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername \
    && echo "date.timezone = Asia/Jakarta" > /usr/local/etc/php/conf.d/timezone.ini

# Salin seluruh kode SPARK ke document root Apache
COPY . /var/www/html/

# Pastikan folder uploads tersedia & bisa ditulis oleh Apache (www-data)
RUN mkdir -p /var/www/html/uploads/aduan /var/www/html/uploads/dokumen \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chmod -R 755 /var/www/html/uploads

# Binding port Apache secara dinamis ke variabel PORT dari Railway (default 80)
CMD ["sh", "-c", "sed -i -E \"s/^Listen [0-9]+/Listen ${PORT:-80}/\" /etc/apache2/ports.conf && sed -i -E \"s/<VirtualHost \\*:[0-9]+>/<VirtualHost *:${PORT:-80}>/\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]