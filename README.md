# SELLIO

Application web POS (Point of Sale) complete, developpee avec **Laravel 12 + Blade + Tailwind CSS 4 + JavaScript natif** et une base **MySQL** reelle.

> Le code applicatif se trouve exclusivement dans `backend/`. Le dossier `logo/` contient les logos SELLIO utilises dans l'interface.

## Demarrage rapide

```bash
cd backend
composer install
npm install
cp .env.example .env
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

Ouvrir `http://127.0.0.1:8000`.

Comptes de demonstration :

| Role | Email | Mot de passe |
|---|---|---|
| Administrateur | `admin@sellio.test` | `admin12345` |
| Caissier | `cashier@sellio.test` | `cashier123` |
| Gestionnaire de stock | `stock@sellio.test` | `stock12345` |
| Client | `/register` | — |

## Les 4 acteurs

- **Admin** : supervision, catalogue, utilisateurs, stock, ventes, journaux, parametres, graphiques.
- **Caissier** : tableau de bord, POS avec panier et scanner, ventes, ticket et facture.
- **Gestionnaire de stock** : produits, categories, mouvements, alertes de rupture, demandes.
- **Client** : catalogue, achats, factures, profil et mot de passe.

Chaque acteur possede son propre dashboard et ses acces sont controles cote serveur via middleware Laravel.

Les prix et totaux sont affiches en **MAD** (dirham marocain, 2 decimales). Le logo SELLIO est agrandi dans l'administration et le bouton « Ajouter » n'est plus duplique sur les pages produits/categories.

## Qualite et verification

```bash
cd backend
php artisan test     # 30 tests, 229 assertions
npm run build        # assets Tailwind / Font Awesome
php artisan route:list
```

Voir `backend/README.md` pour l'architecture complete, la matrice des permissions, le schema de base de donnees et le depannage.

## Etat

Phases 1 a 4 terminees (analyse, backend, frontend Blade, tests/documentation). Les modifications ne sont pas commitees.
