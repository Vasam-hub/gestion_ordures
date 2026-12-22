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