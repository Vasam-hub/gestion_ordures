
# Gestion des Ordures — Bénin

Solution numérique qui permet aux citoyens de signaler une poubelle pleine,
aux collecteurs de visualiser les points à ramasser par zone et de valider la
collecte, et aux gestionnaires de suivre l'état des signalements via un tableau
de bord.

**Dépôt** : https://github.com/Vasam-hub/gestion_ordures

---

## Sommaire

- [Périmètre du MVP](#périmètre-du-mvp)
- [Hors périmètre explicite](#hors-périmètre-explicite)
- [Stack technique](#stack-technique)
- [Architecture du dépôt](#architecture-du-dépôt)
- [Installation](#installation)
- [Comptes de démonstration](#comptes-de-démonstration)
- [Parcours de démonstration](#parcours-de-démonstration)
- [Rôles utilisateurs](#rôles-utilisateurs)
- [Endpoints API](#endpoints-api)
- [Tests](#tests)
- [Workflow Git](#workflow-git)
- [Équipe](#équipe)

---

## Périmètre du MVP

Le projet couvre les fonctionnalités suivantes :

- Un citoyen s'inscrit, se connecte, et signale une poubelle pleine en
  choisissant une zone dans une liste prédéfinie et en ajoutant une description
  libre.
- Un citoyen consulte ses signalements et leur statut.
- Un citoyen peut, de manière facultative, fournir la position GPS de son
  téléphone au moment du signalement.
- Un collecteur affecté à une ou plusieurs zones voit la liste des signalements
  de ses zones, triée par ancienneté.
- Un collecteur passe un signalement de `en_attente` à `en_cours`, puis de
  `en_cours` à `collecte`.
- Un collecteur peut ouvrir la position d'un signalement dans l'application de
  cartes de son téléphone.
- Un collecteur peut consulter un ordre de visite suggéré pour une zone :
  liste ordonnée par plus proche voisin, avec distances et temps estimés.
- Un gestionnaire voit un dashboard avec les compteurs par statut, les
  compteurs par zone, les derniers signalements et le taux de collecte.
- Un gestionnaire crée, modifie et supprime les zones.
- Un gestionnaire consulte le détail d'une zone avec l'ordre de visite suggéré.
- Un gestionnaire crée des comptes collecteurs et gestionnaires, avec un rôle
  et, pour un collecteur, une ou plusieurs zones affectées.
- Un gestionnaire modifie ou désactive un compte (nom, statut actif,
  organisation, zones).

## Hors périmètre explicite

- Notifications push
- Mode hors-ligne
- Photo dans le formulaire de signalement
- Temps réel (WebSocket, polling)
- Paiement et facturation
- Multi-langue
- Vérification d'email bloquante (le champ `email_verified_at` reste null,
  aucune route n'est bloquée)
- Export CSV des statistiques
- Gestion des poubelles habituelles du citoyen
- Filtrage par organisation dans le dashboard (`organisation_id` est ignoré
  silencieusement si fourni)
- Itinéraire optimal au sens TSP (le projet fournit une suggestion par plus
  proche voisin, non optimale)

## Stack technique

- **Backend** : Laravel 12, API REST avec Laravel Sanctum, dashboard Blade
- **Base de données** : MySQL via XAMPP
- **Mobile** : Flutter, application unique pour citoyens et collecteurs
- **Dashboard web** : Laravel Blade, réservé aux gestionnaires
- **Tests** : PHPUnit pour le backend, `flutter test` pour le mobile

## Architecture du dépôt

```

gestion_ordures/
├── backend/     # Laravel 12 — API REST + dashboard Blade
├── mobile/      # Application Flutter — citoyen et collecteur
├── Rapport de projet.pdf    # le rapport pdf du projet
└── README.md    # Ce fichier

```

## Installation

### Prérequis

- PHP 8.2 ou plus
- Composer 2.x
- MySQL via XAMPP
- Node.js 18 ou plus (pour les assets Vite de Laravel)
- Flutter SDK 3.x (développé avec 3.50.x)
- Git

### Backend Laravel

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Configurer les variables de base de données dans backend/.env :

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=gestion_ordures
DB_USERNAME=root
DB_PASSWORD=
```

Créer la base et lancer les migrations + seeders :

```bash
# Dans MySQL (phpMyAdmin ou CLI)
CREATE DATABASE gestion_ordures CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# Depuis le terminal
php artisan migrate:fresh --seed
php artisan serve
```

Le serveur démarre sur http://127.0.0.1:8000.

Base de données de test

Les tests PHPUnit utilisent une base MySQL dédiée (gestion_ordures_test).
Créer la base une fois :

```sql
CREATE DATABASE gestion_ordures_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Puis lancer les tests :

```bash
cd backend
php artisan test
```

Si des tests échouent avec Duplicate entry ... for key 'zones_nom_unique', la
base de test contient des données résiduelles d'une exécution précédente :

```bash
DB_DATABASE=gestion_ordures_test php artisan migrate:fresh --force
php artisan test
```

Mobile Flutter

L'URL de l'API n'est jamais codée en dur : elle est fournie au lancement par
--dart-define=API_BASE_URL=.... Ne pas modifier
mobile/lib/config/api_config.dart pour changer l'URL — utiliser --dart-define.

Le serveur Laravel doit tourner dans un autre terminal (php artisan serve).

Émulateur Android — validation de référence

```bash
cd mobile
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api
```

10.0.2.2 est l'adresse du PC vue depuis l'émulateur Android. localhost ne
fonctionne pas : l'émulateur a sa propre pile réseau.

Chrome — itération visuelle rapide

```bash
cd mobile
flutter run -d chrome --no-web-resources-cdn --dart-define=API_BASE_URL=http://localhost:8000/api
```

Chrome sert à itérer rapidement sur le rendu. La validation de référence d'un
sprint reste l'émulateur Android. Le CORS de développement est déjà configuré
côté backend (backend/config/cors.php, origines localhost uniquement). Le
dossier web/ généré par Flutter n'est jamais modifié.

--no-web-resources-cdn charge les ressources web localement : cela évite une
page blanche si le CDN distant est injoignable.

⚠️ Sur Chrome, utiliser http://localhost:... et non http://127.0.0.1:... :
le pattern CORS n'accepte que localhost.

Téléphone physique sur le même WiFi

```bash
# Terminal 1 : le serveur doit écouter sur toutes les interfaces
cd backend
php artisan serve --host=0.0.0.0 --port=8000

# Relever l'adresse IPv4 du PC
ipconfig          # Windows
ifconfig          # Linux / macOS

# Terminal 2
cd mobile
flutter run --dart-define=API_BASE_URL=http://<IP_PC>:8000/api
```

Le pare-feu Windows doit autoriser le port 8000. Plan B : si le WiFi isole les
clients, le PC se connecte au hotspot du téléphone, l'IP du PC change, la même
forme d'URL s'applique.

Contraintes mobile à respecter

· Tous les imports Material passent par package:material_ui/material_ui.dart.
  Jamais package:flutter/material.dart.
· Les transitions d'authentification (connexion, inscription, déconnexion)
  utilisent Navigator.pushAndRemoveUntil avec (route) => false. Jamais
  pushReplacement.
· Aucune couleur ni taille codée en dur dans les écrans : tout passe par
  AppTokens et Theme.of(context).
· Les imports internes utilisent package:mobile/....
· Aucun package de state management externe (Provider, Riverpod, Bloc) n'est
  utilisé : l'état local vit dans les widgets et dans main.dart.

Vérifications mobile avant PR

```bash
cd mobile
dart format lib test
flutter analyze
flutter test
grep -rn "flutter/material.dart" lib test    # doit être vide
grep -rn "pushReplacement" lib               # doit être vide
```

Comptes de démonstration

Après php artisan migrate:fresh --seed, les comptes suivants sont disponibles.
Le mot de passe est password pour tous.

· Gestionnaire : admin@test.com
· Collecteurs : collecteur1@test.com, collecteur2@test.com
· Citoyens : citoyen1@test.com, citoyen2@test.com, citoyen3@test.com

Les zones, organisations et signalements de démo sont créés par les seeders :

· 3 zones : Zone A, Zone B, Zone C
· 2 organisations : Mairie de Cotonou, PME Collecte Plus
· 10 signalements répartis sur les 3 zones (5 en_attente, 3 en_cours,
  2 collecte), tous porteurs de coordonnées GPS pour rendre l'itinéraire
  suggéré démontrable.

Parcours de démonstration

Parcours citoyen (mobile)

1. Lancer le backend, puis le mobile sur la cible choisie.
2. « Créer un compte » : nom, email, mot de passe (8 caractères minimum),
   confirmation. L'inscription connecte automatiquement.
3. Choisir une zone, saisir une description facultative.
4. Optionnel : appuyer sur « Utiliser ma position » pour fournir la position
   GPS (permission Android demandée). Le signalement reste possible sans
   position : la zone est le seul champ géographique obligatoire.
5. Appuyer sur « Signaler ». Le signalement apparaît dans « Mes signalements »
   avec le badge « En attente ».
6. Se déconnecter.

Parcours collecteur (mobile)

1. Se connecter avec collecteur1@test.com / password.
2. L'écran « Espace collecteur » liste les signalements des zones affectées au
   collecteur, triés du plus ancien au plus récent.
3. Sur un signalement « En attente », appuyer sur « Prendre en charge » : le
   badge passe à « En cours ».
4. Appuyer sur « Valider la collecte » : le badge passe à « Collecté » et le
   signalement n'a plus d'action possible.
5. Sur un signalement portant des coordonnées, appuyer sur « Ouvrir dans Maps »
   pour ouvrir l'application de cartes native sur la position.
6. Appuyer sur l'icône « Itinéraire suggéré » dans la barre d'en-tête pour
   ouvrir l'écran dédié : sélection d'une zone, affichage de l'ordre de visite
   suggéré (positions, distances, temps estimés, totaux), bloc « Signalements
   sans coordonnées » si applicable, bouton Maps par étape.
7. Se déconnecter.

Un collecteur sans zone affectée voit une liste vide avec un message explicite.
Un collecteur affecté à plusieurs zones voit les signalements de toutes ses
zones.

Parcours gestionnaire (dashboard web)

1. Ouvrir http://127.0.0.1:8000/login.
2. Se connecter avec admin@test.com / password.
3. http://127.0.0.1:8000/dashboard : 4 cartes KPI (total, en attente, en
   cours, collecté), taux de collecte, tableau des 10 derniers signalements,
   compteurs par zone.
4. http://127.0.0.1:8000/dashboard/zones : liste, création, modification et
   suppression logique des zones.
5. Cliquer sur « Voir » sur une zone : page de détail avec l'ordre de visite
   suggéré (même calcul que le mobile), totaux, bloc « Signalements sans
   coordonnées » si applicable, états vides.
6. http://127.0.0.1:8000/dashboard/users : liste filtrable (rôle, actif),
   création d'un collecteur ou d'un gestionnaire, modification, désactivation
   logique. Un gestionnaire ne peut ni se désactiver lui-même ni désactiver le
   dernier gestionnaire actif.

Un citoyen ou un collecteur qui tente d'ouvrir /dashboard, /dashboard/zones
ou /dashboard/users est refusé.

Rôles utilisateurs

Le projet identifie trois rôles fermés :

· citoyen : utilisateur qui signale une poubelle pleine. Correspond aux
  ménages qui produisent les déchets.
· collecteur : agent de terrain qui ramasse les ordures. Correspond aux
  agents de pré-collecte des PME et groupements d'intérêt économique, et aux
  agents de la SGDS-GN.
· gestionnaire : rôle de pilotage qui regroupe la fonction exercée par les
  mairies (service technique hygiène et assainissement) et par les entreprises
  de collecte (SGDS-GN, PME).

Endpoints API

Tous les endpoints sont préfixés par /api. Authentification par Bearer
token (Sanctum). Réponses en { "data": ... } pour les succès, et
{ "message": "...", "errors": {...} } pour les erreurs 422.

Auth

Méthode URI Rôle Réponse
POST /register public 201 { data: { user, token } }
POST /login public 200 { data: { user, token } }
POST /logout authentifié 204
GET /me authentifié 200 { data: user }

Zones

Méthode URI Rôle Réponse
GET /zones tous 200 { data: [zones] }
POST /zones gestionnaire 201 { data: zone }
PATCH /zones/{zone} gestionnaire 200 { data: zone }
DELETE /zones/{zone} gestionnaire 204 (ou 422 si la zone est référencée par un signalement ou un collecteur)

Signalements

Méthode URI Rôle Réponse
GET /signalements périmètre par rôle 200 { data: [signalements], links, meta }
GET /signalements/{id} périmètre par rôle 200 { data: signalement } (403 hors périmètre, 404 inexistant)
POST /signalements citoyen 201 { data: signalement }
PATCH /signalements/{id}/statut collecteur affecté ou gestionnaire 200 { data: signalement } (422 transition invalide)

Transitions autorisées : en_attente → en_cours, en_cours → collecte.
collecte est terminal. collecte_par et collecte_at sont renseignés par le
serveur au passage à collecte. Un citoyen ne peut pas changer un statut, même
le sien. Un collecteur ne peut changer le statut que d'un signalement d'une
zone à laquelle il est affecté.

Users (gestionnaire)

Méthode URI Rôle Réponse
GET /users gestionnaire 200 { data: [users] } (filtres role, actif)
POST /users gestionnaire 201 { data: user } (rôle collecteur ou gestionnaire, zone_ids pour collecteur)
PATCH /users/{id} gestionnaire 200 { data: user } (le champ role est refusé)
DELETE /users/{id} gestionnaire 204 (désactivation logique, garde-fous : pas d'auto-désactivation, pas de désactivation du dernier gestionnaire actif)

Dashboard (gestionnaire)

Méthode URI Rôle Réponse
GET /dashboard/stats gestionnaire 200 { data: { total, par_statut, par_zone, derniers, taux_collecte } }

Tournées (collecteur affecté ou gestionnaire)

Méthode URI Rôle Réponse
GET /tournees/suggestion?zone_id={id} collecteur affecté ou gestionnaire 200 { data: { zone, ordre_visite, distance_totale_km, temps_estime_total_min, signalements_sans_coordonnees } } (403 hors périmètre, 404 zone inexistante, 422 zone_id manquant)

Tests

Backend — PHPUnit

```bash
cd backend
php artisan test
```

La suite complète couvre des tests répartis sur les fichiers suivants :

· AuthTest : inscription, connexion, déconnexion, /me
· ZoneTest : CRUD zones, unicité du nom, suppression bloquée si référencée
· SignalementTest  : création, lecture, périmètre par rôle, validation
· SignalementStatutTest  : transitions de statut, RM-04, RM-05, RM-10, RM-11
· UserTest  CRUD users, garde-fous de désactivation, refus de modifier le rôle
· DashboardStatsTest  : statistiques
· TourneeSuggestionTest  : suggestion d'itinéraire, exclusion des collectés, séparation des signalements sans coordonnées
· Tests dashboard : CRUD zones et users côté dashboard, page de détail d'une zone avec ordre de visite suggéré, ItineraireService
· ExampleTest : test de base Laravel

Mobile — flutter test

```bash
cd mobile
flutter test
```

Les tests widget couvrent : écran de connexion, inscription, espace citoyen
(signalement, liste, états), espace collecteur (liste, prise en charge,
validation, Maps), écran d'itinéraire suggéré (rendu, ordre, totaux, bloc sans
coordonnées, états, gestion des erreurs 401/403/404/422/500, bouton Maps),
et le composant partagé de carte de signalement.

Script de validation curl

Un script backend/scripts/validate_api.sh valide le parcours API complet
(authentification, zones, signalements, statuts, users, dashboard, tournées)
sans Postman ni jq. Il utilise un fichier temporaire pour éviter les
problèmes de quoting curl sous Git Bash.

```bash
cd backend
bash scripts/validate_api.sh
```

Workflow Git

Branches

· main : réservée à la livraison finale (protégée)
· develop : branche d'intégration
· feat/<pseudo>-<sujet> : branches de fonctionnalités, créées depuis develop

Conventions de commit

Format : <type>: <description>, en français, à l'impératif, sans portée.

Types autorisés : feat, fix, docs, style, refactor, test, chore.

Exemples :

· feat: ajouter le changement de statut des signalements
· fix: corriger la validation des coordonnées GPS
· docs: mettre à jour le README

Processus de merge

1. Créer une branche feat/<pseudo>-<sujet> depuis develop
2. Développer et committer régulièrement
3. Pousser la branche vers origin
4. Créer une pull request vers develop
5. Obtenir la revue d'au moins un autre membre
6. Merger après approbation

Aucun commit direct sur main ou develop. Une migration déjà mergée n'est
jamais modifiée : on en crée une nouvelle.

Factories

Deux factories ont été ajoutées pour les tests backend :

· ZoneFactory : crée une zone avec un nom unique
· OrganisationFactory : crée une organisation

UserFactory (Laravel standard) existe déjà. Le modèle User n'expose pas
role, organisation_id, actif dans $fillable : dans les tests, utiliser
forceFill([...])->save() pour assigner ces champs.


Licence

Projet académique — Tous droits réservés.


