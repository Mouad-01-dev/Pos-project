# SELLIO — Application POS web

SELLIO est un point de vente web complet developpe avec **Laravel 12**, **Blade**, **Tailwind CSS 4**, **Font Awesome** et **JavaScript natif**. Le projet est concu autour de quatre acteurs : administrateur, caissier, gestionnaire de stock et client.

> Aucun framework frontend (React, Vue, Angular) n'est utilise. Toute l'interface est en Blade et les interactions sont ecrites en JavaScript natif (Fetch API, Promises, async/await, try/catch).

## Sommaire

- [Pile technique](#pile-technique)
- [Installation locale](#installation-locale)
- [Base de donnees](#base-de-donnees)
- [Comptes de demonstration](#comptes-de-demonstration)
- [Architecture](#architecture)
- [Matrice des permissions](#matrice-des-permissions)
- [Routes et fonctionnalites](#routes-et-fonctionnalites)
- [Securite](#securite)
- [Tests](#tests)
- [Depannage](#depannage)

## Pile technique

| Composant | Version / choix |
|---|---|
| PHP | 8.2.12 |
| Laravel | 12.77.0 |
| MySQL | XAMPP, `root` sans mot de passe |
| Tailwind CSS | 4 (via `@tailwindcss/vite`) |
| Vite | 7.3.8 |
| Node.js | 26.15.0 / npm 11.21.3 |
| Frontend | Blade, JavaScript natif, Font Awesome |
| Sessions | `database` |
| Tests | PHPUnit 11, MySQL `sellio_test` |

Palette SELLIO : `#102A43` (texte), `#0B5DEB` (primaire), `#FFFFFF`, `#F3F6FA` (fond), `#64748B` (secondaire). Logos dans `public/brand/`.

**Devise :** tous les montants sont affichés en **dirham marocain (MAD)** avec deux décimales, via l'assistant `money()` (`app/helpers.php`) côté Blade et `Intl.NumberFormat('fr-FR', { currency: 'MAD' })` côté JavaScript. Le logo SELLIO est agrandi dans la barre latérale de l'administration (`h-16`).

## Installation locale

```bash
cd backend
composer install
npm install
cp .env.example .env
php artisan key:generate      # uniquement si APP_KEY est absente
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

Application : `http://127.0.0.1:8000`

Si XAMPP est installe ailleurs, ajuster les chemins MySQL dans la configuration locale. Le serveur MySQL doit etre demarre avant `migrate:fresh --seed`.

## Base de donnees

Base principale : `sellio_db` (MySQL). Base de tests : `sellio_test`.

Tables metier :

| Table | Role |
|---|---|
| `roles` | 4 roles : admin, cashier, stock_manager, client |
| `users` | Comptes de connexion, lies a un role |
| `categories` | Categories de produits |
| `products` | Catalogue, prix, stock, seuil d'alerte, code-barres |
| `clients` | Fiches client (liees a un compte utilisateur) |
| `sales` | Ventes (numero de facture, totaux, statut) |
| `sale_details` | Lignes de vente |
| `payments` | Paiements (especes, carte, mobile, etc.) |
| `stock_movements` | Entrees/sorties/ajustements de stock |
| `activity_logs` | Journal des actions sensibles |
| `settings` | Parametres applicatifs persists |

Donnees apres seed : `roles=4`, `users=9`, `clients=6`, `products=40`, `sales=14`, `details=34`, `payments=14`, `movements=34`.

Les modeles Eloquent sont partages (`app/Models`, 11 classes) et les seeders/factories se trouvent dans `database/seeders` et `database/factories`.

## Comptes de demonstration

| Role | Email | Mot de passe |
|---|---|---|
| Administrateur | `admin@sellio.test` | `admin12345` |
| Caissier | `cashier@sellio.test` | `cashier123` |
| Gestionnaire de stock | `stock@sellio.test` | `stock12345` |
| Client | Inscription libre via `/register` | — |

Chaque role est redirige vers son propre tableau de bord apres connexion.

## Architecture

### Controleurs (17 metier + 1 authentification)

| Acteur | Controleurs |
|---|---|
| Admin (5) | `AdminDashboardController`, `AdminCatalogController`, `AdminUserController`, `AdminStockController`, `AdminSaleController` |
| Caissier (3) | `CashierDashboardController`, `CashierPosController`, `CashierSaleController` |
| Stock (4) | `StockDashboardController`, `StockProductController`, `StockMovementController`, `StockAlertController` |
| Client (4) | `ClientDashboardController`, `ClientCatalogController`, `ClientPurchaseController`, `ClientProfileController` |
| Commun | `AuthController`, `Controller` |

La logique de catalogue commune est factorisee dans le trait `app/Http/Controllers/Concerns/ManagesCatalog.php`. La logique de vente est centralisee dans `app/Services/SaleService.php`.

### Vues (47 fichiers Blade)

- `resources/views/layouts` : `app.blade.php`, `auth.blade.php`
- `resources/views/partials` : `sidebar`, `navbar`, `floating-toolbar`
- `resources/views/components` : `stat-card`, `skeleton`, `empty-state`, `progress`, `modal`
- `resources/views/auth` : connexion, inscription
- `resources/views/admin` : dashboard, catalogue, utilisateurs, stock, ventes, factures, journaux, parametres
- `resources/views/cashier` : dashboard, POS, ventes, ticket, facture
- `resources/views/stock` : dashboard, produits, categories, mouvements, alertes, demandes
- `resources/views/client` : dashboard, catalogue, achats, facture, profil

### Modules JavaScript natifs

| Fichier | Responsabilite |
|---|---|
| `resources/js/modules/api.js` | Client Fetch, CSRF automatique, gestion des erreurs 422 |
| `resources/js/modules/ui.js` | Theme clair/sombre, toasts, skeletons, validation, hold-to-confirm, swipe |
| `resources/js/modules/tables.js` | Recherche locale, selection multiple, suppression groupee (`Promise.allSettled`) |
| `resources/js/modules/pos.js` | Recherche asynchrone, panier, scanner code-barres, checkout JSON |
| `resources/js/modules/dynamic.js` | Compteurs animes, graphique SVG natif, chargement parallele |

## Matrice des permissions

| Route | Admin | Caissier | Stock | Client |
|---|:---:|:---:|:---:|:---:|
| `/admin/*` | ✅ | ❌ | ❌ | ❌ |
| `/cashier/*` | ❌ | ✅ | ❌ | ❌ |
| `/stock-manager/*` | ❌ | ❌ | ✅ | ❌ |
| `/client/*` | ❌ | ❌ | ❌ | ✅ |
| `/admin/chart` (JSON) | ✅ | ❌ | ❌ | ❌ |
| `/cashier/pos/search` (JSON) | ❌ | ✅ | ❌ | ❌ |

Le middleware `role` (`app/Http/Middleware/RoleMiddleware.php`) verifie le role **cote serveur** et applique un `403` en cas d'acces refuse. Un utilisateur inactif est deconnecte et redirige vers `/login`.

## Routes et fonctionnalites

69 routes nommees sont definies dans `routes/web.php`. Points d'entree principaux :

- `GET /` → redirection vers `/login` (ou le dashboard de l'utilisateur connecte)
- `POST /login`, `POST /register`, `POST /logout`
- Admin : `admin.dashboard`, `admin.products.*`, `admin.categories.*`, `admin.users.*`, `admin.stock.index`, `admin.movements.index`, `admin.sales.*`, `admin.settings`, `admin.logs`, `admin.chart`
- Caissier : `cashier.dashboard`, `cashier.pos`, `cashier.pos.search`, `cashier.pos.checkout`, `cashier.sales.*`, `cashier.sales.receipt`, `cashier.sales.invoice`
- Stock : `stock.dashboard`, `stock.products.*`, `stock.categories.*`, `stock.movements.*`, `stock.alerts.index`, `stock.demand`
- Client : `client.dashboard`, `client.catalog.*`, `client.purchases.*`, `client.purchases.invoice`, `client.profile.edit`, `client.profile.update`, `client.profile.password`

Les ventes utilisent une transaction MySQL avec `lockForUpdate()` sur les produits : le stock est decremente de facon atomique et les prix sont toujours relus depuis MySQL, jamais depuis le navigateur.

## Securite

- Mots de passe hashes avec `Hash::make` (Bcrypt).
- Protection CSRF sur toutes les requetes d'ecriture (419 sans token).
- Validation serveur systematique via `Request::validate` / `Rule`.
- Transactions MySQL et verrouillage `lockForUpdate()` pour le stock.
- Isolation des donnees client : un client ne peut voir que ses propres achats et factures (403 sinon).
- Journalisation des actions dans `activity_logs`.
- Controle d'acces par middleware, pas uniquement par l'interface.

## Tests

La configuration PHPUnit (`phpunit.xml`) utilise une vraie base MySQL `sellio_test` et `RefreshDatabase`.

```bash
php artisan test
```

Suite actuelle : **30 tests, 229 assertions, 100% reussis**.

Couverture :

| Fichier | Verifications |
|---|---|
| `tests/Feature/AuthenticationTest.php` | Pages publiques, redirection par role, identifiants invalides, compte inactif, inscription |
| `tests/Feature/RoleAccessTest.php` | Acces autorise/interdit pour chaque role, endpoints JSON, utilisateur inactif |
| `tests/Feature/CatalogManagementTest.php` | CRUD categories/produits, validation, slug unique, produit non supprimable si vendu, gestionnaire de stock |
| `tests/Feature/PointOfSaleTest.php` | Recherche POS, checkout atomique, prix serveur, stock insuffisant, panier vide, ticket/facture, remises |
| `tests/Feature/ClientIsolationTest.php` | Achats propres, facture propre, acces refuse aux ventes d'autrui, mise a jour profil/mot de passe |
| `tests/Unit/ExampleTest.php` | Sanity check |

Verifications supplementaires effectuees : smoke test HTTP des 37 pages (tous roles en 200), test fonctionnel de checkout (201, vente creee, stock decremente), refus 422 pour stock insuffisant, 403 sur isolation client.

## Depannage

| Symptome | Cause probable | Solution |
|---|---|---|
| `SQLSTATE[HY000] [2002]` | MySQL arrete | Demarrer XAMPP / MySQL |
| `Unknown database 'sellio_db'` | Base absente | `mysql -u root -e "CREATE DATABASE sellio_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"` puis `php artisan migrate:fresh --seed` |
| Pages blanches ou CSS absent | Assets non compiles | `npm install && npm run build` |
| `CSRF token mismatch` (419) | Token manquant/expire | Recharger la page, verifier que les cookies sont autorises |
| `419` en test HTTP | Token CSRF absent | Utiliser le token de session ou desactiver CSRF uniquement dans le harnais de test |
| Erreurs Blade apres modification | Cache de vues | `php artisan view:clear` |
| Tests qui echouent sur `sellio_test` | Schema residuel | `DROP DATABASE sellio_test; CREATE DATABASE sellio_test;` puis relancer `php artisan test` |

## Etat du projet

Phases 1 (analyse), 2 (backend), 3 (frontend) et 4 (tests + documentation) terminees. Les changements ne sont pas encore commites.
