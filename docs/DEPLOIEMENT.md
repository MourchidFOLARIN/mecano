# Guide de déploiement en production — Mecano

Ce guide permet de déployer le monolithe Laravel (`apps/api`) sur l'hébergeur de votre choix (VPS Linux ou PaaS Docker comme Render / Railway) sans dépendance à un fournisseur spécifique.

> **Important :** aucune donnée commerciale fictive (nom d'entreprise, numéro WhatsApp, adresse, domaine) n'est préconfigurée. Tous les réglages métier se saisissent dans le back-office (`/{ADMIN_PATH}/parametres`) après le déploiement.

---

## 1. Décisions à prendre avant la mise en ligne

- **Hébergement** : VPS Linux (Nginx + PHP 8.4-FPM) ou PaaS conteneurisé (Render, Railway, Fly.io, Coolify).
- **Nom de domaine & DNS** : pointer `<DOMAINE_PRODUCTION>` vers le serveur et activer HTTPS (Let's Encrypt ou TLS géré par le PaaS).
- **Base de données** : PostgreSQL (recommandé) ou MySQL managé.
- **Stockage des photos** : disque local persistant (`VEHICLE_MEDIA_DISK=public` + `storage:link`) sur VPS unique, ou stockage objet S3 / Cloudflare R2 (`VEHICLE_MEDIA_DISK=s3`) obligatoire si le système de fichiers est éphémère (Render/Railway) ou multi-instances.
- **Service e-mail (SMTP)** : requis pour les liens de réinitialisation de mot de passe et les notifications de nouvelles demandes.
- **Identité & contact** : nom de l'entreprise, numéro WhatsApp professionnel, message prérempli, adresse, ville, horaires et textes légaux (CGU, confidentialité) à renseigner dans `/{ADMIN_PATH}/parametres`.

---

## 2. Checklist de mise en production

Voir également la checklist sécurité détaillée dans [docs/SECURITE.md](SECURITE.md).

- [ ] Copier `apps/api/.env.production.example` vers `apps/api/.env` (`chmod 600`) et renseigner toutes les valeurs réelles.
- [ ] Vérifier `APP_ENV=production` et **`APP_DEBUG=false`**.
- [ ] Générer une clé unique : `php artisan key:generate --force` (ne jamais la commettre).
- [ ] Personnaliser `ADMIN_PATH` (ex. `gestion-parc` sans `/` initial).
- [ ] Configurer la base de données (`DB_CONNECTION`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).
- [ ] Configurer le stockage : `php artisan storage:link` (si `public`) ou identifiants `AWS_*` (si `s3`/R2).
- [ ] Configurer l'envoi d'e-mails (`MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`).
- [ ] Exécuter les migrations : `php artisan migrate --force`.
- [ ] Créer le premier super-administrateur (une seule fois) avec des identifiants forts passés en variables temporaires, **sans les conserver dans `.env`** :
  ```bash
  ADMIN_NAME="<NOM_SUPER_ADMIN>" \
  ADMIN_EMAIL="<EMAIL_SUPER_ADMIN>" \
  ADMIN_PASSWORD="<MOT_DE_PASSE_FORT>" \
  php artisan db:seed --class=DatabaseSeeder --force
  ```
  *(Ne jamais exécuter `DemoSeeder` en production.)*
- [ ] Construire les assets frontend : `npm ci && npm run build`.
- [ ] Activer les caches Laravel : `php artisan config:cache && php artisan route:cache && php artisan view:cache`.
- [ ] Activer HTTPS (redirection 301) ; HSTS (`Strict-Transport-Security`) et `SESSION_SECURE_COOKIE=true` s'activent automatiquement en `APP_ENV=production`.
- [ ] Configurer le planificateur (`cron`) et, si `QUEUE_CONNECTION=database`, un worker persistant (`php artisan queue:work --tries=3 --timeout=90`).
- [ ] Mettre en place une sauvegarde quotidienne chiffrée de la base de données et des photos (voir [docs/EXPLOITATION.md](EXPLOITATION.md)).

---

## 3. Option A — Déploiement sur VPS Linux (Nginx + PHP 8.4-FPM)

### Prérequis serveur
- Ubuntu 24.04 / Debian 12+, Nginx, PHP 8.4-FPM (`php8.4-fpm`, `php8.4-pgsql`/`mysql`, `php8.4-gd`, `php8.4-mbstring`, `php8.4-xml`, `php8.4-curl`, `php8.4-intl`, `php8.4-bcmath`, `php8.4-zip`), Composer 2, Node.js 22, Certbot.

### Déploiement idempotent
Un script dédié est fourni à la racine du dépôt :
```bash
./scripts/deploy.sh
# Avec page de maintenance pendant les migrations :
./scripts/deploy.sh --maintenance
```

### Exemple de configuration Nginx
```nginx
server {
    listen 443 ssl http2;
    server_name <DOMAINE_PRODUCTION>;
    root /var/www/mecano/apps/api/public;
    index index.php;

    client_max_body_size 12M;
    server_tokens off;

    # Empêcher toute exécution PHP dans les médias uploadés
    location ~* ^/storage/.*\.php$ {
        deny all;
    }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### Tâche planifiée (cron) et worker de file d'attente
```cron
* * * * * www-data cd /var/www/mecano/apps/api && php artisan schedule:run >> /dev/null 2>&1
```
Si vous utilisez `QUEUE_CONNECTION=database`, gérez `php artisan queue:work --sleep=3 --tries=3 --max-time=3600` via Supervisor ou `systemd`.

---

## 4. Option B — Déploiement Docker / PaaS (Render, Railway, etc.)

Un `apps/api/Dockerfile` multi-étapes prêt pour la production est fourni :
- Étape 1 : build Vite (`npm ci && npm run build`) ;
- Étape 2 : dépendances PHP sans dev (`composer install --no-dev --optimize-autoloader`) ;
- Étape 3 : `php:8.4-apache` avec extensions PHP 8.4 (dont `gd` + WebP, `pdo_pgsql`, `pdo_mysql`, `intl`, `bcmath`, `opcache`), `DocumentRoot` sur `public/`, `expose_php=Off`, port configurable `${PORT:-10000}` et `HEALTHCHECK` sur `/up`.

### Build et exécution locale Docker
```bash
docker build -t mecano-api:latest apps/api
docker run -p 10000:10000 --env-file apps/api/.env mecano-api:latest
```

### Démarrage automatique du conteneur

Le script `apps/api/docker/entrypoint.sh` configure le port Apache selon `PORT` (10000 par défaut), attend la base de données (jusqu'à environ 90 secondes, pour tolérer le réveil de Neon), exécute `php artisan migrate --force`, crée le lien `public/storage` s'il manque, puis reconstruit les caches de configuration, de routes, de vues et d'événements avant de lancer Apache. Si une étape échoue, le conteneur s'arrête.

Si `ADMIN_EMAIL` et `ADMIN_PASSWORD` sont tous les deux définis, le conteneur crée le premier super administrateur. Un compte existant n'est jamais modifié : son mot de passe, son rôle et son état sont conservés. Si un super administrateur existe déjà, aucun autre n'est créé. Aucune donnée de démonstration n'est ajoutée.

### Render avec Neon PostgreSQL

Le fichier `render.yaml` à la racine du dépôt décrit un service web Docker gratuit à Francfort (`rootDir: apps/api`, contrôle de santé `/up`). La base de données est un projet **Neon PostgreSQL 17** distinct, de préférence dans la région AWS `eu-central-1` (Francfort).

1. Créer le projet Neon et copier l'URL de connexion depuis **Connect**. La connexion directe (sans `-pooler` dans le nom d'hôte) est recommandée par Neon pour les migrations. Conserver `?sslmode=require`.
2. Générer localement une clé Laravel avec `php artisan key:generate --show` (valeur `base64:...`). La conserver : la changer rend les données chiffrées et les sessions illisibles.
3. Dans Render, choisir **New → Blueprint**, sélectionner le dépôt et la branche à déployer. Pour une création manuelle : **Web Service**, runtime **Docker**, **Root Directory** `apps/api`, région **Frankfurt**, **Health Check Path** `/up`.
4. Renseigner les variables ci-dessous. Ne pas définir de commande de pré-déploiement ni remplacer la commande de démarrage : le conteneur s'initialise seul, y compris sur le plan gratuit sans accès shell.
5. Se connecter au back-office, puis supprimer `ADMIN_PASSWORD` et `ADMIN_EMAIL` des variables Render si souhaité.

Variables obligatoires :

| Variable | Valeur | Secrète |
|---|---|---|
| `APP_ENV` | `production` | Non |
| `APP_DEBUG` | `false` | Non |
| `APP_KEY` | Clé générée manuellement, au format `base64:...` | Oui |
| `DB_CONNECTION` | `pgsql` | Non |
| `DB_URL` | `postgresql://<UTILISATEUR>:<MOT_DE_PASSE>@<HOTE_NEON>/<BASE>?sslmode=require` | Oui |
| `DB_SSLMODE` | `require` | Non |
| `LOG_CHANNEL` | `stderr` | Non |
| `ADMIN_EMAIL` | Adresse e-mail du premier super administrateur | Oui |
| `ADMIN_PASSWORD` | Mot de passe fort du premier super administrateur (12 caractères minimum) | Oui |

Les autres variables (sessions, cache, cookies sécurisés, `PORT=10000`) sont définies dans `render.yaml`. `ADMIN_PATH` vaut `admin` et `ADMIN_NAME` vaut `Super administrateur` par défaut ; ils sont modifiables. Si `APP_URL` n'est pas défini, le conteneur utilise `RENDER_EXTERNAL_URL`, fourni automatiquement par Render. Pour un domaine personnalisé, définir `APP_URL=https://<DOMAINE_PERSONNALISE>`.

Photos et e-mails :

- Le disque de Render est éphémère. Avant d'ajouter des photos en production, définir `VEHICLE_MEDIA_DISK=s3` et ajouter `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY` (secrets), `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_URL`, et si nécessaire `AWS_ENDPOINT` et `AWS_USE_PATH_STYLE_ENDPOINT`.
- Le plan gratuit de Render bloque les ports SMTP 25, 465 et 587. Le Blueprint utilise `MAIL_MAILER=log` : aucun e-mail n'est envoyé. Pour activer la réinitialisation du mot de passe et les notifications, configurer un fournisseur SMTP acceptant un autre port (par exemple 2525) ou un transport API, avec `MAIL_FROM_ADDRESS`.
- `QUEUE_CONNECTION=sync` : le plan gratuit ne fournit pas de worker persistant.

Limites du plan gratuit Render : le service s'endort après 15 minutes d'inactivité et met environ une minute à redémarrer.

### Railway

1. Connecter le dépôt GitHub, définir le répertoire racine (`Root Directory`) sur `apps/api` et le mode `Dockerfile`.
2. Provisionner une base PostgreSQL et définir `DB_CONNECTION=pgsql` et `DB_URL`.
3. Configurer `VEHICLE_MEDIA_DISK=s3` (Cloudflare R2 ou S3) afin que les photos survivent aux redéploiements.
4. Le conteneur exécute lui-même les migrations et les caches au démarrage ; aucune commande de pré-déploiement n'est nécessaire.
5. Définir le Health Check Path sur `/up`.

---

## 5. Vérifications après déploiement

1. `GET https://<DOMAINE_PRODUCTION>/up` retourne `200 OK`.
2. `GET https://<DOMAINE_PRODUCTION>/robots.txt` exclut `/{ADMIN_PATH}` et référence `sitemap.xml`.
3. `GET https://<DOMAINE_PRODUCTION>/sitemap.xml` retourne un XML valide.
4. Vérifier les en-têtes HTTP (`Content-Security-Policy`, `Strict-Transport-Security`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, absence de `X-Powered-By`).
5. Se connecter sur `https://<DOMAINE_PRODUCTION>/{ADMIN_PATH}/login`, puis configurer les informations commerciales et le numéro WhatsApp dans `Paramètres`.
