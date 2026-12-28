# Mecano — Plateforme de vente de véhicules

Plateforme web complète de présentation et de gestion de véhicules à la vente, construite sous forme de **monolithe Laravel 13** (Blade + Livewire 4 + Tailwind CSS + Vite + Chart.js) dans `apps/api`.

Toutes les informations commerciales (nom, numéro WhatsApp, adresse, horaires, textes légaux) sont configurables depuis le back-office (`site_settings`) : aucune donnée commerciale fictive n'est codée en dur.

---

## Aperçu

| Vitrine (desktop) | Fiche véhicule | Back-office (tableau de bord) |
|---|---|---|
| ![Accueil desktop](docs/images/home-desktop.png) | ![Fiche véhicule](docs/images/vehicle-desktop.png) | ![Tableau de bord admin](docs/images/admin-dashboard-desktop.png) |

---

## Stack technique

- **Backend** : PHP 8.4, Laravel 13, Livewire 4
- **Frontend** : Blade, Tailwind CSS 4, Vite 8, Chart.js, police Manrope auto-hébergée
- **Base de données** : SQLite (développement / tests), PostgreSQL ou MySQL (production)
- **Stockage médias** : disque local `public` par défaut ou compatible S3 / Cloudflare R2 (`VEHICLE_MEDIA_DISK=s3`)
- **Qualité & CI** : PHPUnit 12, Larastan / PHPStan (niveau 5), Laravel Pint, GitHub Actions

---

## Fonctionnalités principales

### Vitrine publique
- Page d'accueil dynamique (véhicules à la une, annonces récentes, recherche rapide).
- Catalogue interactif Livewire : recherche texte, filtres marque/modèle/prix/année/kilométrage/carburant/transmission/carrosserie/état/disponibilité, tri, pagination, URL partageables.
- Fiche véhicule détaillée : galerie photos + lightbox, prix en FCFA (`XOF`), prix barré automatique pendant les périodes promotionnelles, caractéristiques, équipements, véhicules similaires.
- Prise de contact : formulaire de demande protégé contre le spam (honeypot + rate-limit) et bouton WhatsApp avec message prérempli (masqué tant qu'aucun numéro n'est configuré).
- SEO complet : métadonnées dynamiques, canonical, Open Graph, Twitter Cards, JSON-LD (`Car`, `Offer`, `BreadcrumbList`, `AutoDealer` uniquement depuis `site_settings`), `sitemap.xml` et `robots.txt` dynamiques, pages `404` et `500` dédiées.

### Back-office (`/{ADMIN_PATH}`)
- Authentification durcie : chemin `ADMIN_PATH` configurable, limitation de débit (connexion + réinitialisation mot de passe), expiration d'inactivité, comptes actifs/désactivés.
- Rôles **Super administrateur** et **Administrateur** (Policies + protection du dernier super-admin).
- Gestion des véhicules : création/édition, statuts (Brouillon, Disponible, Réservé, Vendu), promotions datées, duplication en brouillon, archivage logique (`SoftDeletes`).
- Gestion multi-photos : vérification MIME réelle, ré-encodage GD anti-EXIF/polyglottes, génération automatique de miniatures et variantes WebP (`480w` / `1600w`), réordonnancement et photo principale.
- Demandes clients (leads) : filtrage, statuts de suivi, notes internes, notification e-mail optionnelle, export CSV sécurisé (anti-injection de formules).
- Suivi des **clics WhatsApp** (dédupliqués, sans jamais prétendre lire les conversations ni compter un clic comme un message envoyé) et statistiques sur 7 / 30 / 90 jours.
- Journal d'activité complet et panneau de paramètres du site.

---

## Installation locale

### Prérequis
- PHP **8.4+** avec extensions : `pdo_sqlite` (ou `pdo_pgsql`/`pdo_mysql`), `mbstring`, `xml`, `ctype`, `curl`, `zip`, `bcmath`, `intl`, `gd` (avec support WebP)
- Composer 2.x
- Node.js 22+ et npm

### Étapes
```bash
cd apps/api
cp .env.example .env
composer install
php artisan key:generate
touch database/database.sqlite
npm ci && npm run build

# Migrations et création du super administrateur (aucun mot de passe par défaut)
ADMIN_NAME="Super administrateur" \
ADMIN_EMAIL="<VOTRE_EMAIL_ADMIN>" \
ADMIN_PASSWORD="<MOT_DE_PASSE_FORT_12_CARACTERES_MIN>" \
php artisan migrate --seed

# Optionnel : données de démonstration locales uniquement (ne jamais lancer en production)
php artisan db:seed --class=DemoSeeder

# Lien symbolique de stockage local
php artisan storage:link

# Lancer le serveur local
php artisan serve
```

L'application est accessible sur `http://localhost:8000` et le back-office sur `http://localhost:8000/admin` (ou `/{ADMIN_PATH}`).

---

## Variables d'environnement principales

Fichiers modèles : `apps/api/.env.example` (local) et `apps/api/.env.production.example` (production).

| Variable | Rôle | Valeur par défaut / exemple |
|---|---|---|
| `APP_ENV` / `APP_DEBUG` | Environnement et mode debug | `local`/`true` en dev, **`production`/`false`** en prod |
| `APP_KEY` | Clé de chiffrement Laravel | Générée via `php artisan key:generate` |
| `APP_URL` | URL publique canonique | `http://localhost:8000` (prod : `https://<DOMAINE>`) |
| `DB_CONNECTION` | Pilote base de données | `sqlite` (prod : `pgsql` ou `mysql`) |
| `ADMIN_PATH` | Préfixe URL du back-office (sans `/` initial) | `admin` |
| `ADMIN_EMAIL` / `ADMIN_PASSWORD` | Identifiants du super-admin pour `SuperAdminSeeder` | Obligatoires lors du seeding, à retirer ensuite |
| `ADMIN_SESSION_TIMEOUT` | Expiration d'inactivité admin (minutes) | `30` |
| `VEHICLE_MEDIA_DISK` | Disque de stockage des photos (`public` ou `s3`) | `public` |
| `VEHICLE_MEDIA_MAX_KB` | Taille maximale d'une image (Ko) | `5120` |
| `SESSION_SECURE_COOKIE` | Cookie de session HTTPS uniquement | `true` en production |
| `MAIL_MAILER` / `MAIL_*` | Envoi des e-mails (reset mot de passe, alertes leads) | `log` en local, `smtp` en prod |
| `CURRENCY_CODE` / `CURRENCY_LABEL` | Devise d'affichage (entiers) | `XOF` / `FCFA` |

---

## Qualité, tests et analyse statique

Depuis `apps/api/` :
```bash
# Suite de tests PHPUnit (63 tests / 440 assertions)
php artisan test

# Analyse statique Larastan / PHPStan (niveau 5, 0 erreur)
./vendor/bin/phpstan analyse --no-progress

# Formatage du code (Laravel Pint)
./vendor/bin/pint --test

# Audits de sécurité des dépendances
composer audit
npm audit

# Build frontend de production
npm run build
```

---

## Documentation

| Document | Contenu |
|---|---|
| [docs/DEPLOIEMENT.md](docs/DEPLOIEMENT.md) | Checklist production, déploiement VPS (Nginx/PHP-FPM) et Docker/PaaS, script `scripts/deploy.sh` |
| [docs/GUIDE_ADMIN.md](docs/GUIDE_ADMIN.md) | Guide d'utilisation du back-office pour les administrateurs non techniques |
| [docs/EXPLOITATION.md](docs/EXPLOITATION.md) | Maintenance courante, journaux, mises à jour, sauvegardes et restauration |
| [docs/SECURITE.md](docs/SECURITE.md) | Menaces, revue OWASP Top 10, CSP/en-têtes HTTP et checklist sécurité production |
| [CHANGELOG.md](CHANGELOG.md) | Historique détaillé des phases 1 à 10 |
| [docs/README.md](docs/README.md) | Documentation d'architecture initiale, ADR, conventions et contexte projet |
