# Gestion des Ordures - Bénin

Solution numérique qui permet aux citoyens de signaler une poubelle pleine, aux collecteurs de visualiser les points à ramasser par zone et de valider la collecte, et aux gestionnaires de suivre l'état des signalements via un tableau de bord.

## Périmètre du MVP

Le projet couvre uniquement les fonctionnalités suivantes :

- Un citoyen s'inscrit, se connecte, et signale une poubelle pleine en choisissant une zone dans une liste prédéfinie et en ajoutant une description libre.
- Un citoyen consulte ses signalements et leur statut.
- Un collecteur affecté à une ou plusieurs zones voit la liste des signalements de ses zones, triée par ancienneté.
- Un collecteur passe un signalement de en_attente à en_cours, puis de en_cours à collecte.
- Un gestionnaire voit un dashboard avec les compteurs par statut, les compteurs par zone, les derniers signalements et le taux de collecte.
- Un gestionnaire crée, modifie et supprime les zones.
- Un gestionnaire crée des comptes collecteurs et gestionnaires, avec un rôle et, pour un collecteur, une ou plusieurs zones affectées.

## Hors périmètre explicite

- Notifications push
- Mode hors-ligne
- Photo obligatoire ou optionnelle dans le formulaire
- Position GPS exploitée dans un calcul
- Optimisation d'itinéraire algorithmique
- Temps réel (WebSocket, polling)
- Paiement et facturation
- Multi-langue

## Stack technique

- **Backend** : Laravel 11 avec API REST (Sanctum pour l'authentification) et dashboard Blade
- **Base de données** : MySQL via XAMPP
- **Mobile** : Flutter (application unique pour citoyens et collecteurs)
- **Dashboard web** : Laravel Blade (gestionnaires uniquement)

## Architecture du dépôt

```
gestion_ordures/
├── backend/          # Laravel 11 (API + dashboard Blade)
├── mobile/           # Application Flutter
├── docs/             # Documentation projet (MCD, user stories, contrats)
└── README.md         # Ce fichier
```

## Installation

### Prérequis

- PHP 8.2+
- Composer
- MySQL (via XAMPP)
- Node.js 18+
- Flutter SDK 3.x
- Git

### Backend Laravel

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Configurez les variables de base de données dans `backend/.env` :

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=gestion_ordures
DB_USERNAME=root
DB_PASSWORD=
```

Créez la base de données et exécutez les migrations :

```bash
# Dans MySQL (phpMyAdmin ou CLI)
CREATE DATABASE gestion_ordures CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# Depuis le terminal
php artisan migrate:fresh --seed
php artisan serve
```

Le serveur démarre sur `http://127.0.0.1:8000`.

### Mobile Flutter

```bash
cd mobile
flutter pub get
flutter run
```

L'application mobile se connecte au backend via l'IP locale du PC (ex: `http://192.168.1.100:8000`). Configurez cette adresse dans `mobile/lib/config/api_config.dart`.

## Comptes de démonstration

Après `php artisan migrate:fresh --seed`, les comptes suivants sont disponibles :

- **Gestionnaire** : `admin@test.com` / `password`
- **Collecteur** : `collecteur1@test.com` / `password`
- **Citoyen** : `citoyen1@test.com` / `password`

## Rôles utilisateurs

Le projet identifie trois rôles fermes :

- **citoyen** : utilisateur qui signale une poubelle pleine. Correspond aux ménages qui produisent les déchets.
- **collecteur** : agent de terrain qui ramasse les ordures. Correspond aux agents de pré-collecte des PME et groupements d'intérêt économique, et aux agents de la SGDS-GN.
- **gestionnaire** : rôle de pilotage qui regroupe la fonction exercée par les mairies (service technique hygiène et assainissement) et par les entreprises de collecte (SGDS-GN, PME).

## Workflow Git

### Branches

- `main` : réservée à la livraison finale (protégée)
- `develop` : branche d'intégration continue
- `feat/<pseudo>-<sujet>` : branches de fonctionnalités, créées depuis `develop`

### Conventions de commit

Format : `<type>(<portée>): <description>`

Types autorisés : `feat`, `fix`, `docs`, `style`, `refactor`, `test`, `chore`

Exemples :
- `feat(mobile): ajout du formulaire de signalement citoyen`
- `fix(backend): correction de la validation RM-07 sur les zones`
- `docs: mise à jour du README`

### Processus de merge

1. Créer une branche `feat/<pseudo>-<sujet>` depuis `develop`
2. Développer et committer régulièrement
3. Pousser la branche vers origin
4. Créer une pull request vers `develop`
5. Obtenir une revue d'au moins un autre membre
6. Merger après approbation

Aucun commit direct n'est autorisé sur `main` ou `develop`. Une migration déjà mergée n'est jamais modifiée : on en crée une nouvelle.

## Équipe

- **M1** : Développeur Backend (Laravel API)
- **M2** : Développeur Lead Flutter (Samuel FAGBITE)
- **M3** : Développeur Dashboard Web (Blade)
- **D** : Designer UX/UI



## Infrastructure

- **Environnement** : local uniquement
- **Démo mobile** : réseau local HTTP sur `IP_PC:8000`
- **Plan B** : hotspot du téléphone
- **MySQL** : jamais exposé sur le réseau
- **Budget** : zéro


## Licence

Projet académique - Tous droits réservés
