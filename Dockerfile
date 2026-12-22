FROM php:8.2-apache

# Instala MariaDB (fallback local quando DB_HOST externo não estiver configurado) e extensões PHP
RUN apt-get update \
    && apt-get install -y --no-install-recommends mariadb-server \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo pdo_mysql \
    && a2enmod rewrite headers

WORKDIR /var/www/html
COPY . /var/www/html

RUN mkdir -p /var/www/html/uploads /var/www/html/storage /run/mysqld \
    && chown -R www-data:www-data /var/www/html/uploads /var/www/html/storage \
    && chown -R mysql:mysql /run/mysqld \
    && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

ENV APP_KEY="base64:RzNzdG9yUHJvMjAyNlByb2RTZWNyZXRLZXkzMkJ5dGVzMQ=="

# Inicia MariaDB local se DB_HOST não foi informado, executa migrations + seed demo e sobe Apache na porta do Render
RUN printf '#!/usr/bin/env bash\n\
set -e\n\
PORT="${PORT:-8080}"\n\
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf\n\
sed -i "s/:80>/:${PORT}>/g" /etc/apache2/sites-available/000-default.conf\n\
if [ -z "${DB_HOST:-}" ]; then\n\
  echo "[INFO] DB_HOST nao configurado; iniciando MariaDB local embutido..."\n\
  service mariadb start\n\
  for i in $(seq 1 20); do\n\
    mysqladmin ping --silent && break\n\
    sleep 1\n\
  done\n\
  mysql -u root -e "ALTER USER '\''root'\''@'\''localhost'\'' IDENTIFIED VIA mysql_native_password USING PASSWORD('\'''\''); GRANT ALL PRIVILEGES ON *.* TO '\''root'\''@'\''127.0.0.1'\'' IDENTIFIED BY '\'''\'' WITH GRANT OPTION; FLUSH PRIVILEGES;" || true\n\
  export DB_HOST=127.0.0.1\n\
  export DB_PORT=3306\n\
  export DB_DATABASE="${DB_DATABASE:-gestorpro}"\n\
  export DB_USERNAME=root\n\
  export DB_PASSWORD=""\n\
fi\n\
php /var/www/html/migrar_banco.php --demo || echo "[WARN] Migration falhou; verifique logs"\n\
exec apache2-foreground\n' > /usr/local/bin/start-gestorpro.sh \
    && chmod +x /usr/local/bin/start-gestorpro.sh

EXPOSE 8080
CMD ["/usr/local/bin/start-gestorpro.sh"]
