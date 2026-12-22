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
- Un gestionnaire modifie ou désactive un compte (nom, statut actif, organisation, zones).

## Hors périmètre explicite

- Notifications push
- Mode hors-ligne
- Photo obligatoire ou optionnelle dans le formulaire
- Position GPS exploitée dans un calcul
- Optimisation d'itinéraire algorithmique
- Temps réel (WebSocket, polling)
- Paiement et facturation
- Multi-langue
- Vérification d'email bloquante (US-27, abandonnée — `email_verified_at` peut rester null, aucune route n'est bloquée)

## Stack technique

- **Backend** : Laravel 12 avec API REST (Sanctum pour l'authentification) et dashboard Blade
- **Base de données** : MySQL via XAMPP
- **Mobile** : Flutter (application unique pour citoyens et collecteurs)
- **Dashboard web** : Laravel Blade (gestionnaires uniquement)
- **Tests** : PHPUnit (PHPUnit 11, Laravel 12)

## Architecture du dépôt

```
gestion_ordures/
├── backend/          # Laravel 12 (API + dashboard Blade)
├── mobile/           # Application Flutter
├── docs/             # Documentation projet (MCD, user stories, contrats, collection Postman)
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

### Base de données de test

Les tests PHPUnit utilisent une **base MySQL dédiée** (`gestion_ordures_test`). Créez-la une fois :

```sql
CREATE DATABASE gestion_ordures_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Puis lancez les tests :

```bash
cd backend
php artisan test
```

Si des tests échouent avec `Duplicate entry ... for key 'zones_nom_unique'`, la
base de test contient des données résiduelles d'une exécution précédente.
Réinitialisez-la, puis relancez :

```bash
DB_DATABASE=gestion_ordures_test php artisan migrate:fresh --force
php artisan test
```

### Mobile Flutter

L'URL de l'API n'est **jamais codée en dur** : elle est fournie au lancement par
`--dart-define=API_BASE_URL=...`. Ne modifiez pas
`mobile/lib/config/api_config.dart`.

Le serveur Laravel doit tourner dans un autre terminal (`php artisan serve`).

#### Émulateur Android — validation de référence

```bash
cd mobile
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api
```

`10.0.2.2` est l'adresse de votre PC vue depuis l'émulateur Android. `localhost`
ne fonctionne pas : l'émulateur a sa propre pile réseau.

#### Chrome — itération visuelle rapide (D19)

```bash
cd mobile
flutter run -d chrome --no-web-resources-cdn --dart-define=API_BASE_URL=http://localhost:8000/api
```

Chrome sert à itérer vite sur le rendu. La validation de référence d'un sprint
reste l'émulateur Android (D19). Le CORS de développement est déjà configuré
côté backend (`backend/config/cors.php`). Le dossier `web/` généré par Flutter
n'est jamais modifié.

`--no-web-resources-cdn` charge les ressources web localement : cela évite une
page blanche si le CDN distant est injoignable.

#### Téléphone physique sur le même WiFi

```bash
# Terminal 1 : le serveur doit écouter sur toutes les interfaces
cd backend
php artisan serve --host=0.0.0.0 --port=8000

# Relevez l'adresse IPv4 du PC
ipconfig          # Windows
ifconfig          # Linux / macOS

# Terminal 2
cd mobile
flutter run --dart-define=API_BASE_URL=http://<IP_PC>:8000/api
```

Le pare-feu Windows doit autoriser le port 8000. Plan B (D11) : le PC se connecte
au hotspot du téléphone, l'IP du PC change, la même forme d'URL s'applique.

#### Vérifications mobile avant PR

```bash
cd mobile
dart format lib test
flutter analyze
flutter test
grep -rn "flutter/material.dart" lib test    # doit être vide (D18)
grep -rn "pushReplacement" lib               # doit être vide (D20)
```

Contraintes mobile à respecter :

- Tous les imports Material passent par `package:material_ui/material_ui.dart`.
  Jamais `package:flutter/material.dart` (D18).
- Les transitions d'authentification utilisent `Navigator.pushAndRemoveUntil`
  avec `(route) => false`. Jamais `pushReplacement` (D20).
- Aucune couleur ni taille codée en dur dans les écrans : tout passe par
  `AppTokens` et `Theme.of(context)` (design system).
- Les imports internes utilisent `package:mobile/...`.
L'application mobile se connecte au backend via l'IP locale du PC (ex: `http://192.168.1.100:8000`). Configurez cette adresse dans `mobile/lib/config/api_config.dart` (ou `mobile/lib/config/app_config.dart` selon l'état du projet).

#### Développement web (D19)

Pour itérer visuellement dans Chrome, l'API autorise les origines `localhost` en développement (CORS) :

```bash
flutter run -d chrome --web-port=3000 --dart-define=API_BASE_URL=http://localhost:8000/api
```

`config/cors.php` autorise `http://localhost:3000`, `8080`, `5173` et tout `http://localhost:*` (pattern). **Pas de `*`** — origines limitées à `localhost` (dev uniquement).

⚠️ Utiliser `http://localhost:...` (pas `http://127.0.0.1:...`) — le pattern CORS n'accepte que `localhost`.

## Comptes de démonstration

Après `php artisan migrate:fresh --seed`, les comptes suivants sont disponibles :

- **Gestionnaire** : `admin@test.com` / `password`
- **Collecteurs** : `collecteur1@test.com`, `collecteur2@test.com` / `password`
- **Citoyens** : `citoyen1@test.com`, `citoyen2@test.com`, `citoyen3@test.com` / `password`

## Parcours de démonstration

### Parcours citoyen (mobile)

1. Lancer le backend, puis le mobile sur la cible choisie.
2. « Créer un compte » : nom, email, mot de passe (8 caractères minimum),
   confirmation. L'inscription connecte automatiquement.
3. Choisir une zone, saisir une description facultative, appuyer sur « Signaler ».
4. Le signalement apparaît dans « Mes signalements » avec le badge « En attente ».
   La zone est le seul champ géographique obligatoire : signaler sans position
   GPS reste possible.
5. Se déconnecter.

### Parcours collecteur (mobile)

1. Se connecter avec `collecteur1@test.com` / `password`.
2. L'écran « Espace collecteur » liste les signalements des zones affectées au
   collecteur, du plus ancien au plus récent.
3. Sur un signalement « En attente », appuyer sur « Prendre en charge » : le
   badge passe à « En cours ».
4. Appuyer sur « Valider la collecte » : le badge passe à « Collecté » et le
   signalement n'a plus d'action possible.
5. Se déconnecter.

Un collecteur sans zone affectée voit une liste vide avec un message explicite.
Un collecteur affecté à plusieurs zones voit les signalements de toutes ses
zones.

### Parcours gestionnaire (dashboard web)

1. Ouvrir `http://127.0.0.1:8000/login`.
2. Se connecter avec `admin@test.com` / `password`.
3. Ouvrir `http://127.0.0.1:8000/dashboard/zones` : liste, création, modification
   et suppression logique des zones.

Un citoyen ou un collecteur qui tente d'ouvrir `/dashboard` est refusé.

## Rôles utilisateurs

Le projet identifie trois rôles fermes :

- **citoyen** : utilisateur qui signale une poubelle pleine. Correspond aux ménages qui produisent les déchets.
- **collecteur** : agent de terrain qui ramasse les ordures. Correspond aux agents de pré-collecte des PME et groupements d'intérêt économique, et aux agents de la SGDS-GN.
- **gestionnaire** : rôle de pilotage qui regroupe la fonction exercée par les mairies (service technique hygiène et assainissement) et par les entreprises de collecte (SGDS-GN, PME).

## Endpoints API

Tous les endpoints sont préfixés par `/api`. Authentification par **Bearer token** (Sanctum). Les réponses suivent `{ "data": ... }` (succès) et `{ "message": "...", "errors": {...} }` (erreur 422).

### Auth
| Méthode | URI | Rôle | Réponse |
|---|---|---|---|
| POST | `/register` | public | 201 `{ data: { user, token } }` |
| POST | `/login` | public | 200 `{ data: { user, token } }` |
| POST | `/logout` | authentifié | 204 |
| GET | `/me` | authentifié | 200 `{ data: user }` |

### Zones
| Méthode | URI | Rôle | Réponse |
|---|---|---|---|
| GET | `/zones` | tous | 200 `{ data: [zones] }` |
| POST | `/zones` | gestionnaire | 201 `{ data: zone }` |
| PATCH | `/zones/{zone}` | gestionnaire | 200 `{ data: zone }` |
| DELETE | `/zones/{zone}` | gestionnaire | 204 (ou 422 si référencée, RM-12) |

### Signalements
| Méthode | URI | Rôle | Réponse |
|---|---|---|---|
| GET | `/signalements` | périmètre par rôle | 200 `{ data: [signalements], links, meta }` |
| GET | `/signalements/{id}` | périmètre par rôle | 200 `{ data: signalement }` (403 hors périmètre, 404 inexistant) |
| POST | `/signalements` | citoyen | 201 `{ data: signalement }` |
| PATCH | `/signalements/{id}/statut` | collecteur affecté ou gestionnaire | 200 `{ data: signalement }` (422 transition invalide) |

### Users (gestionnaire)
| Méthode | URI | Rôle | Réponse |
|---|---|---|---|
| GET | `/users` | gestionnaire | 200 `{ data: [users] }` (filtres `role`, `actif`) |
| POST | `/users` | gestionnaire | 201 `{ data: user }` (rôle collecteur ou gestionnaire, `zone_ids` pour collecteur) |
| PATCH | `/users/{id}` | gestionnaire | 200 `{ data: user }` (refuse `role`, garde-fous D4) |
| DELETE | `/users/{id}` | gestionnaire | 204 (désactivation logique, garde-fous D4) |

### Dashboard (gestionnaire)
| Méthode | URI | Rôle | Réponse |
|---|---|---|---|
| GET | `/dashboard/stats` | gestionnaire | 200 `{ data: { total, par_statut, par_zone, derniers, taux_collecte } }` |

**Transitions de statut autorisées (RM-04)** : `en_attente → en_cours` (US-05), `en_cours → collecte` (US-06). `collecte` est terminal (RM-10). `collecte_par` et `collecte_at` sont renseignés par le serveur (RM-11).

## Tester l'API

### Tests PHPUnit

```bash
cd backend
php artisan test
```

**Total M1** : 92 tests (AuthTest 8, ZoneTest 11, SignalementTest 24, SignalementStatutTest 12, UserTest 29, DashboardStatsTest 6, ExampleTest 2).

**⚠️ Tests en échec connus (hors périmètre M1)** : 3 tests `ZoneDashboardTest` (M3) + 9 tests en cascade (`UserTest` × 6 + `DashboardStatsTest` × 3) — `UniqueConstraintViolationException: Duplicate entry 'Zone A'` sur `ZoneDashboardTest`, qui casse `RefreshDatabase` pour les tests suivants. **En `--filter`, tous les tests M1 passent** :
- `php artisan test --filter=AuthTest` → 8/8
- `php artisan test --filter=ZoneTest` → 11/11
- `php artisan test --filter=SignalementTest` → 24/24
- `php artisan test --filter=SignalementStatutTest` → 12/12
- `php artisan test --filter=UserTest` → 29/29
- `php artisan test --filter=DashboardStatsTest` → 6/6

### Script curl (validation API)

```bash
cd backend
bash scripts/validate_api.sh
```

Valide 21 étapes (Sprint 1 + Sprint 2) sans Postman ni `jq`. **État actuel** : 16/21 PASS (5 FAIL sur `TOKEN_GESTIONNAIRE` — problème de token en cours de debug, `auth('sanctum')->user()` retourne bien l'admin, le token est en DB). **Le script utilise un fichier temporaire** (`--data-binary @fichier`) pour éviter les problèmes de quoting `curl` sous Git Bash.

### Collection Postman

Importable dans Postman : **`docs/postman_collection.json`** (JSON v2.1, 17 endpoints).

> ⚠️ **Postman Local Mode** ne supporte plus le JSON (bandeau rouge "Upgrade to v3"). **Deux options** : se connecter à un **compte Postman gratuit** (JSON OK en ligne) ou cliquer sur **`Upgrade to v3`** (conversion YAML).

Dossiers : **Auth**, **Zones**, **Signalements**, **Statut signalement**, **Users**, **Dashboard**.

## Workflow Git

### Branches

- `main` : réservée à la livraison finale (protégée)
- `develop` : branche d'intégration continue
- `feat/<pseudo>-<sujet>` : branches de fonctionnalités, créées depuis `develop`

### Conventions de commit

Format : `<type>: <description>` (conforme à `docs/doc_for_Contributing_1797550080927.pdf` — **sans portée**)

Types autorisés : `feat`, `fix`, `docs`, `style`, `refactor`, `test`, `chore`

Exemples :
- `feat: ajouter le changement de statut des signalements`
- `fix: corriger la validation des coordonnées GPS`
- `docs: mettre à jour le README`

### Processus de merge

1. Créer une branche `feat/<pseudo>-<sujet>` depuis `develop`
2. Développer et committer régulièrement
3. Pousser la branche vers origin
4. Créer une pull request vers `develop`
5. Obtenir une revue d'au moins un autre membre
6. Merger après approbation

Aucun commit direct n'est autorisé sur `main` ou `develop`. Une migration déjà mergée n'est jamais modifiée : on en crée une nouvelle.

## Factories (tests)

Pour les tests, deux factories ont été ajoutées dans `backend/database/factories/` :
- `ZoneFactory` — crée une zone avec un nom unique
- `OrganisationFactory` — crée une organisation

`UserFactory` (Laravel standard) existe déjà. **Note** : `User` n'a pas `role`, `organisation_id`, `actif` dans `$fillable` (RM-22) → dans les tests, utiliser `forceFill([...])->save()`.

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
```

### Tournées (US-28)
| Méthode | URI | Rôle | Réponse |
|---|---|---|---|
| GET | `/tournees/suggestion?zone_id={id}` | collecteur affecté ou gestionnaire | 200 `{ data: { zone, ordre_visite, distance_totale_km, temps_estime_total_min, signalements_sans_coordonnees } }` (403 hors périmètre, 404 zone inexistante, 422 zone_id manquant) |
