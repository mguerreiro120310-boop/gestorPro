FROM php:8.2-apache

# Instala extensões PHP necessárias (PDO MySQL) e ativa mod_rewrite / mod_headers do Apache
RUN docker-php-ext-install pdo pdo_mysql \
    && a2enmod rewrite headers

WORKDIR /var/www/html

# Copia o projeto para o DocumentRoot do Apache
COPY . /var/www/html

# Garante permissão de escrita em uploads/ e storage/ e habilita .htaccess
RUN mkdir -p /var/www/html/uploads /var/www/html/storage \
    && chown -R www-data:www-data /var/www/html/uploads /var/www/html/storage \
    && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

# Script de entrada: ajusta porta dinâmica do Render ($PORT), roda migrations se DB_HOST estiver configurado e inicia Apache
RUN printf '#!/usr/bin/env bash\n\
set -e\n\
PORT="${PORT:-8080}"\n\
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf\n\
sed -i "s/:80>/:${PORT}>/g" /etc/apache2/sites-available/000-default.conf\n\
if [ -n "${DB_HOST:-}" ]; then\n\
  php /var/www/html/migrar_banco.php --demo || echo "[WARN] Migration falhou na inicializacao; verifique variaveis DB_*"\n\
fi\n\
exec apache2-foreground\n' > /usr/local/bin/start-gestorpro.sh \
    && chmod +x /usr/local/bin/start-gestorpro.sh

EXPOSE 8080
CMD ["/usr/local/bin/start-gestorpro.sh"]
