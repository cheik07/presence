# Presence App

Application de gestion des événements et de suivi des présences par QR code.

## Fonctionnalités

- Création et gestion d'événements.
- Inscription publique des participants à un événement.
- Pointage des participants par QR code.
- Consultation et export des présences en CSV, Excel ou PDF.
- Authentification des organisateurs.

## Prérequis

- PHP 8.3 ou supérieur, avec les extensions nécessaires à Laravel.
- Composer.
- Node.js et npm.

## Installation locale

Depuis la racine du projet :

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
New-Item -ItemType File -Path database/database.sqlite -Force
php artisan migrate
npm ci
npm run build
php artisan serve
```

L'application est alors disponible à l'adresse `http://localhost:8000`.
La configuration fournie utilise SQLite. Les données locales et le fichier de
base SQLite ne sont pas inclus dans le dépôt.

## Tests

```powershell
php artisan test
```

## Tunnel HTTPS (facultatif)

Le script `start-tunnel.ps1` démarre le serveur et un tunnel Cloudflare pour
tester l'application depuis un autre appareil. Il faut installer
[`cloudflared`](https://github.com/cloudflare/cloudflared/releases) et le rendre
accessible dans le `PATH` ou placer `cloudflared.exe` à la racine du projet.
L'exécutable n'est volontairement pas suivi par Git.
