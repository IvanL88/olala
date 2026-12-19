#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")"

BRANCH="master"

echo "==> Activando modo mantenimiento..."
php artisan down --retry=60 || true
trap 'echo "==> Desactivando modo mantenimiento..."; php artisan up || true' EXIT

echo "==> Bajando últimos cambios de origin/$BRANCH..."
git fetch origin "$BRANCH"
git reset --hard "origin/$BRANCH"

echo "==> Instalando dependencias de Composer..."
composer install --no-dev --optimize-autoloader --no-interaction

if command -v npm >/dev/null 2>&1; then
    echo "==> Compilando assets con Vite..."
    npm ci --no-audit --no-fund
    npm run build
else
    echo "==> Aviso: npm no está instalado en el servidor, se omite la compilación de assets."
fi

echo "==> Corriendo migraciones de base de datos..."
php artisan migrate --force

echo "==> Cargando datos base (admin, categorías y atributos)..."
php artisan db:seed --class=ProductionSeeder --force

if [ ! -L public/storage ]; then
    echo "==> Creando enlace simbólico de storage..."
    php artisan storage:link
fi

echo "==> Limpiando y regenerando cachés..."
php artisan optimize:clear
php artisan optimize

echo "==> Deploy finalizado correctamente."
