# Sécurité de la plateforme Mecano

Ce document présente les menaces couvertes, les mesures de sécurité appliquées dans le monolithe Laravel (`apps/api`) et la checklist obligatoire avant toute mise en production.

---

## 1. Surfaces d'exposition et modèle de menaces

| Surface | Menaces principales | Mesures clés |
|---|---|---|
| Vitrine publique (`/`, `/vehicules`, `/vehicules/{slug}`) | XSS stocké/réfléchi, clickjacking, injection SQL, fuite de brouillons | Échappement Blade, encodage JSON-LD durci (`JSON_HEX_TAG`), CSP avec nonce, requêtes paramétrées Eloquent, filtres de visibilité publique |
| Formulaires publics (demande véhicule, contact) | Spam, abus en rafale, injection de formules CSV à l'export | Champ honeypot, `RateLimiter` par IP, validation stricte, neutralisation CSV (`=`, `+`, `-`, `@`, `\t`, `\r`) |
| Redirection WhatsApp (`/vehicules/{slug}/whatsapp`) | Open redirect, gonflement artificiel des compteurs, abus | URL générée uniquement vers `https://wa.me/{digits}` depuis `site_settings`, `throttle:20,1` + `RateLimiter`, déduplication par empreinte HMAC IP/session (30 min), filtrage des bots |
| Back-office (`/{ADMIN_PATH}`) | Brute-force, détournement de session, élévation de privilèges, IDOR | `ADMIN_PATH` configurable et exclu de `robots.txt`, verrouillage de connexion (IP + e-mail) et `throttle` sur réinitialisation mot de passe, régénération de session, timeout d'inactivité, Policies (`VehiclePolicy`, `UserPolicy`, `LeadPolicy`), protection du dernier super-admin, propriétés Livewire `#[Locked]` |
| Uploads d'images véhicules | Exécution de fichiers, polyglottes, EXIF/GPS, bombe de décompression | Vérification du MIME réel (`finfo`), taille maximale (`VEHICLE_MEDIA_MAX_KB`), dimensions plafonnées (`10000x10000`), ré-encodage propre via GD (suppression EXIF), noms UUID hors racine web, vérification d'appartenance véhicule/image |

---

## 2. Revue OWASP Top 10 et mesures appliquées

1. **Contrôle d'accès défaillant (A01 / IDOR)**
   - Routes back-office protégées par les middlewares `auth`, `active`, `admin.timeout` ; routes sensibles (utilisateurs, paramètres) restreintes par `superadmin`.
   - Autorisations explicites par Policies : `VehiclePolicy`, `UserPolicy`, `LeadPolicy` + contrôle actif/admin sur les clics WhatsApp.
   - Vérification d'appartenance véhicule/image dans `VehicleMediaService::setMain()` (lève `AuthorizationException` en cas d'IDOR inter-véhicules).
   - Propriétés Livewire critiques verrouillées avec `#[Locked]` (`VehicleForm::$vehicleId`, `VehiclePhotos::$vehicleId`, `VehicleInquiry::$vehicleId`).
   - Suppression de véhicule par archivage logique (`SoftDeletes`) uniquement.

2. **Défaillances cryptographiques (A02)**
   - Hachage des mots de passe via Bcrypt (`BCRYPT_ROUNDS=12`, cast `hashed`).
   - Empreintes anonymisées pour les clics WhatsApp (`hash_hmac('sha256', ..., config('app.key'))`).
   - Cookies de session forcés `secure` en production (`AppServiceProvider`), `http_only = true`, `same_site = lax`.
   - HSTS (`Strict-Transport-Security: max-age=31536000; includeSubDomains`) activé uniquement en production.

3. **Injections (A03 — SQL, XSS, CSV)**
   - Requêtes SQL paramétrées via Eloquent/Query Builder ; aucun input utilisateur interpolé dans `orderByRaw`/`whereRaw`.
   - Aucun `{!! ... !!}` non maîtrisé dans les vues Blade ; tous les blocs JSON-LD passent par `App\Support\JsonLd::encode()` avec `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT`.
   - Validation des schémas URL (`http://` / `https://` uniquement) sur `social_links` et blocage des traversées de chemin (`..`) sur `logo_path` / `hero_image_path`.
   - Neutralisation des formules tableur (CWE-1236) dans l'export CSV des demandes (`LeadAdminController::export()`), servi en flux (`lazy(200)`) avec `X-Content-Type-Options: nosniff`.

4. **Conception non sécurisée & mauvaise configuration (A04 / A05)**
   - En-têtes HTTP de sécurité ajoutés globalement par `App\Http\Middleware\SecureHeaders` :
     - `Content-Security-Policy` avec nonce cryptographique par requête (`Vite::useCspNonce()`), compatible Livewire 4 / Alpine.js / Chart.js, incluant `frame-ancestors 'none'`, `object-src 'none'`, `base-uri 'self'`, `form-action 'self'` et `upgrade-insecure-requests` en production ;
     - `X-Frame-Options: DENY` ;
     - `X-Content-Type-Options: nosniff` ;
     - `Referrer-Policy: strict-origin-when-cross-origin` ;
     - `Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()` ;
     - `X-Permitted-Cross-Domain-Policies: none` ;
     - Suppression de `X-Powered-By`.
   - Cache Laravel 13 configuré sans désérialisation d'objets PHP (`serializable_classes = false` respecté : seules des données scalaires/tableaux sont mises en cache).
   - Pages d'erreur `404` et `500` dédiées (`noindex, nofollow`), sans fuite de trace technique (`500.blade.php` autonome sans appel base de données).

5. **Composants vulnérables et obsolètes (A06)**
   - Dépendances PHP mises à jour de façon non cassante : `composer audit` = **0 avis de sécurité** (89 avis résolus).
   - Dépendances JS vérifiées : `npm audit` = **0 vulnérabilité**.

6. **Identification et authentification (A07)**
   - Politique de mot de passe : 12 caractères minimum, majuscules/minuscules, chiffres, et contrôle `uncompromised()` en production.
   - `SuperAdminSeeder` refuse toute création sans `ADMIN_EMAIL` et `ADMIN_PASSWORD` explicites.
   - Limitation de débit sur la connexion (`RateLimiter` IP+e-mail + `throttle:15,1`) et sur la réinitialisation de mot de passe (`throttle:5,1`).
   - Régénération de session à la connexion, invalidation complète + régénération de jeton CSRF à la déconnexion et à l'expiration d'inactivité (`AdminSessionTimeout`).

7. **Journalisation et surveillance (A09)**
   - `ActivityLogger` enregistre connexions, échecs, verrouillages, déconnexions, réinitialisations de mot de passe, actions sur utilisateurs, véhicules, photos, demandes et paramètres.

---

## 3. Checklist de mise en production

### Variables d'environnement (`.env`)
- [ ] `APP_ENV=production`
- [ ] `APP_DEBUG=false` (ne jamais activer en production)
- [ ] `APP_URL=https://<domaine-reel>`
- [ ] `APP_KEY` générée de façon unique (`php artisan key:generate`) et jamais commise dans Git
- [ ] `ADMIN_PATH` personnalisé (différent de `admin` si souhaité, sans slash initial)
- [ ] `ADMIN_EMAIL` et `ADMIN_PASSWORD` forts définis uniquement lors de l'initialisation, puis retirés du `.env` après exécution de `SuperAdminSeeder`
- [ ] `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`
- [ ] `BCRYPT_ROUNDS=12` (ou supérieur)
- [ ] `LOG_LEVEL=warning` (ou `error`)
- [ ] Base de données dédiée (PostgreSQL ou MySQL) avec utilisateur à privilèges minimaux ; identifiants SMTP réels si notifications e-mail activées
- [ ] `VEHICLE_MEDIA_DISK=s3` (ou R2/S3 compatible) si hébergement multi-instances ou stockage externe

### Permissions fichiers et serveur web
- [ ] DocumentRoot pointé exclusivement sur `apps/api/public`
- [ ] Fichier `.env` en `chmod 600`, propriétaire dédié à l'application
- [ ] Répertoires `storage/` et `bootstrap/cache/` accessibles en écriture uniquement à l'utilisateur PHP-FPM (`chmod 775` / `750`)
- [ ] Exécution PHP désactivée dans `public/storage` (Nginx `location ~* ^/storage/.*\.php$ { deny all; }` ou Apache)
- [ ] HTTPS forcé (redirection HTTP -> HTTPS 301) avec certificat TLS valide (HSTS pris en charge par `SecureHeaders`)
- [ ] En-tête `X-Powered-By` désactivé également côté PHP (`expose_php = Off`) et serveur web (`server_tokens off`)

### Optimisation Laravel en production
Exécuter à chaque déploiement :
```bash
cd apps/api
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Sauvegardes et maintenance
- [ ] Sauvegarde quotidienne automatisée et chiffrée de la base de données (avec test de restauration périodique)
- [ ] Sauvegarde / réplication du stockage des photos véhicules (`storage/app/public/vehicles` ou bucket S3)
- [ ] Exécution régulière de `composer audit` et `npm audit` en CI et avant chaque mise en production
- [ ] Revue périodique du journal d'activité (`/{ADMIN_PATH}/journal`) et des comptes administrateurs actifs
