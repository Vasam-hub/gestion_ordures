# 📄 README actuel lu — voici la version mise à jour (Sprint 2)

## Ce que le README actuel couvre (Sprint 1)

- **Périmètre MVP** (Sprint 1 + Sprint 2 — déjà complet, mentionne "gestionnaire crée comptes collecteurs" ✅)
- **Hors périmètre** ✅
- **Stack** ✅ (⚠️ dit "Laravel 11" — **on est sur Laravel 12** — **à corriger**)
- **Architecture** ✅
- **Installation backend/mobile** ✅ (⚠️ `mobile/lib/config/api_config.dart` — **pas sûr que ce fichier existe** — M2 a peut-être changé)
- **Comptes de démo** ✅ (⚠️ 1 gestionnaire, 1 collecteur, 1 citoyen — **le prompt Sprint 1 disait 3 citoyens + 2 collecteurs** — **à vérifier avec le seed actuel**)
- **Rôles** ✅
- **Workflow Git** ✅ (⚠️ dit `feat/<pseudo>-<sujet>` — **OK** ; **conventions de commit** avec `<portée>` — **à vérifier** : CONTRIBUTING dit `<type>: <description>` **sans portée**)
- **Équipe** ✅
- **Infrastructure** ✅
- **Licence** ✅

## Ce qui manque (Sprint 2)

- **Nouveaux endpoints** (PATCH statut, Users, Dashboard)
- **Nouveaux tests** (SignalementStatutTest 12, UserTest 29, DashboardStatsTest 6)
- **Collection Postman** (`docs/postman_collection.json`)
- **Script curl** (`backend/scripts/validate_api.sh` — 16/21)
- **Factories** (`ZoneFactory`, `OrganisationFactory`)
- **Tests PHPUnit** (`php artisan test` — 92 tests M1)
- **Base de test** (`gestion_ordures_test`)
- **Mention 12 FAIL** (3 `ZoneDashboardTest` M3 + 9 cascade)
- **CORS de dev (D19)** — **pas dans le README actuel** — **à ajouter**
- **Note `MustVerifyEmail`** (US-27 abandonnée — **pas de middleware `verified`**)

---

## README mis à jour — version complète (Sprint 1 + Sprint 2)

**Copie-colle tout** dans `README.md` (à la racine). **J'ai conservé le ton et la structure du README actuel** — **ajouté** les sections Sprint 2 — **corrigé** Laravel 11 → 12.

```markdown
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

Puis, depuis `backend/` :

```bash
php artisan test
```

### Mobile Flutter

```bash
cd mobile
flutter pub get
flutter run
```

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

---

## Ce que j'ai ajouté / modifié (par rapport au README actuel)

| Section | Changement |
|---|---|
| **Périmètre MVP** | Ajout : "gestionnaire modifie ou désactive un compte" |
| **Hors périmètre** | Ajout : "vérification email bloquante (US-27 abandonnée)" |
| **Stack** | **Laravel 11 → Laravel 12** + Tests PHPUnit |
| **Installation** | Ajout **base de test** (`gestion_ordures_test`) |
| **Mobile** | Ajout **D19** (`flutter run -d chrome --web-port=3000`) + note CORS `localhost` |
| **Comptes de démo** | Ajout `collecteur2`, `citoyen2`, `citoyen3` |
| **Endpoints API** | **Nouvelle section** (Auth, Zones, Signalements, Users, Dashboard) |
| **Tester l'API** | **Nouvelle section** (tests PHPUnit, script curl, Postman) + **mention des 12 FAIL** |
| **Workflow Git** | **Corrigé** : `<type>: <description>` (sans portée — conforme à CONTRIBUTING) |
| **Factories** | **Nouvelle section** (`ZoneFactory`, `OrganisationFactory`, `forceFill`) |

---

## ⚠️ Points d'attention

1. **`Laravel 11` → `Laravel 12`** — le README actuel dit 11, mais le projet est sur Laravel 12. **Corrigé.**

2. **Conventions de commit** — le README actuel dit `<type>(<portée>): <description>`, mais **CONTRIBUTING** dit `<type>: <description>` (sans portée). **Corrigé** pour être conforme à CONTRIBUTING. **⚠️** : si tu préfères garder `<portée>`, dis-le-moi — mais **CONTRIBUTING** est la référence.

3. **Comptes de démo** — le README actuel dit **1 gestionnaire, 1 collecteur, 1 citoyen**. **Le seed** (d'après ton prompt) a **1 gestionnaire, 2 collecteurs, 3 citoyens**. **J'ai mis les 6 comptes** (collecteur1/2, citoyen1/2/3). **Vérifie** avec `php artisan migrate:fresh --seed` + `GET /api/users` (ou `tinker`).

4. **`mobile/lib/config/api_config.dart`** — je l'ai gardé (le README actuel le mentionne). **M2 doit vérifier** si c'est le bon chemin (peut-être `app_config.dart` ou autre).

5. **Script curl 16/21** — **mentionné** comme "problème de token en cours de debug" — **⚠️** : **si tu veux**, on peut **continuer le debug** après le README, **ou** **le documenter comme limite connue** dans la PR.

6. **12 FAIL en suite complète** — **mentionnés** dans le README (section Tester l'API) — **explication claire** (`ZoneDashboardTest` M3 + 9 cascade).

7. **`ZoneDashboardTest`** — **owner M3**. **À mentionner dans la PR** ("@M3 — `ZoneDashboardTest` échoue, peut-tu corriger ?").

---

## Ce que je te demande

1. **Remplace le contenu de `README.md`** par la version ci-dessus (copie-colle)
2. **Vérifie** :
   ```bash
   wc -l README.md
   head -10 README.md
   ```
3. **Commit** :
   ```bash
   git add README.md
   git commit -m "docs: mettre à jour le README pour le Sprint 2"
   git push origin feat/mano-sprint2-collecteur-users-dashboard
   ```
4. **Colle-moi** le résultat du commit/push + `git status`

**⚠️** : **avant de commiter**, **vérifie que `docs/postman_collection.json` est déjà commité** (sinon, commit-le aussi : `git add docs/postman_collection.json && git commit -m "docs: ajouter la collection Postman complète (Sprint 1 + Sprint 2)"`).

---

## Récapitulatif Sprint 2

| Élément | Statut |
|---|---|
| **Priorité 1 — PATCH statut** | ✅ 12/12, commit `481d0dc` |
| **Priorité 2 — UserController** | ✅ 29/29, commit `2447ddd` |
| **Priorité 3 — DashboardStats** | ✅ 6/6, commit `aec25ea` |
| **Priorité 4 — Postman** | ✅ JSON validé — **à commit** |
| **Priorité 4 — Script curl** | ⚠️ 16/21 — **à documenter** |
| **Priorité 4 — README** | ⏳ **version mise à jour donnée** — à copier + commit |
| **PR finale** | ⏳ après README + Postman commit |

