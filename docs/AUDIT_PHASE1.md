# Audit technique — Phase 1

**Dépôt audité :** [MourchidFOLARIN/mecano](https://github.com/MourchidFOLARIN/mecano)  
**Branche :** `main` (`51538a0`)  
**Date :** 27 décembre 2026  
**Périmètre :** diagnostic uniquement. Aucune modification de code applicatif.

Ce document décrit l’état réel du dépôt, l’écart avec la documentation et avec la mission de plateforme de vente automobile, puis un plan de reprise. Aucune information commerciale réelle (nom d’enseigne, numéro WhatsApp, ville, photos) n’est inventée : tout cela devra venir de réglages configurables.

---

## 1. Synthèse

Le dépôt `main` contient deux choses distinctes :

1. Une **documentation d’architecture très complète** (`docs/`), rédigée comme source de vérité d’un projet nommé Mecano : vente de véhicules d’occasion, atelier, blog, pipeline médias.
2. Un **squelette Laravel 13** dans `apps/api/`, sans métier, sans API, sans vitrine, sans back-office.

Rien de ce que la mission demande n’est implémenté sur `main` : pas de catalogue, pas de fiche véhicule, pas d’authentification métier, pas de leads, pas de réglages. La page d’accueil Laravel répond **HTTP 500**. Les tests Feature échouent. La CI GitHub échoue.

Un travail plus avancé existe **hors de `main`**, dans le fork [TEAM-D-EXCELLENCE/mecano](https://github.com/TEAM-D-EXCELLENCE/mecano) et dans les PR ouvertes [#1](https://github.com/MourchidFOLARIN/mecano/pull/1) et [#2](https://github.com/MourchidFOLARIN/mecano/pull/2). Ce code n’a pas été fusionné. Il ne doit pas être considéré comme l’état du projet, mais il doit être relu avant toute réécriture.

**Verdict :** conserver Laravel 13, PHP, le monorepo `apps/` et une grande partie des décisions documentées (prix entiers en FCFA, marques en référentiel, slug immuable, annonce vendue encore en ligne, WhatsApp configurable). En revanche, l’architecture à trois applications (API JSON + Next.js vitrine + Next.js admin) a été justifiée par une équipe de deux spécialistes. Pour une reprise portée par un développeur Laravel, un **monolithe Laravel** (vitrine Blade + back-office Livewire ou équivalent) est le chemin le plus cohérent, sous réserve de validation. L’ADR 0001 prévoit déjà cette reconsidération si l’équipe devient un seul développeur fullstack.

---

## 2. Stack, versions, outils

### 2.1 Ce qui est réellement dans `main`

| Élément | Version constatée | Source |
|---|---|---|
| PHP (contrainte Composer) | `^8.3` | `apps/api/composer.json` |
| PHP réellement requis par le lock | **≥ 8.4.1** | `composer.lock` (paquets Symfony 8.1) |
| Laravel | **13.29.0** (`^13.17`) | `composer.lock` |
| Symfony HTTP / Console | 8.1.x | `composer.lock` |
| PHPUnit | 12.5.33 | `composer.lock` |
| Laravel Pint | 1.30.5 | `composer.lock` |
| Laravel Tinker | 3.0.2 | `composer.lock` |
| Node (machine d’audit) | 22.x | environnement |
| Vite | 8.4.6 après install | `apps/api/package.json` (`^8.0.0`) |
| Tailwind CSS | 4.3.5 après install | `apps/api/package.json` (`^4.0.0`) |
| Base locale par défaut | SQLite | `apps/api/.env.example` |
| Base prévue par la doc | MySQL 8, `utf8mb4_unicode_ci` | `docs/01-architecture/03-modele-de-donnees.md` |

Absents de `composer.json` alors que la doc les exige : `laravel/sanctum`, Pest, Larastan.

`apps/api/package-lock.json` n’est **pas** versionné. Les règles du dépôt demandent pourtant de toujours committer les lockfiles.

### 2.2 Ce que la documentation prévoit, et qui n’existe pas dans `main`

| Couche | Prévu | Présent sur `main` |
|---|---|---|
| `apps/web` | Next.js, React, TypeScript, Tailwind, shadcn/ui | Non |
| `apps/admin` | Next.js + BFF | Non |
| `openapi.yaml` | Contrat à la racine | Non |
| `.github/CODEOWNERS` | Cité par les conventions | Non |
| CI Pint / Larastan / commits | Décisions D18–D20 | Non |

### 2.3 Écart de version PHP

`composer.json` annonce PHP `^8.3`, mais `composer install` échoue sous PHP 8.3.6 : le lock exige PHP ≥ 8.4.1. La documentation cible PHP 8.4. Il faudra aligner la contrainte Composer sur `^8.4` dès la phase d’architecture, sans changer de framework.

---

## 3. Architecture et arborescence

```
.
├── apps/
│   └── api/                 Squelette Laravel 13 (seule application)
├── docs/                    Spécifications, ADR, conventions, planning
└── .github/workflows/
    └── laravel.yml          CI cassée (voir § 6)
```

Le monorepo prévu (`apps/api`, `apps/web`, `apps/admin`, `openapi.yaml`) n’est amorcé qu’à moitié : seul `apps/api` existe, et il n’a pas encore été transformé en API. `routes/api.php` est absent. `bootstrap/app.php` n’enregistre que `web.php`, `console.php` et le health check `/up`.

Il n’y a pas de `.gitignore` à la racine. Le `.gitignore` Laravel vit uniquement dans `apps/api/`.

`apps/api/README.md`, `CHANGELOG.md`, `AGENTS.md` et `CLAUDE.md` sont ceux du squelette Laravel, pas ceux du projet Mecano.

---

## 4. Fonctionnalités déjà présentes

Sur `main`, les seules capacités opérationnelles sont celles du framework :

- Démarrage de Laravel 13.
- Health check `GET /up` → 200.
- Migrations Laravel par défaut : `users`, `password_reset_tokens`, `sessions`, `cache`, `jobs`.
- Factory `UserFactory` et seeder qui crée `Test User` / `test@example.com` (mot de passe factory Laravel, hash bcrypt `$2y$`).
- Pint passe (`./vendor/bin/pint --test`).
- Test unitaire d’exemple : `assertTrue(true)`.

Aucune fonctionnalité métier de la mission n’est commencée dans le code de `main`.

---

## 5. Fonctionnalités inachevées, bugs, exécution réelle

### 5.1 Installation et lancement (réalisés pendant l’audit)

Environnement d’audit : PHP 8.4.28, Composer 2.11.4, SQLite.

| Commande | Résultat |
|---|---|
| `composer install` sous PHP 8.3 | Échec : lock incompatible |
| `composer install` sous PHP 8.4 | Succès, 109 paquets |
| `php artisan migrate` | Succès, 3 migrations Laravel |
| `php artisan db:seed` | Succès, 1 utilisateur de démo |
| `php artisan serve` | Démarre sur le port 8000 |
| `GET /up` | **200** |
| `GET /` | **500** — `View [welcome] not found` |
| `GET /api/v1/health` | **404** JSON, avec trace si `APP_DEBUG=true` |
| `GET /admin` | **404** |
| `php artisan test` | **1 succès, 1 échec** |
| `npm run build` | **Échec** : `resources/css/app.css` et `resources/js/app.js` introuvables |
| `php artisan route:list` | 4 routes : `/`, `/up`, `storage/{path}` GET et PUT |

Le dossier `apps/api/resources/` est entièrement absent. `routes/web.php` appelle pourtant `view('welcome')`. `vite.config.js` pointe vers des fichiers CSS/JS qui n’existent pas. `public/favicon.ico` est un fichier vide (0 octet).

Le test Feature `Tests\Feature\ExampleTest` attend 200 sur `/` et reçoit 500.

MySQL n’était pas installé sur la machine d’audit. Les migrations ont été vérifiées sur SQLite, ce qui correspond au `.env.example` actuel, pas à la cible MySQL 8 de la documentation.

### 5.2 CI GitHub

Le workflow [`.github/workflows/laravel.yml`](../.github/workflows/laravel.yml) a tourné une fois sur `main` et a **échoué** ([run 52176608583](https://github.com/MourchidFOLARIN/mecano/actions/runs/52176608583)) :

- PHP **8.0**, alors que Laravel 13 exige au minimum 8.3 et que le lock exige 8.4.
- Commandes lancées à la **racine** du dépôt, alors que l’application est dans `apps/api`.
- `.env.example` introuvable, puis `composer install` en échec.

Le workflow Laravel d’origine existe encore sous `apps/api/.github/workflows/tests.yml`. GitHub Actions n’exécute que `.github/` à la racine : ce fichier n’est donc jamais lancé. Il cible `master` et `*.x`, pas `main`.

### 5.3 Écart documentation / code

La documentation décrit un système complet (jalons M0 à M4). Le code de `main` n’atteint même pas M0 : pas de Sanctum, pas de `/api/v1/health`, pas de login, pas de Next.js, pas d’OpenAPI.

Les écarts E1 à E7 au cahier des charges d’août 2026 sont tous marqués « à valider par le client ». Le CDC lui-même (`cahier_des_charges.docx`, cité par les règles du dépôt) n’est pas dans le dépôt.

---

## 6. Routes, contrôleurs, modèles, vues, config

### 6.1 Routes

`apps/api/routes/web.php` :

```php
Route::get('/', function () {
    return view('welcome');
});
```

`apps/api/routes/console.php` : commande `inspire` du squelette.

Aucune route API, admin, catalogue ou authentification.

### 6.2 Contrôleurs, modèles, vues

- Contrôleur : uniquement `App\Http\Controllers\Controller` vide.
- Modèle : uniquement `App\Models\User`.
- Vues : aucune. `resources/views` n’existe pas. La documentation demande d’ailleurs de supprimer les vues **si** l’on retient l’API JSON découplée. Dans l’état actuel, la route `/` dépend d’une vue absente : c’est un squelette incomplet, pas une API.

### 6.3 Configuration

Fichiers présents : `app`, `auth`, `cache`, `database`, `filesystems`, `logging`, `mail`, `queue`, `session`.

Points notables :

- `APP_NAME=Laravel`, locale `en`, `APP_DEBUG=true` dans `.env.example`.
- `DB_CONNECTION=sqlite`.
- Session, cache et queue en base — cohérent pour un démarrage, à revoir pour MySQL en production.
- Pas de `config/cors.php` publié, pas de `config/sanctum.php`, pas de `config/media.php`.
- CORS Laravel par défaut : la réponse 404 JSON de `/api/v1/health` renvoie `Access-Control-Allow-Origin: *`. La doc sécurité interdit le joker, y compris en développement.
- `public/robots.txt` autorise tout (`Disallow:` vide).
- Stockage fichiers : disques `local` et `public` Laravel, aucun Cloudinary ni S3 configuré dans le code.

---

## 7. Base de données

Après `migrate` + `seed` sur SQLite :

| Table | Rôle | Données |
|---|---|---|
| `users` | Compte Laravel | 1 ligne de démo après seed |
| `password_reset_tokens` | Reset Laravel | vide |
| `sessions` | Sessions | vide hors trafic |
| `cache`, `cache_locks` | Cache | vide |
| `jobs`, `job_batches`, `failed_jobs` | File d’attente | vide |
| `migrations` | Historique | 3 migrations |

Aucune table métier : pas de `cars` / `vehicles`, `brands`, `media`, `leads`, `settings`, `roles`.

La documentation décrit déjà un modèle cible (`brands`, `cars`, `media`, `car_events`, `settings`, `services`, `posts`, `media_enhancements`, `integration_quotas`). Ce modèle n’est pas migré sur `main`. Il ne couvre pas non plus tout le besoin actuel : leads, rôles, journal d’activité, prix promo, équipements, catégories.

---

## 8. Sécurité

Constats sur le code actuel, pas sur une application métier (il n’y en a pas encore) :

| Sujet | Constat | Gravité actuelle |
|---|---|---|
| Page d’accueil | 500, et avec `APP_DEBUG=true` la page d’erreur expose la stack (~888 Ko de HTML) | Élevée dès qu’un environnement debug est exposé |
| 404 API | JSON avec `exception`, `file`, `trace` si debug | Élevée en production si `APP_DEBUG` reste vrai |
| CORS | `Access-Control-Allow-Origin: *` sur les réponses JSON | Moyenne, à fermer avant toute API publique |
| Auth | Aucune authentification métier, aucun rate limiting login | Le risque apparaîtra dès le back-office |
| CSRF | Middleware web Laravel actif (`PreventRequestForgery`) | Socle correct pour des formulaires Blade |
| Mots de passe | Cast `hashed` sur `User`, bcrypt rounds 12 | Socle correct |
| Uploads | Aucune validation, aucun stockage métier | À concevoir avant le premier upload |
| Secrets | Aucun secret dans le dépôt. `.env` ignoré dans `apps/api` | Correct |
| Headers | Pas de CSP, HSTS, `X-Frame-Options` applicatifs | À ajouter en phase sécurité |
| `robots.txt` | Tout autorisé | Acceptable pour une vitrine, pas pour un admin |
| Session cookie | `httponly`, `samesite=lax` observés | Socle Laravel correct |
| Compte seed | Utilisateur de démo uniquement après seed local, pas de hash commité | Ne pas seeder ainsi en production |

La documentation sécurité (BFF, cookie httpOnly, Sanctum, limitation de débit) n’est pas implémentée. Elle reste une bonne base **si** l’architecture découplée est conservée. Dans un monolithe Laravel, la session serveur + CSRF + policies remplacent le BFF, avec un niveau de sécurité adapté à un back-office unique.

Le scénario de menace déjà identifié par la doc reste le bon : un compte admin compromis peut changer le numéro WhatsApp et détourner tous les prospects. Toute reprise doit protéger ce réglage (auth forte, journal d’activité, confirmation).

---

## 9. Documentation `docs/`

La documentation est le vrai actif du dépôt. Elle est structurée, datée (arbitrage du 25 août 2026) et largement utilisable.

| Dossier | Rôle | Qualité | Écart avec `main` |
|---|---|---|---|
| `00-contexte/` | Glossaire, décisions, écarts CDC, traçabilité | Élevée | Le CDC source est absent |
| `01-architecture/` | Vue d’ensemble, modèle, médias, sécu, SEO, déploiement, 9 ADR | Élevée | Aucune de ces briques n’est codée |
| `02-conventions/` | Backend, frontend, tests, DoD, règles Git | Élevée | CI et CODEOWNERS absents |
| `03-api/` | Conventions REST | Élevée | `openapi.yaml` absent |
| `04-planning/` | M0–M4, backlog, risques | Élevée | M0 non commencé dans le code |

Points de la doc à **conserver** :

- Prix en FCFA entier, sans sous-unité.
- Marques en référentiel fermé, modèle en texte libre.
- Slug immuable.
- Annonce vendue encore visible, hors filtres par défaut.
- WhatsApp via `wa.me`, numéro dans les réglages, message construit côté serveur.
- Brouillon jamais public.
- Suppression logique des annonces.
- Photos : original jamais écrasé.
- Site en français.
- Pas de paiement en ligne.

Points de la doc à **réexaminer** avant de coder :

- Architecture 3 apps / Next.js / BFF / Vercel : justifiée pour 2 spécialistes, coûteuse pour un développeur Laravel seul.
- Devise ISO `XAF` : le Bénin utilise le franc CFA **XOF**. L’affichage « FCFA » peut rester, le code devise doit être confirmé.
- Fuseau `UTC` dans Laravel : l’affichage commercial devra utiliser le fuseau du pays, à confirmer.
- Un seul utilisateur admin, pas de reset mot de passe en V1 : la mission actuelle demande rôles super admin / admin, rate limiting **et** réinitialisation.
- Pas de leads, pas de journal d’activité, pas de prix promo, pas d’équipements : la mission actuelle les demande.
- Services, blog, PWA, amélioration IA, vidéos : présents dans la doc Mecano, absents ou secondaires dans la mission actuelle de plateforme de vente.
- Hébergement « serveur Excellence Team + Vercel » et domaines `garage.com` : placeholders, non confirmés.
- Nom de projet « Mecano » : nom de dépôt, pas nécessairement le nom commercial.

---

## 10. Travail hors `main` (fork et PR non fusionnées)

À ne pas confondre avec l’état de `main`.

| Source | État | Contenu observé |
|---|---|---|
| [PR #1](https://github.com/MourchidFOLARIN/mecano/pull/1) | Ouverte, 43 fichiers | Bootstrap Next.js `web`/`admin` encore au template « Create Next App », plus un début d’OpenAPI |
| [PR #2](https://github.com/MourchidFOLARIN/mecano/pull/2) | Ouverte, 433 fichiers, 35 commits | Propose de fusionner `TEAM-D-EXCELLENCE/mecano` `main` |
| [PR #3](https://github.com/MourchidFOLARIN/mecano/pull/3) | Brouillon | Notes Cloud Agent uniquement |
| Fork `TEAM-D-EXCELLENCE/mecano` | Dernier push 6 sept. 2026 | `apps/api`, `apps/web`, `apps/admin`, `openapi.yaml` |

Le fork contient notamment :

- API Laravel avec modèles `Car`, `Brand`, `Media`, `Photo`, `Video`, `Setting`, `Service`, `Post`, `CarEvent`, etc.
- Migrations métier (`brands`, `cars`, `media`, `car_events`, `settings`, `services`, `posts`, `media_enhancements`, `integration_quotas`).
- Vitrine Next : `/voitures`, fiche `[slug]`, blog, services, sitemap, robots, 404.
- Admin Next : connexion, BFF, véhicules, réglages, tableau de bord, articles, services.
- Docker pour l’API.

Ce fork **n’a pas été exécuté** pendant cet audit : il n’est pas dans `main`. La PR #2 contient aussi des artefacts qui ne devraient pas être fusionnés tels quels (`.next/`, traces de build). Avant toute reprise, il faudra un audit dédié de ce fork : ce qui marche, ce qui diverge du contrat, ce qui manque par rapport à la mission actuelle (leads, rôles, reset, promo, équipements).

Recommandation : **ne pas merger la PR #2 en l’état**. Soit on reprend le fork après revue, soit on repart de `main` en réutilisant la documentation. Dans les deux cas, `main` reste la base officielle tant que rien n’est fusionné.

---

## 11. Conserver, améliorer, refactoriser

| Élément | Décision | Justification |
|---|---|---|
| Laravel 13 + Composer lock | **Conserver** | Seul socle exécutable, version récente, cohérent avec le profil PHP/Laravel |
| PHP 8.4 | **Conserver / imposer** | Exigé par le lock, déjà cible de la doc |
| Monorepo `apps/` | **Conserver** | Même si une seule app Laravel suffit au début, le dossier `apps/api` peut rester le cœur |
| Documentation `docs/` | **Conserver, puis mettre à jour** | Meilleure spécification disponible. Elle devra refléter la mission actuelle et l’architecture retenue |
| Squelette Laravel (User, migrations auth) | **Conserver** | Base saine pour l’auth |
| Route `/` → vue `welcome` | **Refactoriser** | Cassée, et hors sujet métier |
| `resources/` manquant | **Corriger** selon l’architecture retenue | Soit vues Blade, soit API sans page HTML |
| Vite / Tailwind dans `apps/api` | **Améliorer** | Utile pour un monolithe Blade. Superflu si l’API ne rend aucun HTML |
| SQLite par défaut | **Améliorer** | Acceptable en local/tests. Production : MySQL 8 comme la doc |
| CI `laravel.yml` | **Refactoriser** | PHP 8.0, mauvais répertoire, échec systématique |
| Architecture 3 apps Next.js | **Reconsidérer, ne pas jeter sans décision** | Cohérente dans la doc, absente de `main`, partiellement présente dans un fork non fusionné. ADR 0001 : à rouvrir si un seul développeur fullstack |
| Sanctum + BFF | **Dépend de l’architecture** | Nécessaire si admin et API sont sur des origines séparées. Inutilement complexe dans un monolithe session |
| Cloudinary / R2 / remove.bg | **Reporter après le MVP vente** | La doc les place en M1/M3. Le MVP peut démarrer avec stockage local ou objet simple, derrière un contrat, puis brancher Cloudinary |
| Services, blog, PWA, IA photo | **Hors MVP vente**, sauf demande contraire | Présents dans la doc Mecano, pas dans le cœur de la mission actuelle |
| Nom « Mecano », `garage.com`, XAF | **Ne pas figer** | Placeholders. Réglages et questions ouvertes |

---

## 12. Plan de reprise

### 12.1 Architecture cible proposée

**Option recommandée pour la reprise actuelle : monolithe Laravel 13.**

```
Navigateur
   ├── Vitrine publique     Blade + Tailwind, rendu serveur (SEO)
   └── Back-office          Blade + Livewire (ou Inertia), session Laravel
            │
            ▼
     apps/api  (Laravel unique)
            ├── Contrôleurs / Form Requests / Policies
            ├── Actions métier
            ├── Eloquent + MySQL 8
            ├── Stockage médias (local puis objet, contrat ImageStorage)
            └── File d’attente database
```

Pourquoi cette option, alors que la doc a choisi Next.js :

- Le code existant est Laravel, pas Next.js.
- Le profil indiqué est PHP/Laravel.
- L’ADR 0001 dit que le découplage se justifie par deux spécialistes, et qu’il faut le reconsidérer pour un fullstack seul.
- Le SEO demandé (HTML serveur, meta, sitemap, JSON-LD) est natif en Blade.
- Un seul déploiement, une seule auth session, CSRF déjà en place.

**Option alternative :** conserver la cible documentée (API JSON + `apps/web` + `apps/admin`) si l’équipe à deux développeurs et l’hébergement Vercel sont toujours d’actualité. Dans ce cas, le fork non fusionné devient le point de départ à auditer, pas `main`.

Cette alternative ne doit pas être tranchée en silence. C’est la première question d’architecture à valider.

Dans les deux cas, on garde :

- Laravel comme unique porteur du métier.
- MySQL 8 en production.
- Prix entiers FCFA.
- Réglages en base, jamais de coordonnées inventées dans le code.
- Français, URLs publiques lisibles (`/vehicules`, `/vehicules/{slug}`).

### 12.2 Modèle de données cible

Noms adaptés à la mission actuelle. La doc utilise `cars` / `Car` ; la mission parle de véhicules. Le choix `vehicles` est proposé pour coller à la mission. Si le fork est repris, conserver `cars` pour ne pas tout renommer sans gain.

Conventions : InnoDB, `utf8mb4_unicode_ci`, FK explicites, soft delete sur les véhicules, statuts en chaînes contraintes (enum PHP + check ou string indexée).

#### `users`

| Colonne | Type | Notes |
|---|---|---|
| `id` | bigint PK | |
| `name` | varchar(120) | |
| `email` | varchar(190) unique | |
| `password` | varchar(255) | bcrypt |
| `role` | varchar(32) | `super_admin`, `admin` |
| `is_active` | boolean default true | |
| `email_verified_at`, `remember_token`, timestamps | | Laravel |

Pas de table `permissions` séparée au MVP : deux rôles suffisent. Super admin : réglages, utilisateurs, journal. Admin : véhicules, médias, leads. On pourra extraire `roles` / `permissions` plus tard sans casser `users.role`.

`password_reset_tokens` : déjà fournie par Laravel, à brancher (la doc Mecano l’excluait ; la mission actuelle la demande).

#### `brands`

`id`, `slug` unique, `name`, `logo_path` nullable, `position`, `is_active`, timestamps.  
FK véhicules : `restrict` à la suppression.

#### `categories`

`id`, `slug` unique, `name`, `position`, `is_active`.  
Usage : berline, SUV, pickup, etc. Distinct de la marque.

#### `vehicles`

| Colonne | Type | Notes |
|---|---|---|
| `id` | bigint PK | |
| `reference` | varchar(32) unique | Référence commerciale, reprise dans le message WhatsApp |
| `slug` | varchar(180) unique | Immuable après création |
| `brand_id` | FK brands, restrict | |
| `category_id` | FK categories, restrict, nullable | |
| `model` | varchar(120) | Texte libre |
| `year` | smallint | |
| `mileage_km` | int unsigned | |
| `price_fcfa` | bigint unsigned | Prix affiché |
| `promo_price_fcfa` | bigint unsigned nullable | Doit être < `price_fcfa` |
| `fuel` | varchar(32) | essence, diesel, hybride, electrique, gpl |
| `transmission` | varchar(32) | manuelle, automatique |
| `body_type` | varchar(40) nullable | Peut doubler `category_id` : n’en garder qu’un après validation |
| `condition` | varchar(32) | neuf, excellent, bon, moyen |
| `color` | varchar(40) nullable | |
| `engine_cc` | smallint nullable | Cylindrée |
| `power_hp` | smallint nullable | |
| `doors` | tinyint nullable | |
| `seats` | tinyint nullable | |
| `description` | text nullable | |
| `location` | varchar(120) nullable | Ville / quartier, depuis réglage par défaut |
| `status` | varchar(20) index | `draft`, `published`, `reserved`, `sold` |
| `is_featured` | boolean default false | |
| `published_at` | timestamp nullable index | |
| `sold_at` | timestamp nullable | |
| `views_count` | int unsigned default 0 | |
| `whatsapp_clicks_count` | int unsigned default 0 | Clics uniquement |
| timestamps, `deleted_at` | | Soft delete |

Index : `(status, published_at)`, `(brand_id, status)`, `(price_fcfa)`, `(year)`, `(status, is_featured)`, unique `slug`, unique `reference`.

Statuts mission : brouillon / publié / réservé / vendu. La doc dit `available` plutôt que `published`. À figer avant migration. Proposition : `published` côté base si l’UI dit « publié », avec libellé public « Disponible ».

Règles :

- `draft` jamais public.
- `sold` reste en ligne, badge Vendu, hors catalogue par défaut.
- Publication refusée sans photo principale.
- Duplication : copie en `draft`, nouvelle référence, nouveau slug, médias copiés ou à re-téléverser (à trancher).

#### `vehicle_images`

`id`, `vehicle_id` FK cascade, `disk`, `path`, `thumb_path`, `mime`, `bytes`, `width`, `height`, `alt`, `position`, `is_main`, timestamps.  
Une seule `is_main = true` par véhicule (contrainte applicative + index unique partiel si MySQL le permet via colonne générée).  
Validation : JPEG/PNG/WebP, taille max, dimensions, ré-encodage, miniature.

#### `features` et `vehicle_feature`

`features` : `id`, `slug`, `name`, `group` (confort, sécurité, multimédia).  
`vehicle_feature` : PK (`vehicle_id`, `feature_id`), cascades.

#### `leads`

| Colonne | Notes |
|---|---|
| `id` | |
| `vehicle_id` | FK nullable, `set null` |
| `name` | |
| `phone` | |
| `email` nullable | |
| `message` nullable | |
| `source` | `form`, `contact_page` — pas le contenu WhatsApp |
| `status` | `new`, `in_progress`, `contacted`, `converted`, `closed` ↔ Nouveau / En cours / Contacté / Converti / Sans suite |
| `internal_notes` | text nullable |
| `assigned_to` | FK users, set null |
| timestamps | |

#### `whatsapp_clicks`

`id`, `vehicle_id` FK cascade, `ip_hash` char(64) nullable, `referer_host` nullable, `created_at`.  
On enregistre le **clic**, jamais le message WhatsApp. Compteur dénormalisé sur `vehicles.whatsapp_clicks_count`.

#### `site_settings`

`key` PK, `value` JSON, `updated_at`.  
Clés prévues, toutes vides tant que le propriétaire n’a pas répondu : `company_name`, `logo_path`, `whatsapp_number`, `phone`, `email`, `address`, `city`, `opening_hours`, `currency_code`, `currency_label`, `social_links`, `seo_title`, `seo_description`, `og_image_path`.

#### `activity_logs`

`id`, `user_id` FK set null, `action`, `subject_type`, `subject_id`, `properties` JSON, `ip_hash`, `created_at`.  
Index `(subject_type, subject_id)`, `(created_at)`.

Tables Laravel conservées : `sessions`, `cache`, `jobs`, `failed_jobs`, `password_reset_tokens`.

Hors MVP, déjà dans la doc Mecano : `services`, `posts`, `media_enhancements`, `integration_quotas`, `social_publications`.

### 12.3 Les 10 phases → fichiers

Les chemins ci-dessous suivent l’option monolithe. Si l’option 3 apps est retenue, les vues Blade deviennent des pages Next dans `apps/web` et `apps/admin`, et Laravel expose `routes/api.php`.

#### Phase 1 — Audit

- Créer : `docs/AUDIT_PHASE1.md` (ce document).
- Ne pas modifier le code applicatif.

#### Phase 2 — Architecture et base

- Mettre à jour : `docs/01-architecture/*`, ADR si l’architecture change, `docs/00-contexte/registre-decisions.md`.
- Modifier : `apps/api/composer.json` (PHP `^8.4`), `.env.example` (MySQL, locale `fr`, `APP_NAME` neutre).
- Créer : migrations listées en 12.2, modèles, enums, factories, seeders de **démonstration clairement fictifs**.
- Créer : `.github/workflows/laravel.yml` corrigé (`working-directory: apps/api`, PHP 8.4).
- Corriger ou retirer la route `/` cassée.

#### Phase 3 — Design system et UI publique

- Créer : `resources/css/app.css`, tokens `#101114`, `#FFFFFF`, `#F4F5F7`, `#292D32`, `#F28C28`.
- Créer : layout public, header, footer, `resources/views/home.blade.php`.
- Pages : à propos, contact, CGU, confidentialité, 404.
- Aucun texte commercial inventé : nom, ville, horaires lus depuis `site_settings`.

#### Phase 4 — Catalogue et fiches

- Créer : `VehicleCatalogQuery`, contrôleurs publics, vues catalogue et fiche, galerie, véhicules similaires, bouton WhatsApp, partage, formulaire de demande.
- Filtres, tri, pagination, recherche texte, tous branchés en base.
- Message WhatsApp prérempli : référence, marque, modèle, prix FCFA. Numéro lu dans les réglages.

#### Phase 5 — Auth et back-office

- Login, logout, reset password, rate limiting, middleware `auth` + rôle.
- Layout admin, tableau de bord (compteurs réels, graphiques simples).
- Seed du premier super admin **uniquement** via commande Artisan, mot de passe fourni hors dépôt.

#### Phase 6 — Véhicules et médias

- CRUD, statuts, mise en avant, prix promo, duplication.
- Upload multiple, photo principale, réordonnancement, miniatures, validation MIME/taille.
- Policies : un admin ne contourne pas les règles de publication.

#### Phase 7 — Leads, WhatsApp, stats

- Formulaire public → `leads`.
- Back-office leads : statuts, notes internes.
- Endpoint ou action de tracking de clic WhatsApp, rate-limité.
- Tableau de bord : stocks par statut, leads, clics, derniers véhicules, activité.

#### Phase 8 — Sécurité, SEO, optimisation

- `APP_DEBUG=false` en prod, pages d’erreur génériques, CORS fermé.
- CSRF déjà là ; ajouter validation uploads, headers, sessions sécurisées.
- Meta, Open Graph, sitemap, robots, JSON-LD `Vehicle` + `Offer`, lazy-loading sauf image LCP.
- URLs propres, 404 utile.

#### Phase 9 — Tests et corrections

- Tests Feature : catalogue, filtres, brouillon invisible, fiche vendue, WhatsApp, login, rate limit, upload rejeté, lead.
- Remplacer les tests d’exemple.
- CI verte obligatoire.

#### Phase 10 — Docs et déploiement

- Guide d’installation, guide back-office, `.env.example` complet.
- Cible d’hébergement selon réponse du propriétaire (mutualisé, VPS, Render, etc.).
- Sauvegardes MySQL, `storage` persistant ou disque objet.

### 12.4 Risques

| Risque | Gravité | Mitigation |
|---|---|---|
| Trancher trop tôt entre monolithe et 3 apps | Élevée | Décision écrite avant la phase 2 |
| Merger le fork sans revue | Élevée | Audit du fork, ne pas merger `.next/` ni un contrat divergent |
| Photos lourdes sur mobile | Élevée | Miniatures, formats modernes, lazy-load |
| Compte admin unique compromis | Élevée | Rate limit, reset sûr, journal, 2FA plus tard |
| Données commerciales fictives en prod | Élevée | Seed de démo séparé, réglages vides par défaut |
| XAF vs XOF | Moyenne | Confirmer la devise ISO |
| CI actuelle inutilisable | Moyenne | Réécrire le workflow dès la phase 2 |
| Scope Mecano (blog, IA, Facebook) qui revient sans arbitrage | Moyenne | MVP = vendre un véhicule via WhatsApp |
| Stockage local sur hébergement éphémère | Élevée | Disque persistant ou objet dès le déploiement |
| PHP 8.3 en local chez le développeur | Moyenne | Documenter PHP 8.4 |

---

## 13. Questions ouvertes pour le propriétaire

Aucune de ces réponses n’est dans le dépôt. Elles doivent rester des réglages, pas des constantes inventées.

1. **Architecture :** monolithe Laravel (recommandé si tu développes seul) ou reprise de la cible documentée API + Next.js ?
2. **Fork TEAM-D-EXCELLENCE :** faut-il l’auditer comme base de reprise, ou repartir de `main` ?
3. **Nom commercial** de l’enseigne, logo, slogan.
4. **Numéro WhatsApp** au format international, et numéro d’appel s’il est différent.
5. **Ville / adresse / horaires / e-mail / réseaux.**
6. **Devise :** affichage FCFA confirmé ; code ISO `XOF` (Bénin) ou autre ?
7. **Pays et fuseau** d’affichage.
8. **Hébergement cible :** mutualisé, VPS, Render, autre ? Nom de domaine ?
9. **Périmètre V1 :** uniquement la vente de véhicules, ou aussi services d’atelier, blog, vidéos, retouche photo ?
10. **Comptes back-office :** une seule personne, ou super admin + un ou plusieurs admins ?
11. **Reset mot de passe :** e-mail réel disponible, ou reset par un super admin seulement ?
12. **Photos :** volume moyen par véhicule, téléphone Android surtout ?
13. **Prix :** TTC uniquement ? Prix promo fréquent ? Prix « sur demande » autorisé ?
14. **Véhicule vendu :** la fiche reste-t-elle en ligne (recommandé pour le SEO) ?
15. **Formulaire de demande :** champs obligatoires (nom, téléphone, message) ?
16. **Mentions légales :** qui rédige CGU et confidentialité ?
17. **Langue :** français uniquement ?
18. **Nom du produit :** garder « Mecano » ou autre nom de dépôt / d’application ?

---

## 14. Conclusion

`main` est un dépôt de **spécification + squelette**, pas une plateforme. La documentation est récupérable et souvent juste sur le métier automobile. Le code Laravel est récupérable comme socle. La CI, la page d’accueil, les tests Feature et le build Vite ne le sont pas en l’état.

La reprise peut commencer dès que deux décisions sont prises : architecture (monolithe ou 3 apps) et sort du fork non fusionné. Ensuite, le MVP utile est court : réglages réels, catalogue filtrable, fiche, WhatsApp, back-office véhicules. Leads, rôles, SEO et durcissement viennent juste après, sur le même socle Laravel.
