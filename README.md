# Presence App

Application web de gestion d'événements et de suivi des présences par QR code.

## Présentation

Presence App permet à un organisateur de créer un événement, de partager un
formulaire d'inscription et de contrôler les présences de ses participants.
L'inscription est publique : les participants n'ont pas besoin de créer un
compte. L'organisateur, lui, gère ses événements depuis un espace authentifié.

### Pour les organisateurs

1. Créer un événement, préciser sa date et sa durée (de 1 à 7 jours).
2. Définir les champs du formulaire d'inscription et choisir le champ qui
   identifie chaque inscription de façon unique, par exemple un numéro de
   téléphone.
3. Partager le lien public généré pour l'événement.
4. Le jour de l'événement, scanner les QR codes des participants avec la caméra
   d'un téléphone ou d'un ordinateur compatible.
5. Consulter les présences par jour et télécharger les résultats en CSV, Excel
   ou PDF.

L'espace organisateur peut être installé comme une application depuis le menu
du navigateur. Cela facilite son ouverture, mais ne permet pas de gérer les
événements ni de scanner sans connexion Internet.

Sur Android ou un ordinateur, utiliser le menu du navigateur puis « Installer
l'application » ou « Ajouter à l'écran d'accueil ». Sur iPhone/iPad, ouvrir le
site dans Safari, toucher « Partager », puis « Sur l'écran d'accueil ».

### Pour les participants

Le participant ouvre le lien de l'événement, remplit le formulaire et reçoit une
page de confirmation contenant un QR code personnel pour chaque jour. Il
présente le QR code correspondant au jour du contrôle. La première inscription
nécessite Internet. Après confirmation, les QR codes et les seules métadonnées
nécessaires (nom de l'événement, date, durée) sont conservés dans le navigateur
pour afficher les codes sans connexion, sur le même appareil. La page propose
aussi le téléchargement du QR du jour en PNG ou SVG.

La copie hors ligne peut être effacée par le navigateur, notamment en navigation
privée ou lors du nettoyage du stockage. Il est donc recommandé de télécharger
les images QR comme solution de secours. Le lien de confirmation reste
personnel.

### Connexion requise par rôle (V1)

- **Participant** : connexion nécessaire pour s'inscrire; ensuite, ses QR codes
  peuvent être consultés hors ligne sur l'appareil utilisé lors de l'inscription.
- **Organisateur / responsable** : compte et connexion Internet nécessaires
  pour gérer les événements et scanner. L'espace peut être installé comme une
  application; hors connexion, il affiche un message et ne scanne ni n'enregistre
  de présence. Chaque scan est validé et enregistré par le serveur; le scan hors
  ligne avec synchronisation n'est pas inclus en V1.
- **Système** : l'archivage planifié s'exécute côté serveur; il ne dépend pas
  d'une connexion du participant.

## Fonctionnement technique

### Architecture

- **Interface** : vues Laravel Blade, composants Blade et JavaScript léger.
- **Serveur** : [routes/web.php](./routes/web.php) et les contrôleurs de
  `app/Http/Controllers/` gèrent les routes, l'authentification, la validation
  des formulaires, les règles métier et les réponses JSON du scanner.
- **Persistance** : modèles Eloquent et migrations pour les utilisateurs,
  événements, participants et pointages.
- **QR codes** : [QrService](./app/Services/QrService.php) crée et vérifie le
  contenu signé; [QrImageService](./app/Services/QrImageService.php) le rend en
  SVG.
- **Exports** : un contrôleur construit les données communes, puis génère le
  CSV, le classeur XLSX ou le PDF.

### Cycle d'inscription et de pointage

1. À la création d'un événement, le serveur génère un code public et un secret
   propre à cet événement. Les champs configurables sont de type texte,
   téléphone ou nombre; ils peuvent être obligatoires ou facultatifs.
2. Le formulaire public valide les champs et normalise la valeur du champ
   d'identification. Une contrainte de base de données empêche deux inscriptions
   avec la même valeur pour un même événement.
3. Chaque participant reçoit un UUID. Pour chaque jour, le serveur génère un
   code au format `uuid.jour.signature`. La signature est un HMAC-SHA256 fondé
   sur le secret de l'événement, encodée en Base64URL et tronquée à 16
   caractères; le secret n'est pas envoyé au navigateur.
4. La page de scan utilise la caméra du navigateur. Elle privilégie l'API
   `BarcodeDetector` lorsqu'elle est disponible et utilise la bibliothèque
   `jsQR`, compilée avec les ressources de l'application, comme solution de
   repli. La lecture du QR s'effectue dans le navigateur.
5. Le serveur vérifie l'authenticité du code, l'événement, le jour courant et
   l'existence du participant. Une contrainte unique garantit au plus un
   pointage par participant et par jour. Le scanner renvoie un résultat JSON
   distinct pour un pointage réussi, un doublon, un code invalide ou du mauvais
   jour, un participant inconnu ou un événement hors période.
6. Le tableau de présences affiche les inscrits, les pointages et les totaux
   journaliers. Les exports reprennent les champs du formulaire, une colonne
   par jour et le total de jours de présence.
7. La page de confirmation enregistre localement les QR codes signés et les
   métadonnées minimales. Le service worker met en cache les pages de secours
   hors ligne des participants et des organisateurs, jamais les pages
   personnelles ou les données privées. Les manifestes permettent d'installer
   l'espace organisateur et la page personnelle du participant.

### Données et accès

- Un utilisateur possède ses événements; un événement possède ses participants;
  un participant possède ses pointages.
- La suppression d'un événement entraîne celle de ses participants et
  pointages par les contraintes de clé étrangère.
- Les pages de gestion, le scanner et les exports nécessitent une connexion,
  mais aucune vérification d'adresse e-mail n'est imposée. Les contrôleurs
  vérifient que l'événement appartient à l'utilisateur connecté.
- Les formulaires publics et le pointage sont limités en fréquence.
- Les valeurs exportées vers les tableurs sont échappées lorsqu'elles pourraient
  être interprétées comme des formules.

> **Archivage et conservation :** un événement est archivé 30 jours après son
> dernier jour. La commande `php artisan events:archive-expired`, planifiée
> chaque jour à 02:00 dans le fuseau `Africa/Ouagadougou`, ferme aussi les
> inscriptions. L'archivage conserve les événements, les participants et les
> présences; les archives sont consultables en lecture seule et les exports
> restent disponibles. Il n'existe pas de restauration depuis l'interface.
> En local, lance `php artisan schedule:work` pour exécuter le planificateur.
> En production, configure le cron Laravel pour lancer `php artisan schedule:run`
> chaque minute.

## Technologies et bibliothèques

### Serveur — Composer

| Outil / bibliothèque | Version déclarée ou installée | Utilisation |
| --- | --- | --- |
| PHP | `^8.3` | Langage serveur |
| Laravel Framework | `^13.17` — installé : 13.44.1 | Routes, contrôleurs, validation, Eloquent, sessions et authentification |
| `chillerlan/php-qrcode` | `^6.0` — installé : 6.0.1 | Génération des images QR en SVG |
| `barryvdh/laravel-dompdf` | installé : 3.1.2 | Export PDF |
| `phpoffice/phpspreadsheet` | installé : 5.12.0 | Export Excel `.xlsx` |
| Laravel Tinker | `^3.0` — installé : 3.2.0 | Outil interactif de diagnostic Laravel |
| Laravel Breeze | installé : 2.4.2 (développement) | Base des écrans et flux d'authentification |

Outils de développement Composer installés :

| Outil | Version | Utilisation |
| --- | --- | --- |
| PHPUnit | 12.5.45 | Exécution des tests |
| Mockery | 1.6.15 | Doubles et simulations dans les tests |
| Faker | 1.24.1 | Génération de données de test |
| Laravel Pint | 1.32.3 | Formatage du code PHP |
| Laravel Boost | 2.10.4 | Outils d'assistance au développement Laravel |
| Laravel Pail | 1.3.0 | Consultation des journaux |
| Laravel Pao | 1.1.6 | Sortie optimisée des outils de développement |
| Laravel Collision | 8.9.6 | Affichage des erreurs en console |

`composer.lock` conserve les versions résolues. Les contraintes `*` de
`barryvdh/laravel-dompdf` et `phpoffice/phpspreadsheet` sont à resserrer dans
`composer.json`; les versions données ici sont celles actuellement verrouillées.

### Interface — npm

| Outil / bibliothèque | Version installée | Utilisation |
| --- | --- | --- |
| Vite | 8.3.8 | Compilation des ressources frontend |
| Laravel Vite Plugin | 3.2.1 | Intégration de Vite avec Laravel |
| Tailwind CSS | 3.4.19 | Styles utilitaires |
| `@tailwindcss/vite` | 4.3.5 | Intégration Tailwind dans Vite |
| Alpine.js | 3.17.5 | Interactions légères des formulaires et de l'interface |
| `jsqr` | 1.4.0 | Décodage local des QR codes dans les navigateurs sans `BarcodeDetector` |
| PostCSS / Autoprefixer | 8.5.33 / 10.7.0 | Traitement et compatibilité CSS |

La bibliothèque de décodage QR `jsQR` est distribuée avec les ressources de
l'application; elle n'est pas chargée depuis un CDN externe. La police Figtree
reste chargée depuis un service externe. Le scanner requiert l'autorisation
caméra et un contexte sécurisé HTTPS (ou `localhost` en développement).
L'installation de l'espace organisateur requiert également HTTPS (ou
`localhost` en développement).
L'accès participant hors ligne requiert lui aussi HTTPS (ou `localhost`) et le
même navigateur/appareil que lors de l'inscription. Le stockage navigateur
n'est pas une sauvegarde garantie; télécharger les QR codes reste recommandé.
La dépendance npm optionnelle `@laravel/multiplex` est déclarée mais n'est pas
installée dans l'environnement vérifié; elle n'est pas nécessaire au build
frontend actuel.
Les versions exactes des paquets JavaScript sont enregistrées dans
`package-lock.json`; `npm ci` les restaure à l'installation.

### Base de données

La configuration locale fournie utilise SQLite. Le projet comprend aussi des
connexions Laravel configurées pour MySQL, MariaDB, PostgreSQL et SQL Server.
Les tests utilisent une base SQLite en mémoire.

## Installation locale

Prérequis : PHP 8.3 ou supérieur avec les extensions requises par Laravel,
Composer, Node.js et npm.

Depuis la racine du projet, dans PowerShell :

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

Ouvre ensuite `http://localhost:8000`. Le fichier `.env` et la base SQLite
contiennent des données locales et ne sont pas inclus dans Git.

## Tests

```powershell
php artisan test
```

## Tunnel HTTPS de test (facultatif)

Le script `start-tunnel.ps1` compile les ressources, applique les migrations
en attente de la base configurée dans `.env`, puis démarre Laravel et un tunnel
Cloudflare pour tester l'application depuis un autre appareil. Vérifie que le
service MySQL local est démarré avant de lancer le script.

Depuis la racine du projet, dans PowerShell :

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\start-tunnel.ps1
```

Il faut installer
[`cloudflared`](https://github.com/cloudflare/cloudflared/releases) et le rendre
accessible dans le `PATH` ou placer `cloudflared.exe` à la racine du projet.
Garde le terminal ouvert pendant les tests et fais `Ctrl+C` pour arrêter le
serveur et le tunnel. L'exécutable n'est volontairement pas suivi par Git. Ce
tunnel temporaire est destiné aux tests, pas à l'hébergement de production.
