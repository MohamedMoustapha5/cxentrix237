# Étape 1 — Socle

## Ce qui est livré

| Élément | Emplacement |
|---|---|
| 18 tables du MLD (InnoDB, utf8mb4, contraintes CHECK sous MySQL) | `database/migrations/2026_11_19_1200xx_*` |
| 9 énumérations | `app/Enums` |
| 18 modèles Eloquent et leurs relations (4 pivots : souscription, ponderation, mesure, score_dimension) | `app/Models` |
| Référentiel : 5 dimensions, 5 modules, 25 pondérations (Σ = 100), 17 indicateurs Aviation, 36 périodes (2025-2027) | `database/seeders/ReferentielSeeder.php` |
| Démo DOUALAIR SA : salon VIP, 2 points QR, souscription Aviation, 1 compte par rôle | `database/seeders/DemoDoualairSeeder.php` |
| API Sanctum + route `GET /api/v1/statut` | `routes/api.php` |
| Frontend React (page de contrôle de la connexion à l'API) | `../cxentrix237-front` |

La table `users` de Laravel est remplacée par `utilisateur` (mot de passe dans `mot_de_passe`).
Les seeders peuvent être relancés : ils ne créent pas de doublons.

## Comptes de démonstration

Mot de passe commun : `password` (environnement local uniquement).

| Rôle | E-mail |
|---|---|
| Super administrateur | superadmin@cxentrix237.test |
| Consultant RTA | consultant@cxentrix237.test |
| Manager | manager@doualair.test |
| Direction | direction@doualair.test |
| Responsable d'action | responsable@doualair.test |

## Lancer le projet

```powershell
# Terminal 1 : API Laravel (port 8001, le port 8000 est utilisé par un autre projet)
cd "c:\Projet\RED TRAVEL\cxentrix237"
php artisan migrate:fresh --seed
php artisan serve --host=127.0.0.1 --port=8001

# Terminal 2 : frontend React
cd "c:\Projet\RED TRAVEL\cxentrix237-front"
npm run dev
```

Depuis une autre machine du même Wi-Fi : `http://<IP Wi-Fi du PC>:5173` (Vite affiche l'adresse au démarrage, ligne « Network … Wi-Fi »).
Vite relaie les appels `/api` vers Laravel : seul le port 5173 doit être joignable sur le réseau.

## Tests automatisés

`php artisan test --compact` : 24 tests (référentiel, démo, relations, contraintes d'unicité et de suppression, API).

## Tests manuels

1. phpMyAdmin → base `cxentrix237` : les 18 tables métier sont présentes.
2. Table `ponderation` : 5 lignes par module, total 100 pour chaque module.
3. Table `indicateur` : 17 lignes `AV-D1-01` à `AV-D5-01`.
4. Table `utilisateur` : 5 comptes, `id_client` vide pour les deux comptes RTA.
5. Ouvrir `http://<IP Wi-Fi>:5173` depuis une autre machine : le bloc vert « Backend connecté » affiche 5 dimensions, 5 modules et 17 indicateurs.
6. Arrêter Laravel puis recharger la page : le bloc rouge « Backend injoignable » s'affiche.
