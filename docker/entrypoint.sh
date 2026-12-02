#!/usr/bin/env bash
set -e

PORT="${PORT:-8080}"

# Ajustar puerto de Apache al asignado por Railway
sed -ri "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/:80>/:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ejecutar migraciones si hay configuración de BD
if [ -n "${DB_HOST:-}" ] || [ -n "${DATABASE_URL:-}" ] || [ -n "${PGHOST:-}" ]; then
    echo "[TutorBot] Verificando migraciones pendientes..."
    php /var/www/html/bin/migrate.php || echo "[TutorBot] Aviso: no se pudieron ejecutar migraciones al iniciar."
fi

exec apache2-foreground
