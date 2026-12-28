#!/bin/sh
set -eu

cd /var/www/html

PORT="${PORT:-10000}"
case "$PORT" in
    ''|*[!0-9]*)
        echo "PORT invalide : un nombre entre 1 et 65535 est attendu." >&2
        exit 1
        ;;
esac
if [ "${#PORT}" -gt 5 ] || [ "$PORT" -lt 1 ] || [ "$PORT" -gt 65535 ]; then
    echo "PORT invalide : un nombre entre 1 et 65535 est attendu." >&2
    exit 1
fi
export PORT

# Modifier uniquement le premier Listen (HTTP) ; conserver les directives TLS.
awk -v port="$PORT" '
    !done && tolower($0) ~ /^[[:space:]]*listen[[:space:]]+[0-9]+[[:space:]]*$/ {
        print "Listen " port
        done = 1
        next
    }
    { print }
    END { if (!done) exit 1 }
' /etc/apache2/ports.conf > /tmp/mecano-ports.conf
cat /tmp/mecano-ports.conf > /etc/apache2/ports.conf
rm -f /tmp/mecano-ports.conf

sed -ri "s|(<VirtualHost[[:space:]]+[^>]*:)[0-9]+([[:space:]]*>)|\1${PORT}\2|gI" /etc/apache2/sites-available/000-default.conf

# Render fournit automatiquement l'adresse publique du service.
if [ -z "${APP_URL:-}" ] && [ -n "${RENDER_EXTERNAL_URL:-}" ]; then
    export APP_URL="$RENDER_EXTERNAL_URL"
fi

if [ "${APP_ENV:-}" = "production" ] && [ -z "${APP_KEY:-}" ]; then
    echo "APP_KEY est obligatoire en production." >&2
    exit 1
fi

# Relire les variables actuelles, même après un redémarrage du même conteneur.
php artisan config:clear --no-interaction

attempt=1
# Neon peut mettre quelques secondes à sortir de veille : jusqu'à environ 90 secondes.
max_attempts=31
until php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
try {
    Illuminate\Support\Facades\DB::connection()->getPdo();
} catch (Throwable $e) {
    exit(1);
}
'; do
    if [ "$attempt" -ge "$max_attempts" ]; then
        echo "Base de données indisponible après $max_attempts tentatives. Vérifiez DB_CONNECTION et DB_URL." >&2
        exit 1
    fi
    echo "Base de données indisponible (tentative $attempt/$max_attempts), nouvel essai dans 3 secondes." >&2
    attempt=$((attempt + 1))
    sleep 3
done

php artisan migrate --force --no-interaction

if [ ! -L public/storage ]; then
    if [ -e public/storage ]; then
        echo "public/storage existe déjà et n'est pas un lien symbolique ; contenu conservé." >&2
        exit 1
    fi
    php artisan storage:link --no-interaction
fi

if [ -n "${ADMIN_EMAIL:-}" ] && [ -n "${ADMIN_PASSWORD:-}" ]; then
    php artisan db:seed --class='Database\Seeders\SuperAdminSeeder' --force --no-interaction
else
    echo "ADMIN_EMAIL ou ADMIN_PASSWORD absent : création du super administrateur ignorée."
fi

php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction
php artisan event:cache --no-interaction

if [ "$#" -eq 0 ]; then
    set -- apache2-foreground
fi
exec "$@"
