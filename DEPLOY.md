# Despliegue en VPS Hostinger

## Primera vez (configuración inicial)

```bash
# 1. Conectar al VPS
ssh root@TU_IP_HOSTINGER

# 2. Instalar dependencias del sistema (si no están)
apt update && apt install -y git php8.4-fpm php8.4-cli php8.4-mysql php8.4-mbstring \
  php8.4-xml php8.4-curl php8.4-zip php8.4-gd nginx mysql-server nodejs npm

# 3. Instalar Composer
curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# 4. Clonar el repositorio
cd /var/www
git clone https://github.com/TU_USUARIO/hotel-erp.git hotel
cd hotel

# 5. Instalar dependencias PHP
composer install --no-dev --optimize-autoloader

# 6. Configurar entorno
cp .env.example .env
php artisan key:generate
nano .env   # Editar DB_HOST, DB_DATABASE, DB_USERNAME, DB_PASSWORD, APP_URL

# 7. Base de datos
mysql -u root -p -e "CREATE DATABASE hotel; CREATE USER 'hotel'@'localhost' IDENTIFIED BY 'TU_PASSWORD'; GRANT ALL ON hotel.* TO 'hotel'@'localhost';"
php artisan migrate --seed   # solo la primera vez para datos de ejemplo, omitir --seed en producción

# 8. Assets
npm ci && npm run build

# 9. Storage
php artisan storage:link
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# 10. Configurar Nginx (ver abajo)
```

## Configuración Nginx

```nginx
server {
    listen 80;
    server_name tudominio.com www.tudominio.com;
    root /var/www/hotel/public;

    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.ht {
        deny all;
    }

    client_max_body_size 20M;  # para subida de fotos
}
```

## Deploys posteriores (cada vez que haya cambios)

Desde tu máquina local:
```bash
git push origin main
```

En el servidor:
```bash
cd /var/www/hotel && bash deploy.sh
```

O configura un webhook de GitHub para deploy automático.

## Flujo de trabajo recomendado

```
[Local] desarrollar → git add . && git commit -m "..." → git push origin main
[Servidor] cd /var/www/hotel && bash deploy.sh
```
