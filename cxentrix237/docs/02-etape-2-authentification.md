# Étape 2 — Authentification, rôles, cloisonnement et charte

## Ce qui est livré

### Backend (Laravel)

| Élément | Emplacement |
|---|---|
| Connexion UC01 : vérification bcrypt, blocage 15 min après 5 échecs consécutifs, compte désactivé refusé, client désactivé refusé | `app/Services/AuthentificationService.php` |
| Paramètres (5 tentatives, 15 min, jeton 12 h ou 30 jours avec « Se souvenir de moi ») | `config/cxentrix.php` |
| Matrice des droits par rôle | `app/Enums/Role.php` → `permissions()`, `app/Enums/Permission.php` |
| Gates (une par permission) et limiteur de débit (10 essais/min par e-mail + IP) | `app/Providers/AppServiceProvider.php` |
| Cloisonnement client : scope `Client::visiblesPar()`, `ClientPolicy`, `Utilisateur::peutAccederAuClient()` | `app/Models`, `app/Policies` |
| Coupure immédiate d'un compte désactivé déjà connecté (403 `COMPTE_INACTIF` + jeton révoqué) | `app/Http/Middleware/CompteActif.php` |
| Purge quotidienne des jetons expirés | `routes/console.php` |
| Fuseau horaire de l'application : `Africa/Douala` | `config/app.php` |

### API `/api/v1`

| Méthode | Route | Accès |
|---|---|---|
| POST | `/auth/connexion` | public — `{ email, mot_de_passe, se_souvenir }` → `{ jeton, utilisateur }` |
| GET | `/auth/moi` | connecté — profil, rôle, permissions, client |
| POST | `/auth/deconnexion` | connecté — révoque le jeton |
| GET | `/clients` | connecté — tous les clients pour RTA, le sien sinon |
| GET | `/clients/{id}` | connecté — 403 si le client n'est pas le sien |

Le jeton est envoyé dans l'en-tête `Authorization: Bearer <jeton>`.

### Frontend (React)

| Élément | Emplacement |
|---|---|
| Charte : bleu marine #1B2A6B, rouge #D7141A, Montserrat + Inter, couleurs de statut | `src/index.css` |
| Page de connexion (maquette 01) | `src/pages/Connexion.jsx` |
| Session : jeton en `sessionStorage`, ou `localStorage` avec « Se souvenir de moi » ; déconnexion automatique sur 401 | `src/auth/`, `src/api/client.js` |
| Gabarit : menu marine filtré par droits, client actif (sélecteur pour RTA), utilisateur et déconnexion ; tiroir sur mobile | `src/layouts/AppLayout.jsx` |
| Menu et page d'accueil par rôle | `src/navigation.js` |
| Écrans des étapes suivantes affichés « en préparation » | `src/pages/EnPreparation.jsx` |

## Matrice des droits (à valider par RTA)

| Écran | Super admin | Consultant | Manager | Direction | Resp. action |
|---|:-:|:-:|:-:|:-:|:-:|
| Tableau de bord, Dimensions, Satisfaction, Comparaisons | ✓ | ✓ | ✓ | ✓ | |
| Évaluation terrain | ✓ | ✓ | | | |
| Plan d'action | ✓ | ✓ | ✓ | | ✓ |
| Rapports | ✓ | ✓ | ✓ | ✓ | |
| Référentiel, Clients & QR Codes | ✓ | | | | |

Établie d'après le CDC §6.3. La maquette montre un consultant avec accès à l'Administration : à trancher.
Pour modifier la matrice, il suffit de changer `Role::permissions()`. Le menu React suit automatiquement.

Page ouverte après la connexion : Clients & QR Codes pour le super administrateur, sinon le premier écran autorisé (Tableau de bord, ou Plan d'action pour le responsable d'action).

## Tests automatisés

`php artisan test --compact` : 51 tests (dont 27 nouveaux : connexion, blocage, expiration des jetons, déconnexion, comptes désactivés, cloisonnement, matrice des droits).

## Tests manuels

Lancer Laravel (`php artisan serve --host=127.0.0.1 --port=8001`) et Vite (`npm run dev`), puis ouvrir `http://<IP Wi-Fi>:5173`. Mot de passe des comptes de démo : `password`.

1. Se connecter avec chaque compte de [01-etape-1-socle.md](01-etape-1-socle.md) : le menu correspond à la matrice ci-dessus.
2. Super admin ou consultant : le bloc « Client actif » liste les clients. Manager : seul DOUALAIR SA apparaît, sans sélecteur.
3. Saisir 4 mauvais mots de passe : le message indique les tentatives restantes. Au 5e, le compte est bloqué avec l'heure de déblocage. Le bon mot de passe est refusé pendant 15 minutes. Pour débloquer plus tôt : `php artisan db:seed`.
4. Sans « Se souvenir de moi », fermer l'onglet puis rouvrir l'adresse : retour à la page de connexion. Avec la case cochée : la session est conservée.
5. Bouton de déconnexion en bas du menu : retour à la page de connexion. Le bouton « Précédent » du navigateur ne rouvre pas l'espace.
6. Taper directement `/administration/clients` en étant connecté comme manager : retour à son tableau de bord.
7. Dans phpMyAdmin, passer `actif` à 0 pour le manager pendant qu'il est connecté, puis recharger la page (F5) : il est déconnecté avec le message « Ce compte est désactivé ». Remettre `actif` à 1 ensuite.
8. Sur smartphone : la page de connexion s'empile, le menu s'ouvre avec le bouton ☰.
