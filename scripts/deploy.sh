#!/usr/bin/env bash
# Script de déploiement idempotent pour Mecano (apps/api).
# Usage :
#   ./scripts/deploy.sh                # déploiement standard sans coupure
#   ./scripts/deploy.sh --maintenance  # active php artisan down pendant les migrations

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
APP_DIR="${ROOT_DIR}/apps/api"
USE_MAINTENANCE=false

for arg in "$@"; do
  case "$arg" in
    --maintenance) USE_MAINTENANCE=true ;;
    *)
      echo "Option inconnue : $arg (options supportées : --maintenance)" >&2
      exit 1
      ;;
  esac
done

cd "$APP_DIR"

if [ ! -f .env ]; then
  echo "Erreur : apps/api/.env est introuvable. Copiez apps/api/.env.production.example et renseignez-le." >&2
  exit 1
fi

# Garde de sécurité : refuser APP_DEBUG=true en environnement production
if grep -Eq '^APP_ENV=production' .env && grep -Eq '^APP_DEBUG=true' .env; then
  echo "Erreur : APP_DEBUG=true est interdit lorsque APP_ENV=production." >&2
  exit 1
fi

cleanup() {
  if [ "$USE_MAINTENANCE" = true ]; then
    php artisan up || true
  fi
}
trap cleanup EXIT

if [ "$USE_MAINTENANCE" = true ]; then
  echo "==> Activation du mode maintenance"
  php artisan down --retry=60 || true
fi

echo "==> Installation des dépendances PHP (production)"
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

echo "==> Build des assets frontend (Vite)"
npm ci
npm run build

echo "==> Lien symbolique de stockage (idempotent)"
if [ ! -L public/storage ]; then
  php artisan storage:link || true
fi

echo "==> Exécution des migrations de base de données"
php artisan migrate --force

echo "==> Reconstruction des caches Laravel"
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "==> Déploiement terminé avec succès."
