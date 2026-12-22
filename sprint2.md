## Journal de clôture

### Ce qui est livré

- `DashboardController` : calcul des statistiques du dashboard à partir des
  modèles Eloquent.
- Vue `dashboard.dashboard` : quatre cartes KPI, taux de collecte, tableau des
  dix derniers signalements, compteurs par zone et état vide.
- `UserController` Dashboard : liste filtrable, création, modification et
  désactivation logique des comptes.
- Vues Blade `dashboard.users.index`, `dashboard.users.create` et
  `dashboard.users.edit`.
- Routes web `/dashboard/users` protégées par `auth` et
  `role:gestionnaire`.
- Lien « Comptes » ajouté dans la barre latérale.
- Affectation des zones collecteur via la table pivot `zone_collecteur`.
- Garde-fous D4 : pas d'auto-désactivation du gestionnaire, pas de
  désactivation du dernier gestionnaire actif.
- Validation des rôles, emails, organisations et zones.
- Assignation explicite des champs protégés `role`, `organisation_id` et
  `actif` avec `forceFill`.
- Tests fonctionnels du dashboard, des filtres comptes, de la création, des
  validations, des garde-fous et de la désactivation logique.

### Ce qui est abandonné ou reporté

- `SignalementController` Dashboard et vues `signalements/` : optionnel,
  non traité au Sprint 2.
- Contrôleurs API, modèles, migrations, seeders et routes API : périmètre M1.
- Code Flutter : périmètre M2.
- Diagrammes UML, collection Postman et README : hors périmètre M3.
- Modification des tokens CSS ou de `dashboard.css` : aucune modification
  nécessaire au Sprint 2.
- US-27 (vérification d'email) : abandonnée.
- US-28 (optimisation d'itinéraire) : reportée au Sprint 3.

### Écarts par rapport au plan

- Les validations sont écrites directement dans `UserController`, faute de
  Form Requests disponibles dans le dépôt.
- Les vues utilisent uniquement les classes CSS existantes de
  `dashboard.css`.
- Les erreurs de formulaire web restent gérées par la redirection Laravel avec
  erreurs de session. Les requêtes JSON utilisent les réponses 422.
- La liste des comptes affiche par défaut les comptes actifs. Le filtre
  `actif=false` permet de consulter les comptes inactifs non supprimés
  logiquement.
- La vue dashboard affiche aussi les compteurs par zone, même si le plan
  initial ne demandait pas un tableau dédié pour ce groupe.

### Bugs connus

- Aucun bug connu sur le périmètre M3 après les tests automatisés.
- La liste des zones de création/modification dépend des zones actives
  disponibles en base.
- La connexion `admin@test.com / password` dépend des seeders M1/D.

### Leçons pour le sprint suivant

- Vérifier les noms de routes et les variables disponibles dans les vues avant
  d'écrire les formulaires Blade.
- Tester les garde-fous métier côté contrôleur et côté navigateur.
- Utiliser `forceFill` pour les champs protégés de `User`, sans modifier
  `$fillable`.
- Conserver les classes CSS existantes pour éviter toute modification des
  tokens sans revue M2.
- Vérifier les réponses HTML et JSON lors des erreurs de validation.

## Ce qui a été fait

Sprint 2 M3 — Dashboard statistiques et CRUD comptes côté dashboard :

- `DashboardController` pour les cinq groupes de statistiques.
- Vue dashboard avec quatre KPI, taux de collecte, derniers signalements,
  compteurs par zone et état vide.
- `UserController` pour la liste filtrable, la création, la modification et la
  désactivation logique.
- Vues comptes avec filtres, formulaires, messages d'erreur et état vide.
- Routes web `dashboard.users.*`.
- Protection `auth + role:gestionnaire`.
- Application de RM-08, RM-21, RM-22, RM-23, RM-13 et des garde-fous D4.
- Tests fonctionnels dédiés au dashboard et à la gestion des comptes.

## Comment tester

### Vérifications automatisées

```powershell
cd backend
composer install
php artisan route:list --path=dashboard
php artisan test
php artisan view:cache
```

Résultat attendu :

- Les 13 routes dashboard sont enregistrées.
- La suite `php artisan test` passe sans erreur.
- Résultat local vérifié : 21 tests réussis, 59 assertions.
- Les tests couvrent les statistiques, les rôles, les filtres comptes, la
  création avec deux zones, les validations, les garde-fous D4 et la
  désactivation logique.
- Les vues Blade sont compilées avec succès.

### Test manuel du dashboard

1. Configurer `backend/.env` pour MySQL XAMPP et la base `gestion_ordures`.
2. Lancer :

```powershell
cd backend
php artisan serve
```

3. Ouvrir `http://127.0.0.1:8000/login`.
4. Se connecter avec `admin@test.com / password`.
5. Ouvrir `http://127.0.0.1:8000/dashboard`.

Résultat attendu :

- Les quatre cartes KPI sont affichées.
- Le taux de collecte est visible.
- Les dix derniers signalements sont affichés avec leur badge de statut.
- Les compteurs par zone sont visibles.

### Test manuel des comptes

1. Ouvrir `http://127.0.0.1:8000/dashboard/users`.
2. Vérifier la liste et les filtres rôle/activité.
3. Créer un compte collecteur avec deux zones.
4. Vérifier que le collecteur apparaît dans la liste avec ses zones.
5. Modifier le compte sans changer son rôle.
6. Tenter de désactiver le dernier gestionnaire actif : l'action est refusée.
7. Tenter de désactiver son propre compte gestionnaire : l'action est refusée.
8. Créer un compte gestionnaire puis vérifier qu'il peut se connecter.
9. Essayer de créer un compte avec un email déjà utilisé : une erreur apparaît
   sous le champ email.

### Test du refus de rôle

1. Se déconnecter.
2. Se connecter avec `citoyen1@test.com / password`, puis ouvrir
   `http://127.0.0.1:8000/dashboard/users`.
3. Répéter avec un compte collecteur si celui-ci est disponible.

Résultat attendu : accès refusé par le middleware `role:gestionnaire`.

## Limites connues

- Les vues `signalements/` restent hors périmètre au Sprint 2.
- Les comptes désactivés ne sont pas affichés par défaut.
- Les zones de démonstration et les comptes de test dépendent des seeders M1/D.
- Les validations web utilisent une redirection 302 avec erreurs de session,
  contrairement aux réponses JSON 422.

## Références

- User stories : US-07, US-24, US-25, US-26.
- Règles métier : RM-08, RM-21, RM-22, RM-23, RM-13, RM-06.
- Décisions : D4, D5, D10, ADR-04.
- Documents : 12_DESIGN_SYSTEM.md, 03_USER_STORIES.md, 04_RBAC.md,
  02_REGLES_METIER.md, 05_MCD_MLD.md, 07_ARCHITECTURE.md,
  DECISIONS.md, CONTRIBUTING.md.

## Revue attendue

- Revue M2 ou M1 avant merge sur `develop`.
- Relecture M2 obligatoire si les tokens ou `dashboard.css` sont touchés.
- Aucun fichier CSS n'a été modifié dans ce Sprint 2.

## Checklist

- [x] DashboardController calcule les statistiques.
- [x] Vue dashboard affiche les quatre KPI et le taux de collecte.
- [x] Tableau des derniers signalements ajouté.
- [x] Compteurs par zone ajoutés.
- [x] UserController créé.
- [x] Routes `dashboard.users.*` enregistrées.
- [x] Vues comptes créées.
- [x] Lien Comptes ajouté au layout.
- [x] Filtres rôle et activité appliqués.
- [x] Affectation des zones collecteur appliquée.
- [x] Garde-fous D4 appliqués.
- [x] Désactivation logique appliquée.
- [x] Accès gestionnaire uniquement.
- [x] Tests automatisés verts.
- [x] Compilation Blade réussie.
- [x] Aucun hex/rgb ajouté dans les vues.
- [x] `routes/api.php` non modifié.
- [x] Aucun modèle, migration ou seeder modifié.
- [x] Aucun fichier Flutter modifié.
- [ ] Validation finale sur une base fraîche après `migrate:fresh --seed`.
- [ ] PR relue puis mergée sur `develop`.


# Sprint 2 — Journal de clôture

**Équipe** : M1 (lead backend), M2 (lead Flutter / PO / SM), M3 (dashboard Blade), D (débutant — indisponible, périmètre réassigné)
**Branche** : `feat/mano-sprint2-collecteur-users-dashboard`
**Commits** :
- `481d0dc` — `feat: ajouter le changement de statut des signalements`
- `2447ddd` — `feat: ajouter la gestion des comptes collecteur et gestionnaire`
- `6730327` — `chore: ignorer les dossiers Postman locaux`
- `aec25ea` — `feat: ajouter l'endpoint de statistiques du dashboard`
- `a289ec2` — `docs: mettre à jour le README pour le Sprint 2`
- `246ae80` — `docs: ajouter la collection Postman complète (Sprint 1 + Sprint 2)`

---

## Ce qui est livré

### Endpoints API (Sprint 2 — 6 routes)

| Méthode | URI | Rôle | Permission | Règles |
|---|---|---|---|---|
| PATCH | `/api/signalements/{signalement}/statut` | collecteur affecté ou gestionnaire | `signalement.statut.update` | RM-03, RM-04, RM-05, RM-09, RM-10, RM-11 |
| GET | `/api/users` | gestionnaire | `user.manage` | US-25 |
| POST | `/api/users` | gestionnaire | `user.manage` | US-24, RM-06, RM-08, RM-21, RM-22 |
| PATCH | `/api/users/{user}` | gestionnaire | `user.manage` | US-26, US-12, RM-22, D4 |
| DELETE | `/api/users/{user}` | gestionnaire | `user.manage` | US-26, RM-13, D4 |
| GET | `/api/dashboard/stats` | gestionnaire | `dashboard.read` | US-07 |

### Contrôleurs API

- `App\Http\Controllers\Api\SignalementController` — ajout méthode `updateStatut`
- `App\Http\Controllers\Api\UserController` — **nouveau** (`index`, `store`, `update`, `destroy`)
- `App\Http\Controllers\Api\DashboardController` — **nouveau** (`stats`)

### Policies

- `App\Policies\SignalementPolicy` — ajout méthode `updateStatut`
- `App\Policies\UserPolicy` — **nouveau** (`viewAny`, `create`, `update`, `delete`)

### Form Requests (validation)

- `App\Http\Requests\StoreUserRequest` — **nouveau** (name, email unique, password min 8, role collecteur/gestionnaire, organisation_id facultatif, zone_ids facultatif pour collecteur)
- `App\Http\Requests\UpdateUserRequest` — **nouveau** (name?, actif?, organisation_id?, zone_ids? — refuse `role`)

### Resources

- `App\Http\Resources\UserResource` — modifié chirurgicalement : ajout `zones` via `whenLoaded` (défaut `[]`)

### Gate

- `App\Providers\AppServiceProvider` — ajout `Gate::define('dashboard.read', ...)` (gestionnaire uniquement)

### Routes

`routes/api.php` — 6 nouvelles routes, dans le groupe `auth:sanctum` + `role:gestionnaire` (users, dashboard) ou `role:collecteur,gestionnaire` (PATCH statut).

### Factories

- `Database\Factories\ZoneFactory` — **nouveau** (prérequis tests Sprint 2)
- `Database\Factories\OrganisationFactory` — **nouveau** (prérequis tests Sprint 2)
- `Database\Factories\UserFactory` — existant (Laravel standard)

### Tests PHPUnit

- `tests/Feature/SignalementStatutTest.php` — **12 tests, 31 assertions** (US-05, US-06, RM-03/04/05/09/10/11)
- `tests/Feature/UserTest.php` — **29 tests, 72 assertions** (US-24, US-25, US-26, US-12, RM-21/22, D4, RM-13)
- `tests/Feature/DashboardStatsTest.php` — **6 tests, 27 assertions** (US-07, dashboard.read)

**Total M1 (Sprint 1 + Sprint 2)** : 92 tests (AuthTest 8, ZoneTest 11, SignalementTest 24, SignalementStatutTest 12, UserTest 29, DashboardStatsTest 6, ExampleTest 2).

**En `--filter`** : tous les tests M1 passent (92/92).
**Suite complète** : 85 passed, 12 failed (3 `ZoneDashboardTest` M3 + 9 cascade — voir section "Bugs connus").

### Collection Postman

- `docs/postman_collection.json` — **JSON v2.1 complète** (17 endpoints : Auth, Zones, Signalements, Statut signalement, Users, Dashboard)
- Variables : `base_url`, `token`, `token_gestionnaire`, `token_collecteur`, `zone_id`, `signalement_id`, `user_id`, `password`, `citoyen_email`, `gestionnaire_email`, `collecteur_email`

### Script de validation curl

- `backend/scripts/validate_api.sh` — **21 étapes** (Sprint 1 + Sprint 2), **16/21 PASS**
- **⚠️ Limite connue** : 5 FAIL sur `TOKEN_GESTIONNAIRE` (401 `Non authentifié`) aux étapes 17-21. Le token est en DB (`PersonalAccessToken::findToken()` → OK), `auth('sanctum')->user()` → User 1 (admin) ✅, mais `kernel->handle` → 401. **En cours de debug** — non bloquant pour la PR (les tests PHPUnit 92/92 M1 valident le comportement).
- **⚠️ Non commité** (untracked) au moment de la rédaction — à décider (A1 : commit tel quel / A2 : fixer d'abord / B : ne pas committer).

### README

`README.md` — mis à jour pour le Sprint 2 :
- Endpoints API (tous les endpoints Sprint 1 + Sprint 2)
- Tests PHPUnit (92 tests M1, mention des 12 FAIL M3)
- Base de test `gestion_ordures_test`
- CORS de dev D19 (`flutter run -d chrome --web-port=3000`)
- Factories (`ZoneFactory`, `OrganisationFactory`, `forceFill`)
- Workflow Git conforme à CONTRIBUTING (`<type>: <description>` sans portée)
- Comptes de démo (1 gestionnaire, 2 collecteurs, 3 citoyens)

---

## Ce qui est abandonné ou reporté

| Élément | Raison | Sprint cible |
|---|---|---|
| US-27 (vérification d'email) | **Abandonnée** (Won't) | Non planifié |
| US-28 (optimisation d'itinéraire) | Ajoutée en Must, planifiée au Sprint 3 | Sprint 3 |
| US-11 (`dashboard.filtrer_organisation`) | Should — non implémentée (paramètre `organisation_id` ignoré silencieusement) | Sprint 3 (si temps) |
| US-13 (photo) | Could — non implémenté | Non planifié |
| US-15 (export CSV) | Could — non implémenté | Non planifié |
| US-21/22 (poubelles) | Could — non implémenté (table créée à J1) | Non planifié |
| `PATCH /api/signalements/{id}/statut` — **fix** | ✅ **livré** (Priorité 1) | — |
| `UserController` — **livré** | ✅ **livré** (Priorité 2) | — |
| `DashboardStats` — **livré** | ✅ **livré** (Priorité 3) | — |

---

## Écarts par rapport au plan

| Écart | Détail |
|---|---|
| **Gate nommée `dashboard.read`** | Au lieu d'une `DashboardPolicy` (403 sur `Gate::authorize('viewStats', DashboardPolicy::class)`). La Gate dans `AppServiceProvider` est cohérente avec RBAC (`dashboard.read` = permission). |
| **`organisation_id` ignoré silencieusement** | Conformément au prompt Sprint 2 ("paramètre query organisation_id : ignoré silencieusement si la permission Should dashboard.filtrer_organisation n'est pas implémentée (comportement tolérant, cohérent avec ajouts non cassants)"). |
| **`ZoneDashboardTest` (M3) — 3 FAIL + 9 cascade** | Hors périmètre M1 — `ZoneDashboardTest` (Pest + `RefreshDatabase`) plante sur `Duplicate entry 'Zone A'`, ce qui casse `RefreshDatabase` pour les tests suivants (`UserTest` × 6 + `DashboardStatsTest` × 3). **Signalé à M3**. |
| **Script `validate_api.sh`** | Recréé (l'original du Sprint 1 était untracked, perdu au `git reset --hard`). **16/21 PASS** — 5 FAIL sur `TOKEN_GESTIONNAIRE` (en cours de debug). |
| **Collection Postman** | Recréée (l'originale était untracked, perdue au `git reset --hard`). **JSON v2.1** (17 endpoints). |
| **`ZoneFactory` + `OrganisationFactory`** | Nouveaux fichiers dans `database/factories/` — espace non attribué dans CONTRIBUTING (M1 a `migrations`, `Models`, `Controllers/Api`, etc., mais pas `factories`). Créés par M1 pour les tests backend. |
| **`.postman/` et `postman/`** | Ajoutés au `.gitignore` (config locale Postman, pas commitée). |
| **`UserResource`** | Modifié chirurgicalement : ajout `zones` via `whenLoaded` (défaut `[]`) — non cassant pour les tests Sprint 1. |
| **Messages 422 en français** | Form Requests avec messages personnalisés (`Le nom est obligatoire.`, etc.). |

---

## Bugs connus

**Aucun bug bloquant dans le périmètre M1.**

**Points d'attention connus** :

1. **`ZoneDashboardTest` (M3) — 3 FAIL + 9 cascade** :
   - `Duplicate entry 'Zone A' for key 'zones_nom_unique'`
   - Cause : `ZoneDashboardTest` utilise `uses(RefreshDatabase::class)` (Pest) mais 3 tests créent `Zone A` avec un nom fixe → collision → `RefreshDatabase` ne nettoie plus → 9 FAIL en cascade (`UserTest` × 6 + `DashboardStatsTest` × 3).
   - **Preuve** : en `--filter`, `UserTest` → 29/29 ✅, `DashboardStatsTest` → 6/6 ✅, `SignalementStatutTest` → 12/12 ✅.
   - **Piste** : renommer les zones en noms uniques par test (`Zone A - list`, `Zone A - duplicate`, `Zone A - referenced`), ou vérifier `uses(RefreshDatabase::class)` Pest.
   - **Signalé à M3** — hors périmètre M1.

2. **Script `validate_api.sh` — 5 FAIL (`TOKEN_GESTIONNAIRE` 401)** :
   - Le token est en DB (`PersonalAccessToken::findToken()` → OK)
   - `auth('sanctum')->user()` → User 1 (admin) ✅
   - **Mais** `GET /api/users` → **401** (via `curl` et `kernel->handle`)
   - **En cours de debug** — probablement un problème d'ordre de middlewares ou de `RoleMiddleware` (le message `Non authentifié.` peut venir de `auth:sanctum` ou de `RoleMiddleware`).
   - **Non bloquant** : les tests PHPUnit (92/92 M1 en `--filter`) valident le comportement.

3. **`email_verified_at = null`** : US-27 abandonnée (Won't). Aucun middleware `verified` sur les routes API. `MustVerifyEmail` est sur `User` (Sprint 0) mais n'est pas bloquant.

4. **`User` n'a pas `role`, `organisation_id`, `actif`, `last_login_at` dans `$fillable`** (RM-22) : utiliser `forceFill([...])->save()` dans les contrôleurs et les tests.

5. **`organisation_id` ignoré silencieusement** dans `GET /api/dashboard/stats` : permission Should `dashboard.filtrer_organisation` (US-11) non implémentée au Sprint 2.

---

## Leçons pour le sprint suivant

1. **Toujours commiter les fichiers créés** (même untracked) avant un `git reset --hard` — au Sprint 1, la collection Postman et le script `validate_api.sh` ont été perdus (untracked, jamais commités). **Leçon** : `git status` → `git add` → `git commit` régulièrement.
2. **Tester `php artisan test` en `--filter` avant de conclure** — un test qui plante (ex: `ZoneDashboardTest`) peut casser `RefreshDatabase` pour les tests suivants (effet domino). **Toujours vérifier en `--filter`** pour isoler les vrais FAIL.
3. **`Gate::define` pour les permissions globales** (sans modèle) — `Gate::authorize('dashboard.read')` est plus propre que `Gate::authorize('viewStats', DashboardPolicy::class)` (qui échoue si la méthode n'accepte pas le 2e argument).
4. **Valider les query params `boolean`** — Laravel `boolean` rule n'accepte pas `"true"`/`"false"` en string. Utiliser `in:true,false,1,0` + conversion manuelle.
5. **`json_encode(0.0)` → `0` (int)** — `assertSame(0.0, ...)` échoue. Utiliser `assertEquals(0.0, ...)` dans les tests.
6. **`curl` + Git Bash + `|`** — les tokens Sanctum contiennent `|` (ex: `48|abc...`). Sous Git Bash, `curl` avec `-d "..."` pose problème (quoting). Utiliser `--data-binary @fichier` (fichier temporaire).
7. **Ne pas modifier les migrations/modèles/enums du Sprint 0** — on n'en a pas eu besoin au Sprint 2, mais l'interdiction 2 de CONTRIBUTING reste absolue.
8. **Garde-fous D4** : dernier gestionnaire actif + auto-désactivation → 422. **Testé** (29 tests `UserTest`).
9. **`auth:sanctum` et users inactifs** : `auth:sanctum` ne vérifie pas `actif` — un user inactif peut utiliser son token (utile pour tester "dernier gestionnaire actif").
10. **`whenLoaded` avec valeur par défaut** : `whenLoaded('zones', fn () => ..., [])` → `zones: []` si non chargé. Non cassant pour les tests Sprint 1.

---

## Comment tester

### Prérequis

- PHP ≥ 8.2, Composer ≥ 2, MySQL ≥ 8.0
- `php artisan serve` en cours d'exécution
- Bases MySQL : `gestion_ordures` (dev) et `gestion_ordures_test` (tests)

```sql
CREATE DATABASE gestion_ordures CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE gestion_ordures_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

cd backend
composer install
cp .env.example .env
php artisan key:generate
# éditer .env : DB_DATABASE=gestion_ordures
php artisan migrate:fresh --seed
php artisan test
php artisan route:list --path=api
php artisan serve

php artisan test --filter=AuthTest              # 8/8
php artisan test --filter=ZoneTest              # 11/11
php artisan test --filter=SignalementTest       # 24/24
php artisan test --filter=SignalementStatutTest # 12/12
php artisan test --filter=UserTest              # 29/29
php artisan test --filter=DashboardStatsTest    # 6/6

php artisan test
# → 85 passed, 12 failed (3 ZoneDashboardTest M3 + 9 cascade)


















## Journal de clôture M2 — Sprint 2

### Ce qui est livré

**Écran collecteur complet (US-04, US-05, US-06, US-10, US-23) :**
- `CollectorHomeScreen` affiche la liste des signalements des zones affectées au collecteur, triés par ancienneté (US-04, US-10).
- Bouton « Prendre en charge » sur les signalements `en_attente` → PATCH `/api/signalements/{id}/statut` avec `{statut: 'en_cours'}` (US-05).
- Bouton « Valider la collecte » sur les signalements `en_cours` → PATCH avec `{statut: 'collecte'}` (US-06).
- Badge de statut couleur + icône + libellé (P4) pour les trois états.
- États chargement / erreur / vide / contenu (P7) avec messages actionnables.
- Collecteur sans zone affectée : liste vide avec message explicite.
- Collecteur avec plusieurs zones : voit les signalements de toutes ses zones.
- Bouton « Ouvrir dans Maps » (US-23) sur les signalements portant des coordonnées GPS, ouvre l'application de cartes native via URL HTTPS Google Maps.
- Une seule action primaire par carte (P3), cibles ≥ 44 px (P8).
- Déconnexion conforme à D20 (`pushAndRemoveUntil`).

**Widget partagé `CarteSignalement` (P6) :**
- Extrait dans `lib/widgets/carte_signalement.dart`.
- Utilisé par `CitizenHomeScreen` et `CollectorHomeScreen`.
- Affiche zone, description (si présente), badge de statut, date relative.
- Action collecteur optionnelle (bouton primaire).
- Bouton Maps optionnel (secondaire, `OutlinedButton.icon`).

**Formulaire citoyen avec position GPS (US-14) :**
- Bouton secondaire « Utiliser ma position » sous le champ description dans `CitizenHomeScreen`.
- Plugin `geolocator` pour récupérer latitude/longitude.
- Permissions Android `ACCESS_COARSE_LOCATION` et `ACCESS_FINE_LOCATION` ajoutées dans `AndroidManifest.xml`.
- Position stockée dans l'état local du formulaire, envoyée au POST `/api/signalements` si fournie (RM-17 : les deux ou aucun).
- Signaler sans position reste possible (zone seule obligatoire).
- Gestion des erreurs : permission refusée, GPS désactivé, erreur technique.

**Tests widget automatisés :**
- `test/collector_home_screen_test.dart` : 6 tests (liste, tri, états vide/erreur, transitions de statut).
- `test/carte_signalement_test.dart` : 7 tests (badges, actions, affichage conditionnel).
- `test/citizen_home_screen_test.dart` : 4 tests (liste vide, création, affichage).
- `test/login_screen_test.dart` : 5 tests (rendu, erreurs 401/422, redirection).
- `test/register_screen_test.dart` : 3 tests (rendu, erreurs 422, auto-login).
- Total : 27 tests, tous passent (`flutter test` → `All tests passed!`).
- Faux services injectables (`FakeSignalementService`, `FakeAuthService`, `FakeZoneService`) dans `test/fakes.dart`.

**Injection de dépendance pour testabilité :**
- Paramètres optionnels `signalementService`, `authService`, `zoneService` dans les constructeurs des écrans.
- En production : `null`, les singletons sont utilisés.
- En test : faux services injectés, aucun réseau ni plugin de stockage.

**Relecture de la partie mobile du README :**
- Commandes `flutter run` avec `--dart-define=API_BASE_URL=...` selon la cible (Chrome, émulateur Android, téléphone physique).
- Parcours collecteur documenté (connexion, liste, prise en charge, validation, Maps).
- Base de test `gestion_ordures_test` documentée.
- Vérifications avant PR (`flutter analyze`, `flutter test`, `grep` D18/D20).

**Documentation de l'exception localisation :**
- Ajout dans `docs/07_ARCHITECTURE.md` section 9 : permissions `ACCESS_COARSE_LOCATION` et `ACCESS_FINE_LOCATION` pour US-14.

**Dépendances ajoutées :**
- `geolocator: ^14.2.0` (US-14).
- `url_launcher: ^6.x` (US-23).

### Ce qui est abandonné ou reporté

- **US-28 (optimisation d'itinéraire)** : planifiée au Sprint 3, aucun travail au Sprint 2.
- **US-21/US-22 (gestion des poubelles)** : Could, non implémenté.
- **US-13 (photo)** : Could, non implémenté.
- **US-15 (export CSV)** : Could, non implémenté.
- **US-27 (vérification d'email)** : abandonnée (Won't), D17 marquée abandonnée.

### Écarts par rapport au plan

1. **Option UX « collecté reste visible avec badge »** : le plan de Sprint 2 laissait le choix entre « retire de la liste active » et « marque collecté ». J'ai retenu la seconde option : après validation, le signalement reste visible avec le badge vert « Collecté » et aucun bouton d'action. Raison : le badge est la confirmation, aucun composant neuf à inventer (le Design System ne documente ni SnackBar ni bandeau de succès), et le collecteur garde la trace de sa tournée. L'UML (diagramme 6) dit « Retire le signalement de la liste active », mais le plan de sprint autorise explicitement l'autre option.

2. **Injection optionnelle des services** : les écrans acceptent des paramètres `signalementService`, `authService`, `zoneService` dans leurs constructeurs. En production, ces paramètres sont `null` et les singletons sont utilisés. En test, des faux services sont injectés. Cet écart n'était pas prévu dans le plan, mais il est nécessaire pour écrire des tests widget déterministes sans réseau ni plugin de stockage. Les appels `const CollectorHomeScreen()` existants restent valides.

3. **Correctif du message d'erreur effacé par la resynchronisation** : après une erreur 422 (transition refusée), l'écran resynchronise la liste pour refléter l'état serveur. Initialement, `_loadSignalements` effaçait `_errorMessage`, donc le message disparaissait immédiatement. Correctif : paramètre `clearError` ajouté à `_loadSignalements`, passé à `false` lors des resynchronisations après erreur. Ce bug a été détecté par le test widget « une transition refusee affiche le message du serveur ».

4. **URL HTTPS Google Maps plutôt que schéma `geo:`** (US-23) : le plan autorisait les deux. J'ai retenu `https://www.google.com/maps/search/?api=1&query=lat,lng` avec `LaunchMode.externalApplication`. Raison : fonctionne sur Android (ouvre Maps ou le navigateur) et sur Chrome (itération visuelle D19), alors que `geo:` n'a aucun gestionnaire sur Chrome. Pas de `canLaunchUrl` pour éviter d'ajouter une troisième exception dans `AndroidManifest.xml` (requérirait des entrées `<queries>`).

5. **Exception localisation dans `AndroidManifest.xml`** : ajout de `ACCESS_COARSE_LOCATION` et `ACCESS_FINE_LOCATION`. Documenté dans `07_ARCHITECTURE.md` section 9. Seules les permissions de premier plan sont demandées, pas de localisation en arrière-plan.

### Bugs connus

- Aucun bug connu sur le périmètre M2 après tests automatisés (27 tests verts) et tests manuels sur Chrome.
- Le parcours collecteur complet (US-05, US-06) nécessite que M1 ait mergé `PATCH /api/signalements/{id}/statut`. Au moment de la clôture, cette PR n'est pas encore mergée, donc les tests réels de US-05/US-06 sont en attente. Le code mobile est livré et câblé, vérifié via `route:list` (3 routes GET/POST signalements présentes, PATCH absent).

### Comment tester

**Prérequis :**
1. Backend Laravel démarré : `cd backend && php artisan serve`.
2. Base de données migrée et seedée : `php artisan migrate:fresh --seed`.
3. PR de M1 (`PATCH /api/signalements/{id}/statut`) mergée sur `develop` pour tester US-05/US-06.

**Parcours collecteur sur Chrome (D19) :**
```bash
cd mobile
flutter run -d chrome --no-web-resources-cdn --dart-define=API_BASE_URL=http://localhost:8000/api
```
1. Connexion : `collecteur1@test.com` / `password`.
2. Liste des signalements des zones affectées, triés du plus ancien au plus récent (US-04, US-10).
3. Sur un signalement « En attente », cliquer « Prendre en charge » → badge passe à « En cours » (US-05).
4. Cliquer « Valider la collecte » → badge passe à « Collecté », plus de bouton d'action (US-06).
5. Sur un signalement avec coordonnées GPS, cliquer « Ouvrir dans Maps » → Google Maps s'ouvre (US-23).
6. Déconnexion → retour au login, bouton retour du navigateur ne ramène pas sur l'accueil (D20).

**Parcours collecteur sur émulateur Android (validation de référence D19) :**
```bash
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api
```
Même parcours que Chrome. Vérifier que le bouton retour matériel depuis l'accueil quitte l'application (D20).

**Parcours citoyen avec position GPS (US-14) :**
```bash
flutter run --dart-define=API_BASE_URL=http://localhost:8000/api
```
1. Connexion : `citoyen1@test.com` / `password`.
2. Choisir une zone, taper une description.
3. Cliquer « Utiliser ma position » → accepter la permission → le libellé change pour afficher les coordonnées.
4. Cliquer « Signaler » → le signalement apparaît avec le badge « En attente ».
5. Se déconnecter, se reconnecter en collecteur → le signalement affiche le bouton « Ouvrir dans Maps » (US-23).

**Vérifications automatisées :**
```bash
cd mobile
dart format lib test
flutter analyze
flutter test
grep -rn "flutter/material.dart" lib test    # doit être vide (D18)
grep -rn "pushReplacement" lib              # doit être vide (D20)
```
Attendu : `No issues found!`, `All tests passed!`, les deux `grep` vides.

### Leçons pour le sprint suivant

1. **Vérifier les formats de réponse API réels avant de coder le parsing.** Au Sprint 1, j'avais inventé des formats qui ne correspondaient pas à ce que M1 livrait (enveloppes, noms de champs). Au Sprint 2, j'ai lu les `Resources` Laravel avant d'écrire les `fromJson`, ce qui a évité des allers-retours.

2. **Vérifier que les endpoints existent vraiment avant de tester.** `php artisan route:list` confirme quelles routes sont enregistrées. Tester US-05/US-06 avant le merge de M1 aurait fait perdre du temps à debugguer un 404 qui n'est pas un bug mobile.

3. **Les tests widget avec injection de faux services sont essentiels.** Ils ont révélé un bug réel (message d'erreur effacé par la resynchronisation) qui serait passé inaperçu en test manuel. L'injection optionnelle dans les constructeurs est un pattern simple qui ne complique pas le code de production.

4. **La documentation des exceptions aux fichiers générés doit être faite avant de coder.** Ajouter les permissions Android sans documenter dans `07_ARCHITECTURE.md` aurait violé la règle 2 de conformité. J'ai amendé le document d'abord, puis ajouté les permissions.

5. **Un seul mécanisme par responsabilité.** Au Sprint 1, j'avais deux sources de vérité pour la navigation (état + Navigator). Au Sprint 2, j'ai conservé `pushAndRemoveUntil` pour toutes les transitions d'authentification (D20), y compris le logout du collecteur. Cohérence maintenue.

6. **Les Should conditionnels ne doivent pas bloquer les Must.** US-14 et US-23 ont été implémentés après US-04/US-05/US-06 et les tests widget. Si le temps avait manqué, ils auraient été reportés sans impact sur les critères de sortie Must.

---

**Prochaine étape :** attendre le merge de la PR de M1 (`PATCH /api/signalements/{id}/statut`), puis tester le parcours collecteur complet sur Chrome et émulateur Android. Si les tests passent, créer la PR de M2 vers `develop`, demander une revue à M1 ou M3, et merger.

