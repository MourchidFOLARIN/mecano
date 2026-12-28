# Changelog — Plateforme Mecano

Toutes les évolutions notables du projet sont documentées par phase.

---

## Phase 10 — Documentation & préparation au déploiement (2026-12-28)
- Démarrage automatique du conteneur Docker, Blueprint Render avec Neon PostgreSQL, seeder super administrateur idempotent et correction de la migration des photos pour PostgreSQL.
- Ajout du `README.md` racine complet avec captures d'écran (`docs/images/`), guide d'installation locale, variables d'environnement et commandes qualité.
- Rédaction de `docs/DEPLOIEMENT.md` (checklist production, variantes VPS Nginx/PHP-FPM et Docker/PaaS, vérifications post-déploiement).
- Rédaction de `docs/GUIDE_ADMIN.md` (guide non technique du back-office) et `docs/EXPLOITATION.md` (maintenance, logs, sauvegardes/restauration).
- Ajout des artefacts de déploiement agnostiques d'hébergeur : `apps/api/Dockerfile`, `apps/api/.dockerignore`, `apps/api/.env.production.example` et `scripts/deploy.sh`.
- Ajout du présent `CHANGELOG.md` couvrant les phases 1 à 10.

## Phase 9 — Tests, analyse statique & corrections QA (2026-12-27)
- Passe QA complète en navigateur réel (Playwright / Chromium, desktop `1440px` et mobile `375px`) sur 23 routes : 0 violation CSP, 0 erreur JS, 0 débordement mobile.
- Correction critique des balises fermantes JSON-LD (`</script>`) sur l'accueil, la fiche véhicule et le fil d'Ariane.
- Correction de la hauteur et du responsive des graphiques Chart.js du tableau de bord administrateur.
- Ajout de Larastan / PHPStan (niveau 5, 0 erreur sans baseline), formatage Laravel Pint et intégration dans la CI (`.github/workflows/laravel.yml`).
- Extension de la suite de tests à **63 tests / 440 assertions** (smoke routes, matrice d'autorisations, véhicules archivés/vendus, bornes promos, invalidation des caches).

## Phase 8 — Sécurité, SEO & performance (2026-12-27)
- En-têtes HTTP de sécurité (`SecureHeaders`) : CSP avec nonce par requête (`Vite::useCspNonce()`), HSTS en production uniquement, `X-Frame-Options`, `Permissions-Policy`, `Referrer-Policy`.
- Corrections OWASP : encodage JSON-LD anti-XSS (`App\Support\JsonLd`), neutralisation anti-injection CSV sur l'export des demandes, `LeadPolicy` et garde IDOR sur `VehicleMediaService::setMain()`, `#[Locked]` Livewire, rate-limit sur la réinitialisation de mot de passe, ré-encodage GD anti-EXIF/polyglottes, validation des schémas URL `social_links`.
- Audit des dépendances : `composer audit` ramené de 89 avis à 0 ; `npm audit` à 0. Ajout de `docs/SECURITE.md`.
- SEO complet : métadonnées dynamiques, canonical, Open Graph, Twitter Cards, `AutoDealer`/`Car`/`BreadcrumbList` JSON-LD sans fausse donnée, `sitemap.xml` et `robots.txt` dynamiques, `noindex` conditionnel, page `500.blade.php` autonome.
- Performance : migration additive d'index composites (`2026_12_27_000014_add_performance_indexes`), mise en cache scalaire `SiteSetting` + `CatalogCache` avec invalidation automatique (-54 % à -68 % de requêtes SQL par page), `srcset` WebP et `loading="lazy"`/`fetchpriority="high"`.

## Phase 7 — Demandes clients, WhatsApp & statistiques (2026-12-27)
- Formulaires de demande sur fiche véhicule et page contact (honeypot, rate-limit, notification e-mail optionnelle).
- Gestion back-office des demandes : filtres, statuts, notes internes, export CSV.
- Configuration du numéro WhatsApp et du message prérempli depuis les paramètres (bouton masqué si non configuré) et suivi dédupliqué des clics WhatsApp.
- Statistiques tableau de bord sur 7 / 30 / 90 jours (vues, clics WhatsApp, demandes, taux de conversion).

## Phase 6 — Gestion des véhicules & médias (2026-12-27)
- CRUD complet des véhicules dans le back-office (Livewire), gestion des statuts, duplication en brouillon et archivage logique (`SoftDeletes`).
- Promotions datées (prix promo + dates de début/fin) et champs SEO par annonce.
- Upload multi-photos avec validation MIME, génération automatique de miniatures et variantes WebP, choix photo principale et réordonnancement.

## Phase 5 — Authentification & socle back-office (2026-12-27)
- Authentification admin sur `ADMIN_PATH` configurable, limitation de débit, expiration d'inactivité et réinitialisation de mot de passe.
- Rôles `super_admin` et `admin` (Policies, protection du dernier super-admin, gestion des utilisateurs).
- Mise en page back-office avec barre latérale responsive, tableau de bord KPI/Chart.js et journal d'activité (`ActivityLogger`).

## Phase 4 — Catalogue interactif & fiche véhicule (2026-12-27)
- Catalogue Livewire avec filtres combinables, tri, pagination et persistance des filtres dans l'URL.
- Fiche véhicule complète (galerie, lightbox, spécifications, équipements, véhicules similaires).

## Phase 3 — Design system & pages publiques (2026-12-27)
- Identité visuelle (`#101114`, `#FFFFFF`, `#F4F5F7`, `#292D32`, accent `#F28C28`, police Manrope) et composants Blade réutilisables.
- Pages publiques : accueil, à propos, contact, CGU, confidentialité et page 404.

## Phase 2 — Architecture monolithe & schéma de base de données (2026-12-27)
- Initialisation du monolithe Laravel 13 + Livewire 4 dans `apps/api` et workflow CI GitHub Actions.
- Migrations, modèles Eloquent, énumérations, factories et seeders (`BrandSeeder`, `CategorySeeder`, `FeatureSeeder`, `SuperAdminSeeder`, `DemoSeeder`).

## Phase 1 — Audit initial & cadrage (2026-12-27)
- Audit du dépôt de base `TEAM-D-EXCELLENCE/mecano`, choix du monolithe Laravel (Blade + Livewire) et recensement des paramètres métier configurables.
