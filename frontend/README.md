# Frontend JS (isolé et organisé par acteur)

Ce dossier regroupe tout le JavaScript pur de **SELLIO**, séparé du backend Laravel (`../backend`).

## Structure par acteur

```text
frontend/
└── js/
    ├── app.js                    # Point d'entrée principal (charge shared, admin et cashier)
    ├── shared/                   # Partagé par tous les acteurs (admin, caissier, stock, client, auth)
    │   ├── api.js                # Requêtes HTTP via fetch (CSRF, JSON, try/catch)
    │   ├── utils.js              # escapeHtml, prefersReducedMotion, countUp
    │   ├── ui.js                 # Thème, toasts, loader, sidebar, dropdowns, modales, mot de passe…
    │   └── tables.js             # Recherche locale instantanée dans les tableaux
    ├── guest/                    # Visiteur / page de connexion
    │   └── welcome.js            # Panneau de connexion, langue, clavier, validation
    ├── admin/                    # Administrateur uniquement
    │   ├── dashboard.js          # Compteurs animés et barres de progression
    │   ├── chart.js              # Graphique des ventes (7/14/30 jours) et infobulles
    │   └── bulk-delete.js        # Sélection multiple et suppression groupée (produits, utilisateurs)
    └── cashier/                  # Caissier uniquement
        └── pos.js                # Caisse POS (catalogue, panier, totaux, checkout)
```

> **Note** : les acteurs **Stock** et **Client** n'ont pas de JS spécifique — ils réutilisent uniquement les fichiers de `shared/` (`ui.js` et `tables.js`).

## Commandes (à lancer depuis `backend/`)

```bash
npm run dev      # Développement avec rechargement à chaud
npm run build    # Compilation de production dans backend/public/build/
```
