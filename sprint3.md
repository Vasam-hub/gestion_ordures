# Journal de clôture — Sprint 3 M3

## Ce qui est livré

- `ItineraireService` : calcul de l’ordre de visite par plus proche voisin,
  distance haversine, temps estimé, séparation des signalements sans
  coordonnées et exclusion des signalements collectés.
- `ZoneController::show` : appel unique au service et passage du résultat à la
  vue de détail.
- Route `dashboard.zones.show` : `GET /dashboard/zones/{zone}`, protégée par
  `auth + role:gestionnaire`.
- Vue `dashboard.zones.show` : en-tête de zone, ordre de visite, distances,
  temps estimés, totaux, bloc des signalements sans coordonnées et états
  vides.
- Lien « Voir » depuis `dashboard.zones.index` vers le détail d’une zone.
- Tests unitaires du service, tests fonctionnels du détail et correction
  M3-9 des noms fixes dans `ZoneDashboardTest`.

## Ce qui est abandonné ou reporté

- US-11 : filtre par organisation dans le dashboard, facultatif si le temps
  reste.
- Modification de `ItineraireService` après merge : aucune, sauf PR relue
  par M1.
- Modification des fichiers M1/M2, des modèles, migrations, seeders, API,
  mobile et CSS : aucune.

## Écarts par rapport au plan

- La vue utilise uniquement les classes CSS existantes.
- La cible des boutons de la vue de détail utilise un style inline
  `min-height: 44px`, conformément à P8, sans modifier `dashboard.css` ni
  `tokens.css`.
- La structure du service suit les clés définies dans le prompt M3.
- Les tests unitaires utilisent `RefreshDatabase` pour créer les données
  nécessaires.

## Bugs connus

- Aucun bug connu sur le périmètre M3 après les tests automatisés.
- La suite complète dépend de la branche contenant les tests M1/M2. Dans la
  branche locale `branch1M3`, la suite initiale contenait 21 tests.

## Leçons pour le sprint suivant

- Lire les fichiers existants avant toute modification chirurgicale.
- Conserver un seul algorithme dans `ItineraireService` et le réutiliser.
- Utiliser des noms uniques dans les tests qui créent des zones.
- Vérifier les routes statiques avant les routes avec modèle lié.

## Ce qui a été fait

Sprint 3 M3 — Visualisation de l’ordre de visite suggéré :

- Service `ItineraireService::suggerer(Zone $zone): array`.
- Algorithme nearest neighbor avec Haversine et vitesse 15 km/h.
- Exclusion des signalements collectés.
- Séparation des signalements sans coordonnées, triés par ancienneté.
- Point de départ fixé au plus ancien signalement localisable.
- Protection de la route par `auth + role:gestionnaire`.
- Vue de détail avec états vides, totaux et bloc dédié.
- Lien depuis la liste des zones.
- Six cas unitaires et huit tests fonctionnels.
- Correction M3-9 de `ZoneDashboardTest`.

## Comment tester

### Vérifications automatisées

```powershell
cd backend
php artisan route:list --path=dashboard/zones
php artisan test
php artisan view:cache
```

Résultat attendu :

- La route `dashboard.zones.show` est enregistrée.
- Les tests unitaires `ItineraireServiceTest` passent.
- Les tests fonctionnels `ZoneShowDashboardTest` passent.
- La suite complète `php artisan test` passe sans collision de nom de zone.
- Les vues Blade sont compilées avec succès.

Résultat local vérifié :

- La suite complète passe avec 35 tests et 99 assertions.
- La route `dashboard.zones.show` est enregistrée sur
  `GET|HEAD /dashboard/zones/{zone}`.
- `php artisan view:cache` compile les vues Blade avec succès.

### Test manuel du détail

1. Se connecter avec `admin@test.com / password`.
2. Ouvrir `http://127.0.0.1:8000/dashboard/zones`.
3. Cliquer sur « Voir » pour une zone.
4. Vérifier l’ordre de visite, les positions, les distances et les temps.
5. Vérifier les totaux de distance et de temps.
6. Vérifier le bloc « Signalements sans coordonnées » lorsque nécessaire.
7. Ouvrir une zone sans signalement et vérifier l’état vide.

### Test manuel de la collecte

1. Créer un signalement avec coordonnées dans une zone.
2. Recharger la page de détail et vérifier qu’il apparaît dans l’ordre.
3. Marquer ce signalement comme collecté.
4. Recharger la page et vérifier qu’il est retiré de l’ordre.

### Test du refus de rôle

1. Se déconnecter.
2. Se connecter avec un compte citoyen puis ouvrir
   `/dashboard/zones/{zone}`.
3. Répéter avec un compte collecteur.

Résultat attendu : accès refusé par le middleware `role:gestionnaire`.

## Limites connues

- US-11 reste facultative.
- La vue ne modifie pas `dashboard.css` ni `tokens.css`.
- Aucun contrôle de filtre organisation n’est ajouté.
- L’algorithme est nearest neighbor ; il ne garantit pas une solution globale
  optimale.

## Références

- User stories : US-28.
- Règles métier : RM-26.
- MCD/MLD : table `signalements`, colonnes `statut`, `latitude`,
  `longitude`, `created_at`.
- RBAC : accès dashboard réservé au gestionnaire.
- Architecture : dashboard Blade avec routes `/dashboard/*`.
- Design system : P1 à P10, notamment P3 et P8.
- Décisions : D10, ADR-04.
- Documents : `12_DESIGN_SYSTEM.md`, `03_USER_STORIES.md`,
  `05_MCD_MLD.md`, `04_RBAC.md`, `02_REGLES_METIER.md`,
  `07_ARCHITECTURE.md`, `DECISIONS.md`, `CONTRIBUTING.md`.

## Revue attendue

- Revue M2 ou M1 avant merge sur `develop`.
- Relecture M2 obligatoire si les tokens ou `dashboard.css` sont touchés.
- Relecture M1 obligatoire si `ItineraireService.php` est modifié après
  merge.

## Checklist

- [x] `ItineraireService.php` existe avec `suggerer(Zone $zone): array`.
- [x] Test unitaire du service couvre les six cas.
- [x] Route `dashboard.zones.show` enregistrée.
- [x] `ZoneController::show` appelle `ItineraireService`.
- [x] Vue de détail affichée pour un gestionnaire.
- [x] Bloc des signalements sans coordonnées affiché.
- [x] Lien depuis la liste des zones ajouté.
- [x] Citoyen et collecteur refusés.
- [x] Zone inexistante retournée en 404.
- [x] Correction M3-9 appliquée à `ZoneDashboardTest`.
- [x] Aucun modèle, migration, seeder, route API ou fichier mobile modifié.
- [x] Aucun fichier CSS modifié.
- [x] Suite complète `php artisan test` vérifiée.
- [x] Compilation Blade vérifiée.
- [ ] PR relue puis mergée sur `develop`.


---

## M1 — Backend API (US-28)

### Commits M1

- `7fbece4` — `fix: corriger l'emplacement des routes users et dashboard dans auth:sanctum`
- `cfdf8d1` — `feat: ajouter l'endpoint de suggestion de tournée (US-28)`
- `8d9954e` — `docs: mettre à jour Postman et README pour US-28`

**Branche M1** : `feat/mano-sprint3-tournees-suggestion`

### Ce qui est livré

#### Endpoint

| Méthode | URI | Rôle | Permission |
|---|---|---|---|
| GET | `/api/tournees/suggestion?zone_id={id}` | collecteur affecté ou gestionnaire | `signalement.read.zone` |

- **Nom de route** : `api.tournees.suggestion`
- **Middlewares** : `auth:sanctum` + `role:collecteur,gestionnaire`
- **Validation** : `zone_id` requis, entier
- **Zone inexistante** → 404 (`Zone::findOrFail`)
- **Vérification contextuelle** : collecteur affecté à la zone ou gestionnaire (`SignalementPolicy::viewZone`). Citoyen → 403. Collecteur hors zone → 403 (non-divulgation).
- **Option A** : appelle `ItineraireService::suggerer($zone)` (owner M3) — **ne réécrit pas l'algorithme**.
- **RM-26** : `collecte` et sans-coordonnées exclus de `ordre_visite` ; les sans-coordonnées sont dans `signalements_sans_coordonnees`.
- **Réponse 200** : `{ data: { zone, ordre_visite, distance_totale_km, temps_estime_total_min, signalements_sans_coordonnees } }`

#### Code

- `app/Http/Controllers/Api/TourneeController.php` — **nouveau** (`suggestion(Request $request, ItineraireService $itineraireService): JsonResponse`)
- `app/Policies/SignalementPolicy.php` — **ajout** méthode `viewZone(User $user, Zone $zone): bool` + import `Zone`
- `routes/api.php` — **ajout** route `GET /api/tournees/suggestion` (nom `api.tournees.suggestion`) + **fix** Sprint 2 : routes `/users` et `/dashboard/stats` remises dans le groupe `auth:sanctum`
- `tests/Feature/TourneeSuggestionTest.php` — **nouveau** (10 tests, 23 assertions)

#### Tests

- **10 tests, 23 assertions** — `php artisan test --filter=TourneeSuggestionTest`
- Couvre : collecteur affecté (200 + structure), collecteur non affecté (403), citoyen (403), gestionnaire (200), invité (401), zone inexistante (404), zone_id manquant (422), zone vide (200, ordre vide), signalements collectés exclus (RM-26), signalements sans coordonnées séparés (RM-26)

#### Fix Sprint 2 (commit `7fbece4`)

- **Problème** : les routes `/users` et `/dashboard/stats` étaient **hors du groupe `auth:sanctum`** → `$request->user()` = null dans `RoleMiddleware` → **401** sur `curl` avec `TOKEN_GESTIONNAIRE` (les tests PHPUnit passaient grâce à `Sanctum::actingAs`).
- **Fix** : les routes `/users` et `/dashboard/stats` sont **remises dans le groupe `auth:sanctum`**.
- **Impact** : le script `validate_api.sh` (16/21 avant) **devrait passer à 21/21** (à re-tester).

#### Documentation

- `docs/postman_collection.json` — dossier **Tournées (Sprint 3)** ajouté (3 requêtes : collecteur affecté, collecteur non affecté, gestionnaire). **24 endpoints** au total (Sprint 1 + 2 + 3), **7 dossiers**.
- `README.md` — section **Tournées (US-28)** ajoutée.

### Comment tester (M1)

```bash
cd backend

# Tests M1 (tous verts)
php artisan test --filter=TourneeSuggestionTest    # 10/10
php artisan test --filter=UserTest                 # 29/29
php artisan test --filter=DashboardStatsTest       # 6/6
php artisan test --filter=SignalementStatutTest    # 12/12

# Suite complète
php artisan test







## Journal de clôture M2 — Sprint 3 (US-28, itinéraire suggéré)

Branche : feat/samuel-sprint3-tournee
Commits :
- feat(mobile): ecran itineraire suggere et acces collecteur (US-28)
- test(mobile): tests widget de l'itineraire suggere (US-28)
(hashs à renseigner après vérification par git log --oneline)

### Ce qui est livré

**Modèles Dart, conformes au contrat de retour du service :**
- lib/models/itineraire.dart : Itineraire (zoneId, zoneNom, ordreVisite,
  distanceTotaleKm, tempsEstimeTotalMin, signalementsSansCoordonnees), fromJson
  et getter estVide.
- lib/models/etape_itineraire.dart : EtapeItineraire (position, signalementId,
  description, statut, latitude, longitude, distanceDepuisPrecedentKm,
  tempsEstimeMin), fromJson.
- lib/models/signalement_sans_coordonnees.dart : SignalementSansCoordonnees
  (signalementId, description, createdAt), fromJson.
- Les enums existants sont réutilisés : StatutSignalement.fromString, apiValue.
  Aucun enum nouveau, aucun doublon.

**Service API :**
- lib/services/tournee_service.dart : suggestion(int zoneId) appelle
  GET /api/tournees/suggestion?zone_id={id} et mappe response['data'].
- Singleton sur le patron exact de SignalementService (constructeur privé,
  instance statique, ApiClient.instance).
- Les exceptions de ApiClient sont propagées telles quelles : AuthException
  (401), ForbiddenException (403), NotFoundException (404),
  ValidationException (422).
- Couche pure : aucun import Material dans le service ni dans les modèles.

**Écran lib/screens/tournee_suggestion_screen.dart :**
- Titre « Itinéraire suggéré ».
- Sélecteur de zone chargé via ZoneService.list(), label « Zone » au-dessus
  du champ (P8).
- Bloc « Ordre de visite suggéré » : une carte par étape avec position
  (« Étape 1 »), description ou « Sans description », badge de statut,
  distance depuis l'étape précédente, temps estimé.
- Bloc « Totaux » : distance totale et temps estimé total, affiché seulement
  si ordreVisite n'est pas vide.
- Bloc « Signalements sans coordonnées », affiché seulement si la liste est
  non vide, avec le message « Ces signalements n'ont pas de coordonnées GPS
  et ne peuvent pas être optimisés. », la description et la date relative.
- États chargement / erreur / vide / contenu (P7). État vide : « Aucun
  signalement à optimiser dans cette zone. » État initial avant sélection :
  « Choisissez une zone pour voir son itinéraire suggéré. »
- Bouton « Ouvrir dans Maps » par étape (US-23 réutilisé, même URL HTTPS
  Google Maps que sur les cartes de signalement, LaunchMode
  externalApplication).
- Gestion explicite et sans crash du 403 (zone non affectée), du 404 (zone
  supprimée), du 422, du 500 et du réseau. Le sélecteur reste utilisable
  après une erreur, le résultat précédent est effacé pour ne pas afficher
  l'itinéraire d'une autre zone.
- 401 : redirection vers LoginScreen en pushAndRemoveUntil (D20), le jeton
  ayant déjà été effacé par ApiClient.
- Largeur plafonnée à AppTokens.formMaxWidth, ancrage en haut, aucun scroll
  horizontal.

**Accès depuis l'écran collecteur :**
- IconButton Icons.route avec tooltip « Itinéraire suggéré » dans l'AppBar de
  CollectorHomeScreen, placée avant Actualiser et Se déconnecter.
- Méthode _ouvrirItineraire() utilisant Navigator.push : navigation empilée,
  le bouton back de l'AppBar ramène sur la liste des signalements.
- Aucune autre modification de CollectorHomeScreen : le constructeur et ses
  injections, _loadSignalements, _statutCible, _actionLabel, _changerStatut,
  _ouvrirDansMaps, _logout, _redirectToLogin, _buildContenu et le body sont
  inchangés.

**Tests widget :**
- FakeTourneeService ajouté à test/fakes.dart, avec itineraire, error et
  suggestionCalls pour tracer les appels. Les trois fakes existants
  (FakeSignalementService, FakeAuthService, FakeZoneService) sont inchangés.
- test/tournee_suggestion_screen_test.dart, 9 tests :
  1. affiche les étapes dans l'ordre avec distances et temps, et vérifie
     l'absence de bouton primaire (P3)
  2. affiche le bloc signalements sans coordonnées si non vide
  3. masque le bloc sans coordonnées quand la liste est vide
  4. affiche les totaux quand il y a des étapes
  5. état vide : message et aucun bloc de totaux
  6. une erreur serveur affiche un message clair
  7. une zone non affectée (403) affiche un message clair sans crash
  8. le bouton Maps appelle le launcher avec les coordonnées de l'étape
  9. le sélecteur de zone déclenche l'appel du service avec le bon zone_id
- Total : 36 tests verts (27 des Sprints 1 et 2 + 9 nouveaux). Aucune
  régression sur US-04, US-05, US-06, US-10, US-23.

**Conformité Option A :**
- Aucun algorithme d'optimisation côté mobile. Ni Haversine, ni nearest
  neighbor, ni tri par distance ne sont écrits dans le mobile.
- ItineraireService.php non touché (owner M3).
- Le mobile affiche l'ordre reçu de l'API, qui appelle lui-même
  ItineraireService::suggerer($zone).
- Les tests widget consomment un ordre déjà calculé : ils vérifient le rendu,
  jamais le calcul.

**Réutilisation (P6) :**
- BadgeStatut et CarteSignalement.formatDateRelative sont importés de
  lib/widgets/carte_signalement.dart. Ni le badge de statut ni le format de
  date relative ne sont recodés.
- Aucun token nouveau, aucune modification de app_tokens.dart ni de
  app_theme.dart.

**Vérifications automatisées obtenues :**
- flutter analyze : No issues found!
- flutter test : 36 tests, All tests passed!
- grep -rn "flutter/material.dart" lib test : vide (D18)
- grep -rn "pushReplacement" lib : vide (D20)
- Aucun TODO ni FIXME dans lib/ ni test/.

**Intégration amont confirmée :**
- php artisan route:list --path=tournees renvoie
  GET|HEAD api/tournees/suggestion → Api\TourneeController@suggestion.
- Le seeder porte des coordonnées sur les 10 signalements de démonstration,
  ce qui rend l'ordre de visite non vide et le calcul de distance démontrable.
- Base rejouée par php artisan migrate:fresh --seed après merge de develop.

### Ce qui est abandonné ou reporté

- US-13 (photo), US-15 (export CSV), US-21 et US-22 (poubelles) : Could,
  abandonnés pour le Sprint 3 sur décision du chef de groupe.
- US-27 (vérification d'email) : abandonnée, Won't, D17.
- US-11 (filtrage par organisation) : Should conditionnel, non traité côté
  mobile. Le document Sprint 3 ne le demande pas au mobile.
- Aucune entité tournée créée côté mobile : US-20 reste Won't, l'itinéraire
  est une réponse API calculée à la volée.
- Validation réelle de l'itinéraire sur Chrome après merge : non rapportée.
- Validation de référence sur émulateur Android : non faite.
- Validation croisée Option A (dashboard M3 contre mobile M2) : non faite.
- PR vers develop : non créée.

### Écarts par rapport au plan

1. **Vocabulaire et stories non propagés aux documents de référence.** C'est
   l'écart le plus important du sprint. US-28, RM-26, « itinéraire » et
   « tournée » n'existent dans aucun document de conception :
   - 01_GLOSSAIRE.md ne contient ni « itinéraire », ni « tournée », ni
     « étape ». Sa règle d'usage impose d'ajouter un nom au glossaire dans la
     PR avant de l'utiliser dans le code.
   - 03_USER_STORIES.md ne contient pas US-28 et classe US-18 « Itinéraire
     optimisé algorithmiquement » en Won't.
   - 02_REGLES_METIER.md ne contient pas RM-26.
   - 06_CONTRAT_API.md dit explicitement « Aucun endpoint de tournée » et
     « Aucun endpoint d'optimisation d'itinéraire ».
   - 00_CADRAGE.md met « Optimisation d'itinéraire algorithmique » hors
     périmètre et impose que toute décision qui le contredit soit d'abord
     ajoutée à DECISIONS.md.
   - 05_MCD_MLD.md mentionne « Optimisation d'itinéraire (US-18, Won't) ».
   - 07_ARCHITECTURE.md et le diagramme 9 de 08_UML.md ne listent ni
     TourneeService, ni TourneeSuggestionScreen, ni les trois modèles.
   La décision existe bien par écrit dans le document Sprint 3, validé par
   M1 et M3, mais la propagation n'a pas été faite. Action corrective à
   porter dans la PR ou dans une PR de documentation dédiée : ajouter une
   décision dans DECISIONS.md (US-28 Must et Option A), puis mettre à jour
   01_GLOSSAIRE.md, 03_USER_STORIES.md, 02_REGLES_METIER.md,
   06_CONTRAT_API.md et 00_CADRAGE.md. Les diagrammes UML restent non mis à
   jour, D étant indisponible.

2. **Présélection automatique de zone limitée.** Le plan demandait une
   sélection automatique quand le collecteur n'a qu'une zone affectée. Or
   GET /api/zones renvoie toutes les zones actives (06_CONTRAT_API :
   « Authentifié, tous rôles »), et GET /api/me ne charge pas les zones
   affectées. Aucun endpoint n'expose le périmètre du collecteur. La
   présélection ne fonctionne donc que si le système n'a qu'une seule zone
   active. Sinon, sélection manuelle et 403 expliqué, comportement
   explicitement prévu par le plan. Correctif propre possible : exposer
   zones dans /api/me, périmètre M1, hors Sprint 3.

3. **Aucun bouton primaire sur l'écran.** Le plan Sprint 3 et le Design
   System §8.1 exigent une seule action primaire par écran, et il y a un
   bouton Maps par étape. Tous les boutons Maps sont donc OutlinedButton
   (secondaire, §4.5) et l'écran ne contient aucun FilledButton. Vérifié par
   le test 1. À noter : le Design System porte une tension interne entre
   §5.3 (« un seul bouton primaire par carte ») et §8.1 (« un seul bouton
   primaire par écran »). Le choix retenu satisfait les deux lectures.

4. **Accès par icône d'AppBar plutôt que bouton libellé.** Un bouton
   « Itinéraire suggéré » en Bleu Roi dans le corps aurait fait un second
   primaire à côté des boutons d'action des cartes. L'accès est une icône de
   navigation, de même statut que Actualiser et Se déconnecter. Le tooltip
   porte le libellé pour l'accessibilité. Cible 48 px par défaut, donc
   supérieure au minimum de 44 px (P8).

5. **Itineraire ne réutilise pas Zone.fromJson.** Le contrat ne renvoie que
   zone: {id, nom}, alors que Zone.fromJson exige actif comme booléen non
   nullable. Réutiliser ce parseur aurait levé une exception à l'exécution.
   Le modèle porte zoneId et zoneNom, fidèles à l'information reçue, sans
   champ inventé.

6. **Coordonnées non nullables dans EtapeItineraire.** RM-26 garantit qu'une
   étape de l'ordre de visite porte toujours latitude et longitude. Les
   champs sont donc non nullables, ce qui évite des vérifications inutiles
   dans l'interface. Les totaux utilisent un repli à 0, valeur documentée du
   cas vide, et non une donnée inventée.

7. **Format des nombres en français.** Virgule décimale, deux décimales pour
   les kilomètres et une pour les minutes, dérivés des exemples du plan
   (« 0,35 km », « 1,4 min »). Implémenté par toStringAsFixed puis
   remplacement du point par la virgule.

8. **« Sans description » affiché sur cet écran.** Le plan Sprint 3 l'exige
   explicitement, alors que CarteSignalement omet la description absente
   (Sprint 2, Design System §5.3 « description si présente »). La différence
   est voulue et propre à chaque écran.

9. **Espacement entre cartes à space.3.** Le Design System §3.1 pose
   « gap entre cartes = space.4 », mais §6 (layout mobile) impose
   « espacement vertical entre cartes 12 px (space.3) ». La règle
   mobile-spécifique est retenue, cohérente avec CarteSignalement.

### Bugs connus

- Aucun bug connu sur le périmètre M2 après 36 tests automatisés et le
  parcours d'accès sur Chrome.
- L'affichage réel de l'itinéraire n'est pas encore validé : le parcours
  Chrome complet après merge de develop n'a pas été rapporté, ni la
  comparaison avec le dashboard.
- Avant le merge de M1, sélectionner une zone produisait un 404 traduit en
  « Cette zone n'existe plus. Choisissez une autre zone. » Ce n'était pas un
  défaut mobile : la route était absente, vérifié par route:list. Le chemin
  d'erreur fonctionnait correctement.
- Le bloc « Signalements sans coordonnées » ne peut pas être observé avec les
  données de démonstration actuelles : le seeder porte des coordonnées sur
  les 10 signalements. Il faut créer un signalement sans GPS pour le voir.

### Comment tester

Prérequis : XAMPP démarré, backend sur develop à jour avec
ItineraireService (M3) et TourneeController (M1), base rejouée.

    cd backend
    composer install
    php artisan migrate:fresh --seed
    php artisan route:list --path=tournees
    php artisan serve

La route GET|HEAD api/tournees/suggestion doit apparaître.

Vérifications automatisées mobile :

    cd mobile
    dart format lib test
    flutter analyze
    flutter test
    grep -rn "flutter/material.dart" lib test
    grep -rn "pushReplacement" lib

Attendu : No issues found!, 36 tests verts, les deux grep vides.

Parcours Chrome (D19) :

    flutter run -d chrome --no-web-resources-cdn --dart-define=API_BASE_URL=http://localhost:8000/api

1. Connexion collecteur1@test.com / password.
2. Icône « Itinéraire suggéré » dans l'AppBar de l'espace collecteur.
3. Sélectionner Zone A (collecteur1 y est affecté par le seeder).
4. Attendu : 3 étapes. Zone A contient 2 en_attente, 1 en_cours et 1 collecte ;
   le collecte est exclu par RM-26.
5. La première étape affiche 0,00 km et 0,0 min : c'est le point de départ,
   le signalement non collecté le plus ancien.
6. Vérifier le bloc Totaux, puis cliquer « Ouvrir dans Maps » sur une étape.
7. Le back ramène sur la liste des signalements, pas sur le login.

Parcours émulateur Android, validation de référence D19 :

    flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api

Même parcours. Vérifier en plus le bouton retour matériel.

Validation croisée Option A, critère le plus important du sprint :
1. Ouvrir http://127.0.0.1:8000/login, connexion admin@test.com / password.
2. Ouvrir http://127.0.0.1:8000/dashboard/zones/1.
3. Comparer le bloc « Ordre de visite suggéré » du dashboard avec celui du
   mobile pour Zone A : positions, distances et temps doivent être
   identiques, puisque les deux canaux appellent le même
   ItineraireService::suggerer($zone).
4. Si les ordres diffèrent, c'est une violation d'Option A à remonter à M1 ou
   M3. Ne pas corriger côté mobile.

Observer le bloc « Signalements sans coordonnées » :
1. Connexion citoyen1@test.com, créer un signalement en Zone A sans utiliser
   « Utiliser ma position ».
2. Revenir sur l'itinéraire du collecteur, Zone A.
3. Le nouveau signalement doit apparaître dans « Signalements sans
   coordonnées » et être absent de l'ordre de visite (RM-26).

### Leçons pour le sprint suivant

1. **Propager une nouvelle décision aux documents de référence avant de
   coder.** US-28 et RM-26 ont été décidés dans le document de sprint mais
   ne figurent dans aucun document de conception. Le glossaire impose
   d'ajouter un nom avant de l'utiliser, et le cadrage impose de passer par
   DECISIONS.md avant de le contredire. La dette documentaire est réelle et
   se paie en revue.
2. **Vérifier l'existence des routes avant de tester une intégration.**
   php artisan route:list --path=... évite de chercher un bug mobile là où
   l'endpoint n'est simplement pas livré.
3. **Ne pas réutiliser un fromJson dont les champs requis ne figurent pas
   dans le contrat.** Zone.fromJson exige actif, le contrat de l'itinéraire
   ne renvoie que id et nom. Même classe d'erreur qu'au Sprint 1 sur les
   enveloppes de réponse.
4. **Option A tient en une phrase : un seul algorithme, côté serveur.** Les
   tests mobile vérifient l'affichage d'un ordre reçu, jamais le calcul.
   Écrire Haversine dans le mobile aurait été plus rapide en apparence et
   aurait créé une divergence silencieuse avec le dashboard.
5. **Quand une consigne de plan se heurte à une limite du contrat API, tracer
   l'écart plutôt que contourner par une inférence côté client.** Déduire les
   zones du collecteur depuis ses signalements aurait été possible mais
   incomplet, et aurait masqué le besoin d'un endpoint.
6. **L'investissement d'architecture s'amorti.** L'injection optionnelle de
   services posée au Sprint 2 a rendu les 9 nouveaux tests immédiats à
   écrire, sans réseau ni plugin.
7. **Réutiliser les widgets partagés plutôt que dupliquer.** BadgeStatut et
   le format de date ont servi tels quels, sans PR design system.

### Références

- User story : US-28 (ajoutée en Must au Sprint 3). US-23 réutilisé.
- Règles métier : RM-26 (exclusion des collectés et des non localisables),
  RM-05 et RM-06 (périmètre du collecteur), RM-17 (les deux coordonnées ou
  aucune).
- Décisions : D11, D18, D19, D20, Option A (ItineraireService partagé).
- Documents : 06_CONTRAT_API.md, 12_DESIGN_SYSTEM.md (§2.2, §2.4, §3.1, §4.5,
  §5.3, §6, §8.1, P1 à P10), 03_USER_STORIES.md, 07_ARCHITECTURE.md,
  08_UML.md (diagrammes 6 et 9), 01_GLOSSAIRE.md, 00_CADRAGE.md,
  DECISIONS.md, CONTRIBUTING.md.
- Réserve : CONTRIBUTING.md n'a pas pu être consulté pendant le sprint. La
  checklist de PR ci-dessous est reconstituée depuis 00_CADRAGE.md et
  07_ARCHITECTURE.md. Elle doit être confrontée à CONTRIBUTING.md avant merge.

### Revue attendue

- Revue M1 ou M3 avant merge sur develop (règle du Sprint 3).
- Relecture M3 obligatoire si les tokens ou le thème sont touchés : aucun
  fichier de tokens ni de thème n'a été modifié dans ce Sprint 3.
- Point de vigilance à faire vérifier en revue : la terminologie
  « itinéraire » / « tournée » / « étape » doit être ajoutée au glossaire,
  qui interdit les synonymes et impose l'ajout préalable.
- Point de vigilance accessibilité : le tooltip de l'IconButton porteur du
  libellé doit être confirmé comme équivalent à semanticsLabel au sens du
  Design System §2.4.

### Checklist

- [x] Modèles Dart Itineraire, EtapeItineraire, SignalementSansCoordonnees.
- [x] TourneeService.suggestion appelle le contrat exact.
- [x] Écran TourneeSuggestionScreen créé dans lib/screens/.
- [x] Sélecteur de zone chargé via ZoneService.list().
- [x] Ordre de visite affiché avec positions, distances, temps.
- [x] Badge de statut réutilisé (P4, P6).
- [x] Bloc Totaux conditionnel.
- [x] Bloc Signalements sans coordonnées conditionnel.
- [x] États chargement / erreur / vide / contenu (P7).
- [x] Bouton Ouvrir dans Maps par étape (US-23 réutilisé).
- [x] 403 zone non affectée géré sans crash.
- [x] 404, 422, 500 et réseau gérés avec message clair.
- [x] Accès depuis CollectorHomeScreen sans régression.
- [x] Aucun algorithme d'optimisation côté mobile (Option A).
- [x] ItineraireService.php non touché.
- [x] Aucun token ni thème modifié.
- [x] Aucun Colors.* ni Color(0xFF...) dans les écrans.
- [x] flutter analyze sans erreur ni info.
- [x] 36 tests widget verts.
- [x] grep flutter/material.dart vide (D18).
- [x] grep pushReplacement vide (D20).
- [x] Route api/tournees/suggestion confirmée présente après merge.
- [ ] Parcours réel sur Chrome après merge, avec ordre de visite affiché.
- [ ] Validation de référence sur émulateur Android (D19).
- [ ] Validation croisée Option A : même ordre sur dashboard et mobile.
- [ ] Vocabulaire itinéraire / tournée / étape ajouté à 01_GLOSSAIRE.md.
- [ ] US-28, RM-26 et Option A tracés dans DECISIONS.md et les documents de
      référence concernés.
- [ ] CONTRIBUTING.md consulté et checklist de PR confrontée.
- [ ] PR relue par M1 ou M3 puis mergée sur develop.