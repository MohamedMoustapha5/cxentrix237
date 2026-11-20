# CXENTRIX237

Plateforme de mesure de l'expérience client de Red Travel Academy.

| Dossier | Contenu |
|---|---|
| [cxentrix237](cxentrix237) | API Laravel 13 (PHP 8.4, MySQL, Sanctum) |
| [cxentrix237-front](cxentrix237-front) | Interface React 19 (Vite, Tailwind) |

## Démarrage

```powershell
# API (port 8001)
cd cxentrix237
composer install
copy .env.example .env   # puis renseigner la base MySQL cxentrix237
php artisan key:generate
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8001

# Interface (port 5173)
cd cxentrix237-front
npm install
npm run dev
```

Compte de démonstration : `superadmin@cxentrix237.test` / `password`.

Les QR Codes encodent `CXENTRIX_URL_QUESTIONNAIRE` (fichier `cxentrix237/.env`). Pour scanner depuis un smartphone du même Wi-Fi, mettez-y l'adresse IP de la machine, par exemple `http://192.168.1.115:5173`.

La documentation de chaque étape est dans [cxentrix237/docs](cxentrix237/docs).
