# SpieleHub

**SpieleHub** est une application web développée avec **Laravel** permettant de découvrir un catalogue de jeux vidéo, de suivre les sorties à venir, de noter les jeux, d'exprimer son niveau de *hype* et de publier des avis (avec gestion des spoilers).

**Site en ligne** : https://spielehub.alwaysdata.net/

---

## Fonctionnalités principales

- **Catalogue de jeux vidéo** (`/`, `/games`) :
  - Recherche par titre ou genre.
  - Filtrage par **genre** et par **statut de sortie** (sortis ou à venir).
  - Tri par date de sortie récente, note moyenne ou niveau de *hype*.
  - Intégration avec l'**API IGDB**  avec repli sur la base de données locale.
- **Fiches détaillées de jeux** (`/games/{slug}`) :
  - Informations complètes : jaquette, développeur, éditeur, plateformes, genres, date de sortie et résumé.
  - Système de **notation** sur 5.
  - Système de **hype** (avant et après la sortie du jeu).
  - Publication et suppression d'**avis** avec marquage optionnel des spoilers.
- **Espace membre & Communauté** :
  - Authentification complète via **Laravel** (inscription, connexion, gestion du profil sur `/profile` et tableau de bord `/dashboard`).
  - Annuaire des utilisateurs (`/users`) et profils publics (`/user/{name}`).

---

## Stack technique

- **Backend** : PHP 8.3+, Laravel 13, Laravel Breeze
- **Base de données** : SQLite (par défaut)
- **Frontend** : Blade, Tailwind CSS
- **APIs externes** : IGDB API (Twitch OAuth)

---

## Prérequis

- **PHP** >= 8.3 
- **Composer**
- **Node.js** & **npm**

---

## Installation en local

1. **Cloner le dépôt**

   ```bash
   git clone https://github.com/Redouane0x/SpieleHub.git SpieleHub
   cd SpieleHub
   ```

2. **Installation**

   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   touch database/database.sqlite
   php artisan migrate
   npm install
   npm run build
   ```

3. **Configurer les variables d'environnement (`.env`)**

   Pour activer la recherche et l'import via l'API IGDB, renseigne tes clés dans `.env` :

   ```env
   IGDB_CLIENT_ID=votre_client_id_twitch
   IGDB_CLIENT_SECRET=votre_client_secret_twitch
   IGDB_API_BASE_URL=https://api.igdb.com/v4
   ```

4. **Seed la base de données** *(recommandé pour le catalogue de jeux dès le démarrage)*

   ```bash
   php artisan db:seed
   ```

   > Les seeders créent notamment les jeux et genres (`GameSeeder`) ainsi que des comptes utilisateurs de test (`TestUserSeeder` : `test@gmail.com` / `GrosSecret`, et `XababSeeder` : `xabab@spielehub.test` / `password`).

   Si tu souhaites ajouter uniquement les jeux (et les genres) sans créer les comptes utilisateurs de test :

   ```bash
   php artisan db:seed --class=GameSeeder
   ```



5. **Lancer le serveur de développement**

   ```bash
   php artisan serve
   npm run dev # Dans un second terminal
   ```

   L'application est ensuite accessible sur `http://localhost:8000`.

---


## Répartition des tâches

- **Redouane** : Architecture initiale (modèles, migrations, routes, authentification), catalogue et fiches de jeux, système de notation et d'avis, style.
- **Bryan** : Intégration de l'API IGDB (recherche, jeux à venir, genres), système de *hype* (avant/après sortie), tableau de bord, profils publics, masquage des spoilers et seeders.
