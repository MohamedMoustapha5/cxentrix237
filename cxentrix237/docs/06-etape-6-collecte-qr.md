# Étape 6 — Collecte des avis par QR Code

Couvre F10 (collecte par QR Code), F11 (intégration automatique dans les calculs), l'UC04 et le CDC §7.6. Bibliothèque ajoutée : `endroid/qr-code` 6.1 (choix validé).

## Parcours du client final (UC04)

1. Il scanne le QR Code d'un point de contact : `http://<adresse>/q/{code}`.
2. Le questionnaire s'affiche aux couleurs de CXENTRIX237, avec le logo du client (maquette 12). Il comporte 3 questions à gros boutons :
   - CSAT de 1 à 5 ;
   - NPS de 0 à 10 ;
   - CES de 1 à 7.

   Viennent ensuite un commentaire facultatif et la case « J'accepte d'être recontacté(e) ».
3. À l'envoi, la réponse est horodatée et rattachée au point de contact, donc au site. Si l'évaluation du mois est **Ouverte**, son CSAT, son NPS et son CES sont recalculés aussitôt.
4. Une page de remerciement s'affiche (maquette 13).

Cas particuliers :

| Cas | Comportement |
|---|---|
| Point ou client désactivé, code inconnu (1a) | « Ce questionnaire n'est pas disponible pour le moment. » |
| Même appareil, même site, moins de 10 minutes (4a) | Réponse ignorée ; message « votre premier avis est conservé » |
| Case de consentement cochée (3a) | Téléphone ou e-mail obligatoire ; conservé uniquement dans ce cas |
| Question sans réponse | « Choisissez une note à la question 2. » |
| Envois automatisés | 30 envois par minute et par adresse IP au maximum (429) |

## Données personnelles (CDC §4.4)

- Le questionnaire est anonyme par défaut. Sans consentement, un contact éventuellement envoyé est ignoré.
- L'appareil est reconnu par un identifiant aléatoire gardé dans le navigateur. À défaut, l'API utilise l'adresse IP et le navigateur. Seule une empreinte HMAC-SHA256 non réversible (`empreinte_appareil`) est stockée.
- Une mention légale (loi n° 2024/017) figure sous le formulaire et sur la page de remerciement. Les coordonnées ne sont visibles que dans l'écran d'administration.

## Écrans

| Écran | Accès | Contenu |
|---|---|---|
| **Questionnaire** (`/q/{code}`) | Public, sans compte | Maquettes 12 et 13 ; conçu pour le smartphone |
| **Clients & QR Codes** (étape 4, enrichi) | Super administrateur | Pour chaque point : aperçu du QR Code, lien encodé, « Copier le lien », « QR en PNG » (fichier à imprimer), « Chevalet » |
| **Chevalet** (`/chevalet/{code}`) | Super administrateur | Support A5 à imprimer : logos, « Votre avis compte », QR Code, site et point, adresse |
| **Réponses QR** (`/administration/reponses`) | Super administrateur | Filtres site, mois et statut (toutes, retenues, à vérifier, écartées) ; CSAT, NPS et CES du mois avec « échantillon insuffisant » sous 30 réponses ; liste paginée ; « Écarter » avec motif obligatoire ; « Réintégrer » |

Une réponse est signalée **à vérifier** quand ses notes se contredisent (CSAT 4-5 avec NPS 0-3, ou CSAT 1-2 avec NPS 9-10). Elle n'est jamais écartée d'office : l'administrateur décide.

## API `/api/v1`

| Méthode | Route | Accès | Rôle |
|---|---|---|---|
| GET | `/questionnaires/{code}` | Public | Client, site, point et adresse du questionnaire ; 404 si indisponible |
| POST | `/questionnaires/{code}/reponses` | Public, limité | `csat`, `nps`, `ces`, `commentaire`, `consentement`, `contact`, `appareil` ; 201 enregistrée, 200 doublon ignoré |
| GET | `/questionnaires/{code}/qr` | Public | Image SVG ; `?format=png` ; `&telechargement=1` pour télécharger le fichier |
| GET | `/clients/{id}/reponses` | `administrer_clients` | `?site=&periode=&statut=&page=` ; `resume` (CSAT, NPS, CES) quand site et mois sont choisis |
| POST | `/reponses/{id}/ecart` | `administrer_clients` | `motif` obligatoire ; trace la date et l'auteur |
| POST | `/reponses/{id}/reintegration` | `administrer_clients` | Annule l'écart |

L'écart et la réintégration recalculent l'évaluation ouverte du mois. Ils sont refusés (409) si l'évaluation du mois est clôturée, car ses résultats sont figés.

## Configuration

Les réglages sont dans `config/cxentrix.php`, rubrique `questionnaire` :
- `url_publique` vient de la variable d'environnement `CXENTRIX_URL_QUESTIONNAIRE` ;
- délai anti-doublon : 10 minutes ;
- taille du QR à l'impression : 600 px.

**Pour tester sur smartphone**, le QR Code doit encoder l'adresse IP Wi-Fi de la machine, pas `localhost`. Dans `cxentrix237/.env` :

```
CXENTRIX_URL_QUESTIONNAIRE=http://192.168.1.115:5173
```

Remplacez l'adresse si elle change (`ipconfig`, carte Wi-Fi). Le téléphone doit être sur le même Wi-Fi et le pare-feu doit autoriser le port 5173. En production, mettez l'adresse publique de l'interface (https).

## Points à valider avec RTA

- Les 3 questions sont obligatoires, le commentaire est facultatif. Les libellés sont génériques (« ce lieu ») et ne sont pas encore paramétrables par client ou par module.
- Un doublon est le même appareil sur le **même site**, quel que soit le point de contact.
- Seul le super administrateur consulte et écarte les réponses. Le consultant n'y a pas accès, et les verbatims seront visibles sur l'écran « Satisfaction client » à l'étape 7.
- La durée de conservation des coordonnées reste à fixer (CDC §4.4, minimisation).

## Recette

- **R4** (« une réponse QR apparaît dans le tableau de bord ») : la réponse apparaît tout de suite dans « Réponses QR » et dans le CSAT, le NPS et le CES de l'évaluation ouverte du mois. Le tableau de bord lui-même arrive à l'étape 7.
- **R8** (« formulaire rempli en moins de 2 minutes ») : à mesurer avec 5 utilisateurs sur smartphone.

## Tests automatisés

`$env:XDEBUG_MODE='off'; php artisan test --compact` : 159 tests, dont 17 pour l'étape 6 :
- questionnaire disponible ou indisponible ;
- réponse anonyme horodatée ;
- consentement ;
- notes hors échelle ;
- anti-doublon sur 10 minutes et empreinte réseau ;
- recalcul de l'évaluation ouverte ;
- QR Code en SVG et en PNG ;
- limite anti-abus ;
- liste et résumé côté administrateur ;
- réponses à vérifier ;
- coordonnées masquées sans consentement ;
- écart et réintégration ;
- mois clôturé figé ;
- droits.

## Tests manuels

1. Connecté en `superadmin@cxentrix237.test`, ouvrir Clients & QR Codes, DOUALAIR SA : chaque point affiche son QR Code et le lien `http://192.168.1.115:5173/q/…`.
2. Cliquer sur « Chevalet », puis sur « Imprimer le chevalet » : l'aperçu montre un support A5 propre, sans le menu. Cliquer sur « QR en PNG » : le fichier se télécharge.
3. Avec un smartphone sur le même Wi-Fi, scanner le QR de « Entrée du salon » : le questionnaire s'affiche, lisible sans zoom. Répondre aux 3 questions et chronométrer (R8 : moins de 2 minutes).
4. Renvoyer une réponse depuis le même téléphone : message « votre premier avis est conservé ».
5. Envoyer sans répondre à la question 2 : la question est signalée.
6. Cocher « être recontacté(e) » sans coordonnées : message d'erreur. Remplir un numéro et envoyer.
7. Réponses QR, mois « Novembre 2026 » : les réponses des tests 3 et 6 sont là, la seconde avec son contact, la première « Anonyme ». Choisir le site : CSAT, NPS et CES s'affichent avec « Échantillon insuffisant ».
8. Écarter une réponse sans motif : refus. Avec un motif : badge « Écartée », motif et auteur affichés. La « Réintégrer ».
9. Désactiver le point « Entrée du salon » puis rouvrir son lien : « Questionnaire indisponible ». Le réactiver.
10. Se connecter en consultant : le menu n'affiche pas « Réponses QR ».
