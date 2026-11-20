# Étape 4 — Administration

Réservée au **super administrateur** (permissions `administrer_clients` et `administrer_referentiel`).

## Écrans React

| Écran | Contenu |
|---|---|
| **Clients & QR Codes** (`/administration/clients`, maquette 10) | Liste des clients ; fiche du client choisi (coordonnées, logo, modules souscrits) ; utilisateurs du client ou de l'équipe RTA ; sites et points de contact |
| **Référentiel** (`/administration/referentiel`, maquette 09) | Un onglet par module ; pondération des 5 dimensions avec total en direct ; plages de statut ; tableau des indicateurs avec ajout et modification |

## API `/api/v1`

| Méthode | Route | Rôle |
|---|---|---|
| POST / PUT | `/clients`, `/clients/{id}` | Créer, modifier, suspendre un client |
| POST | `/clients/{id}/logo` | Logo PNG, JPG ou WebP, 2 Mo maximum (SVG refusé) |
| GET | `/clients/{id}/logo` | Public : affichage du logo |
| PUT | `/clients/{id}/modules` | Modules souscrits ; un module retiré est désactivé, pas effacé |
| POST / PUT / DELETE | `/clients/{id}/sites`, `/sites/{id}` | Sites ; suppression refusée (409) si le site a des évaluations ou des réponses |
| POST / PUT / DELETE | `/sites/{id}/points-contact`, `/points-contact/{id}` | Points de contact ; code QR généré (10 caractères) ; suppression refusée (409) s'il y a des réponses : désactiver à la place |
| GET / POST / PUT | `/utilisateurs`, `/utilisateurs/{id}` | Comptes (`?client=` ou `?equipe=rta`) |
| POST | `/utilisateurs/{id}/deblocage` | Lever le blocage de 15 minutes |
| GET | `/modules` | Modules, pondérations, dimensions et plages de statut |
| PUT | `/modules/{id}/ponderations` | Les 5 dimensions obligatoires, total = 100 |
| GET / POST | `/modules/{id}/indicateurs` | Indicateurs du module (actifs et désactivés) |
| PUT | `/indicateurs/{id}` | Modifier objectif, seuil, poids, désactiver |

## Règles de gestion

- Un rôle RTA (super administrateur, consultant) n'a pas de client ; les autres rôles en ont obligatoirement un.
- Mot de passe : 8 caractères minimum, au moins une lettre et un chiffre. Changer le mot de passe ou désactiver un compte ferme toutes ses sessions.
- Le super administrateur ne peut ni changer son propre rôle ni désactiver son propre compte.
- Suspendre un client coupe l'accès de tous ses utilisateurs (étape 2).
- Un indicateur n'est jamais supprimé : il est désactivé et reste dans l'historique.
- Code d'indicateur unique dans son module ; objectif obligatoire sauf pour une note 0-4.
- Une question QR (CSAT, NPS, CES) n'alimente qu'un seul indicateur actif de type Satisfaction par module.
- Les plages 85 / 70 / 55 sont communes (`config/cxentrix.php`) ; le seuil de non-conformité se règle par indicateur.
- Modifier pondérations, objectifs ou seuils ne change pas les évaluations clôturées (elles sont figées).
- Messages de validation en français : `lang/fr/validation.php`.

## Reporté

- Image du QR Code, impression des chevalets et formulaire public `/q/{code}` : étape 6 (le lien du questionnaire est déjà affiché et copiable).
- Envoi du mot de passe par e-mail : étape 10. En attendant, l'administrateur transmet le mot de passe initial.

## Tests automatisés

`$env:XDEBUG_MODE='off'; php artisan test --compact` : 121 tests, dont 28 pour l'administration (droits, validation, total des pondérations, cloisonnement des rôles, logo, conflits de suppression).

## Tests manuels

Se connecter avec `superadmin@cxentrix237.test` / `password`.

1. Clients & QR Codes : créer un client « Hôtel du Wouri », secteur Hôtellerie. Il apparaît dans la liste et dans le sélecteur « Client actif » du menu.
2. Ajouter un logo PNG : il s'affiche dans la fiche. Essayer un fichier de plus de 2 Mo : message d'erreur.
3. Cocher le module Hospitality, enregistrer : la colonne Module de la liste est mise à jour.
4. Ajouter un site puis deux points de contact : chacun reçoit un lien `…/q/xxxxxxxxxx`. Supprimer un point sans réponse fonctionne ; sur DOUALAIR, le bouton Supprimer n'apparaît pas (le point a des réponses), seul « Désactiver » est proposé.
5. Ajouter un utilisateur Manager pour le nouveau client avec le mot de passe `Wouri2026`, puis se connecter avec ce compte dans une fenêtre privée : il ne voit que son client.
6. Bloquer un compte (5 mauvais mots de passe), puis cliquer sur « Débloquer » dans la liste : la connexion refonctionne.
7. Ouvrir sa propre fiche (Admin RTA) : le rôle n'est pas modifiable et la case « Compte actif » n'apparaît pas.
8. Référentiel, module Aviation : passer D1 à 30 %. Le total devient rouge (105 %) et le bouton est désactivé ; passer D2 à 20 % puis enregistrer.
9. Modifier AV-D1-01 (score 80, Conforme) : seuil 85, enregistrer, puis `php artisan cxentrix:calculer 1` : il passe Non conforme. Remettre le seuil à 55.
10. Ajouter un indicateur de type Satisfaction alimenté par le CSAT : refusé, le module en a déjà un.
11. Se connecter en manager et taper `/administration/referentiel` : retour au tableau de bord.
