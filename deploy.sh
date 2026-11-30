#!/bin/bash
# Script de despliegue para VPS Hostinger
# Ejecutar en el servidor: bash deploy.sh

set -e

echo "🚀 Desplegando Mi Hostal Hotel ERP..."

# Pull última versión
git pull origin main

# Instalar/actualizar dependencias PHP
composer install --no-dev --optimize-autoloader

# Limpiar cachés
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear

# Ejecutar migraciones
php artisan migrate --force

# Crear symlink de storage si no existe
php artisan storage:link 2>/dev/null || true

# Compilar assets
npm ci
npm run build

# Optimizar para producción
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Permisos de storage y bootstrap
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

echo "✅ Deploy completado"
