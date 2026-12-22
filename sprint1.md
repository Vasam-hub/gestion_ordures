## Journal de clôture

### Ce qui est livré

- `ZoneController` Dashboard : liste, création, édition et suppression logique des zones.
- Routes web `/dashboard/zones` protégées par `auth` et `role:gestionnaire`.
- Vues Blade `dashboard.zones.index`, `dashboard.zones.create` et
  `dashboard.zones.edit`.
- Lien « Zones » ajouté dans la barre latérale du layout global.
- Validation RM-07 : nom obligatoire, longueur maximale 100 caractères et
  unicité insensible à la casse.
- Suppression RM-12 : refus lorsqu'une zone est référencée par un signalement
  ou un collecteur.
- Suppression logique d'une zone vide : `actif=false` puis `deleted_at`
  renseigné.
- Message de succès après création, modification ou suppression.
- Message d'erreur clair après refus de suppression.
- Tests fonctionnels du CRUD zones, du contrôle de rôle, de RM-07 et de RM-12.
- Redirection des invités vers `/login` grâce à la configuration du middleware
  `auth`.

### Ce qui est abandonné ou reporté

- Vues `users/` et `signalements/` : Sprint 2.
- DashboardController pour les statistiques : Sprint 2.
- Contrôleurs API, migrations, modèles et seeders : périmètre M1/D.
- Collection Postman et README : périmètre M1.
- Code Flutter : périmètre M2.
- Diagrammes UML : périmètre D.
- Modification de `routes/api.php` : aucune.
- Relancement de `composer create-project` ou `flutter create` : aucun.
- Modification des tokens CSS ou de `dashboard.css` : aucune modification
  nécessaire au Sprint 1.

### Écarts par rapport au plan

- Les validations sont écrites directement dans `ZoneController`, faute de
  Form Requests disponibles dans le dépôt.
- Le dashboard utilise la session Laravel, conformément à ADR-04/D10.
- Le PDF Sprint 1 indique un statut 422 pour le nom de zone déjà utilisé.
  Le dashboard est une route web : Laravel affiche l'erreur sous le champ avec
  une redirection HTTP 302. Le statut 422 reste réservé aux réponses JSON de
  l'API.
- Les règles RM-07 sont appliquées par la validation Laravel avec une
  comparaison de base MySQL insensible à la casse.

### Bugs connus

- Aucun bug connu sur le périmètre M3 après les tests automatisés et les tests
  manuels réalisés.
- L'affichage des zones de démonstration dépend des seeders D/M1 sur la base
  fraîche.
- La connexion `admin@test.com / password` dépend du compte de démonstration
  créé par les seeders après le merge.

### Leçons pour le sprint suivant

- Vérifier les noms de routes et les variables passées aux vues avant d'écrire
  les formulaires Blade.
- Tester les règles métier côté contrôleur et côté navigateur.
- Conserver les classes CSS existantes pour éviter toute modification des
  tokens sans revue M2.
- Vérifier la configuration des sessions avant les tests manuels.


## Ce qui a été fait

Sprint 1 M3 — CRUD zones côté dashboard Blade :

- `ZoneController` pour lister, créer, modifier et supprimer les zones.
- Routes web nommées `dashboard.zones.*`.
- Vues zones avec tableau, formulaires, messages d'erreur et état vide.
- Protection `auth + role:gestionnaire`.
- Application de RM-07 et RM-12.
- Tests fonctionnels dédiés au dashboard zones.

## Comment tester

### Vérifications automatisées

```powershell
cd backend
composer install
php artisan route:list --path=dashboard/zones
php artisan test
php artisan view:cache
```

Résultat attendu :

- Les 6 routes `dashboard.zones.*` sont enregistrées.
- La suite `php artisan test` passe sans erreur.
- Résultat local vérifié : 7 tests réussis, 18 assertions.
- Les tests de `ZoneDashboardTest` couvrent la liste, le refus citoyen,
  l'unicité du nom, RM-12 et la suppression d'une zone vide.
- Les vues Blade sont compilées avec succès.

### Test manuel du dashboard

1. Configurer `backend/.env` pour MySQL XAMPP et la base `gestion_ordures`.
2. Vérifier que `SESSION_DRIVER=file` est utilisé si la table `sessions` n'est
   pas encore créée.
3. Lancer :

```powershell
cd backend
php artisan serve
```

4. Ouvrir `http://127.0.0.1:8000/login`.
5. Se connecter avec `admin@test.com / password`.
6. Ouvrir `http://127.0.0.1:8000/dashboard/zones`.

Résultat attendu :

- La liste des zones de démonstration s'affiche : Zone A, Zone B et Zone C.
- Le lien « Zones » est visible dans la barre latérale.
- Le bouton « Nouvelle zone » est le seul bouton primaire sur la page.
- La création d'une zone ajoute une ligne à la liste.
- La modification d'une zone met à jour son nom et sa description.
- Une zone vide peut être supprimée.
- Une zone référencée par un signalement ou un collecteur est refusée avec
  un message clair.
- Une zone portant un nom déjà utilisé est refusée avec une erreur sous le
  champ `nom`.

### Test du refus de rôle

1. Se déconnecter.
2. Se connecter avec `citoyen1@test.com / password`, puis ouvrir
   `http://127.0.0.1:8000/dashboard/zones`.
3. Répéter avec un compte collecteur si celui-ci est disponible.

Résultat attendu : accès refusé par le middleware `role:gestionnaire`.

## Limites connues

- La page `/dashboard` reste une page vide au Sprint 1 : les statistiques
  arrivent au Sprint 2.
- Les vues `users/` et `signalements/` ne sont pas incluses.
- Les zones de démonstration et les comptes de test dépendent des seeders M1/D.
- La validation web retourne une redirection 302 avec erreurs de session,
  contrairement aux réponses JSON 422 de l'API.

## Références

- Règles métier : RM-07, RM-12.
- User story : US-08.
- Décisions : D10, ADR-04.
- Documents : 12_DESIGN_SYSTEM.md, 07_ARCHITECTURE.md, 04_RBAC.md,
  02_REGLES_METIER.md, 03_USER_STORIES.md, 06_CONTRAT_API.md,
  DECISIONS.md, CONTRIBUTING.md.

## Revue attendue

- Revue M2 ou M1 avant merge sur `develop`.
- Relecture M2 obligatoire si les tokens ou `dashboard.css` sont touchés.
- Aucun fichier CSS n'a été modifié dans ce Sprint 1 M3.

## Checklist

- [x] Routes `dashboard.zones.*` enregistrées.
- [x] Contrôleur ZoneController créé.
- [x] Vues zones créées.
- [x] Lien Zones ajouté au layout.
- [x] RM-07 appliquée.
- [x] RM-12 appliquée.
- [x] Accès gestionnaire uniquement.
- [x] Tests automatisés verts.
- [x] Compilation Blade réussie.
- [x] Aucun hex/rgb ajouté dans les vues.
- [x] `routes/api.php` non modifié.
- [x] Aucun diagramme UML modifié.
- [x] Aucun `composer create-project` ni `flutter create` relancé.
- [ ] Validation finale sur une base fraîche après `migrate:fresh --seed`.
- [ ] PR relue puis mergée sur `develop`.






## Journal de clôture M2 — Application mobile Flutter

### Ce qui est livré

- Écran de connexion (`login_screen.dart`) avec email et mot de passe.
- Écran d'inscription (`register_screen.dart`) avec nom, email et mot de passe.
- Déconnexion avec redirection vers l'écran de connexion.
- Écran citoyen (`citizen_home_screen.dart`) : formulaire de signalement et liste « Mes signalements ».
- Sélecteur de zone dans une liste prédéfinie (US-02, US-09).
- Champ description facultatif multiligne (3 lignes).
- Bouton « Signaler » comme seule action primaire de l'écran (P3).
- Liste des signalements du citoyen connecté avec badge statut (P4).
- Badge statut : couleur + icône + libellé pour en_attente, en_cours, collecte.
- Date relative (« il y a 2 h », « il y a 3 j »).
- États chargement / erreur / vide / contenu (P7).
- Messages d'erreur clairs avec action corrective.
- Validation côté client : zone obligatoire avant activation du bouton.
- Gestion des erreurs API : ValidationException, ForbiddenException, GenericException.
- Réinitialisation du formulaire après envoi réussi.
- Configuration Design System : `app_tokens.dart` et `app_theme.dart`.
- Tokens sémantiques Flutter conformes au Design System §5.2.
- ThemeData Material 3 dérivée des tokens, aucun `Colors.*` ni `Color(0xFF...)` dans les écrans.
- Cibles tactiles ≥ 44 px sur les boutons et champs interactifs (P8).
- Largeur maximale de formulaire 480 px (layout.form.maxWidth).
- Modèles Dart : `User`, `Zone`, `Signalement`, enums `StatutSignalement` et `RoleUtilisateur`.
- Services API : `ApiClient`, `AuthService`, `ZoneService`, `SignalementService`.
- Configuration API : `api_config.dart` avec URL du serveur local.

### Ce qui est abandonné ou reporté

- Écran collecteur (`collector_home_screen.dart`) : fichier créé mais non fonctionnel. Reporté au Sprint 2.
- Bouton « Prendre en charge » (US-05) : dépend des endpoints API collecteurs non livrés par M1/D.
- Bouton « Valider la collecte » (US-06) : dépend des endpoints API collecteurs non livrés par M1/D.
- Liste des signalements par zone collecteur (US-04) : dépend des endpoints API collecteurs.
- Bouton « Utiliser ma position » (US-14, Should) : reporté au Sprint 2.
- Bouton « Ouvrir dans Maps » (US-23, Should) : reporté au Sprint 2.
- Gestion des poubelles (US-21, US-22, Could) : non implémenté.
- Tests widget automatisés : reportés au Sprint 2.
- Vérification d'email (US-27, Could) : non implémenté.

### Écarts par rapport au plan

- Le Design System §5.3 prévoit un bouton secondaire « Utiliser ma position » dans le formulaire de signalement. Ce bouton n'a pas été implémenté car la position GPS est facultative (principe géographique) et les endpoints API ne sont pas confirmés pour ce champ.
- Le Design System §5.3 prévoit une liste de signalements collecteur avec boutons « Prendre en charge » / « Valider la collecte ». Ces écrans ne sont pas fonctionnels car le backend API collecteur n'est pas livré (dépendance M1/D).
- Les services API utilisent des chemins d'endpoints basés sur 06_CONTRAT_API.md, mais les endpoints collecteurs n'ont pas pu être testés faute de backend opérationnel.
- Le tri par ancienneté (US-10, Should) n'est pas implémenté côté mobile car le paramètre de tri API doit être confirmé avec M1.

### Bugs connus

- Aucun bug connu sur le périmètre citoyen après tests manuels.
- La connexion au serveur dépend de l'IP locale du PC configurée dans `api_config.dart`. Si l'IP change, la configuration doit être mise à jour manuellement.
- Le dropdown de zone affiche un spinner pendant le chargement, mais si le serveur est inaccessible, le message d'erreur global s'affiche sans distinction claire entre erreur réseau et erreur serveur.

### Leçons pour le sprint suivant

- Confirmer les endpoints API avec M1/D avant de coder les services Flutter correspondants.
- Tester sur émulateur ET sur device physique dès le début du sprint, pas uniquement en fin de sprint.
- Écrire les tests widget en parallèle du code écran, pas après.
- Prévoir un fallback réseau explicite (message « serveur inaccessible » vs « erreur de données »).
- Valider le Design System avec D avant de coder les écrans collecteur pour éviter les allers-retours.

## Ce qui a été fait

Sprint 1 M2 — Application mobile Flutter (périmètre citoyen) :

- Authentification complète : inscription, connexion, déconnexion.
- Écran citoyen : formulaire de signalement + liste des signalements.
- Intégration Design System : tokens, thème Material 3, composants conformes.
- Gestion des états : chargement, erreur, vide, contenu.
- Gestion des erreurs API avec messages utilisateur clairs.
- Modèles et services API structurés.

## Comment tester

### Prérequis

1. Backend Laravel démarré sur `http://IP_PC:8000`.
2. Base de données migrée et seedée : `php artisan migrate:fresh --seed`.
3. Compte citoyen de démonstration : `citoyen1@test.com / password`.
4. Configuration `mobile/lib/config/api_config.dart` avec l'IP du PC.

### Test manuel — Inscription et connexion

1. Lancer l'application : `flutter run`.
2. Sur l'écran de connexion, saisir un mauvais mot de passe.
3. Vérifier le message d'erreur clair.
4. S'inscrire avec un nouveau compte.
5. Vérifier l'auto-login après inscription.
6. Se déconnecter et se reconnecter avec le compte créé.

Résultat attendu :

- L'inscription crée un compte et connecte automatiquement.
- La connexion avec de bons identifiants redirige vers l'écran citoyen.
- Un mauvais mot de passe affiche un message clair sans crash.

### Test manuel — Signalement citoyen

1. Se connecter avec `citoyen1@test.com / password`.
2. Vérifier que la liste des zones se charge dans le dropdown.
3. Tenter de valider sans sélectionner de zone.
4. Vérifier que le bouton « Signaler » est désactivé.
5. Sélectionner une zone et valider.
6. Vérifier que le signalement apparaît dans « Mes signalements » avec le badge « En attente ».
7. Ajouter une description et valider.
8. Vérifier que la description s'affiche dans la carte du signalement.

Résultat attendu :

- Le formulaire empêche la validation sans zone.
- Le signalement est créé avec le statut en_attente.
- La liste se met à jour immédiatement après création.
- Le badge de statut affiche couleur + icône + libellé.

### Test manuel — États et erreurs

1. Couper le serveur backend.
2. Rafraîchir l'écran citoyen.
3. Vérifier le message d'erreur réseau.
4. Relancer le serveur.
5. Vérifier que les données se rechargent.

Résultat attendu :

- Un message d'erreur clair s'affiche quand le serveur est inaccessible.
- L'écran ne crash pas.
- Les données se rechargent quand le serveur revient.

## Limites connues

- L'écran collecteur (`collector_home_screen.dart`) existe mais n'est pas fonctionnel. Il sera complété au Sprint 2 quand les endpoints API collecteurs seront livrés.
- Les tests widget ne sont pas écrits. Ils seront ajoutés au Sprint 2.
- La position GPS (US-14) et le bouton Maps (US-23) ne sont pas implémentés.
- Le tri par ancienneté des signalements (US-10) n'est pas garanti côté API.
- L'application nécessite une connexion réseau locale au serveur. Pas de mode hors-ligne (Won't).

## Références

- User stories : US-01, US-02, US-03, US-09.
- Règles métier : RM-01, RM-02, RM-03, RM-08.
- Design System : §5.2 (thème Flutter), §5.3 (écrans et composants), §5.4 (accessibilité mobile).
- Glossaire : rôles citoyen/collecteur/gestionnaire, statuts en_attente/en_cours/collecte.
- MCD/MLD : tables users, zones, signalements.
- Décisions : D3 (simplification des rôles), D10 (session Laravel pour dashboard).
- Documents : 00_CADRAGE.md, 01_GLOSSAIRE.md, 02_REGLES_METIER.md, 03_USER_STORIES.md, 05_MCD_MLD.md, 06_CONTRAT_API.md, 12_DESIGN_SYSTEM.md, DECISIONS.md, CONTRIBUTING.md.

## Revue attendue

- Revue M1 ou D avant merge sur `develop`.
- Relecture D obligatoire si les tokens ou `app_theme.dart` sont touchés.
- Validation du Design System par D avant merge.

## Checklist

- [x] Écran de connexion fonctionnel.
- [x] Écran d'inscription fonctionnel.
- [x] Déconnexion avec redirection.
- [x] Formulaire de signalement citoyen.
- [x] Sélecteur de zone depuis l'API.
- [x] Champ description facultatif.
- [x] Bouton « Signaler » comme seule action primaire.
- [x] Liste des signalements citoyen.
- [x] Badge statut avec couleur + icône + libellé.
- [x] Date relative sur les cartes.
- [x] États chargement / erreur / vide / contenu.
- [x] Messages d'erreur clairs.
- [x] Tokens Design System dans `app_tokens.dart`.
- [x] ThemeData Material 3 dans `app_theme.dart`.
- [x] Aucun `Colors.*` ni hex en dur dans les écrans.
- [x] Cibles tactiles ≥ 44 px.
- [x] Largeur formulaire ≤ 480 px.
- [x] Modèles Dart conformes au MCD.
- [x] Services API structurés.
- [ ] Écran collecteur fonctionnel (reporté Sprint 2).
- [ ] Tests widget automatisés (reporté Sprint 2).
- [ ] Validation finale sur device physique.
- [ ] PR relue puis mergée sur `develop`.









# Sprint 1 — Journal de clôture

**Équipe** : M1 (lead backend), M2 (lead Flutter / PO / SM), M3 (dashboard Blade), D (débutant — périmètre réassigné)
**Branche** : `feat/mano-auth-zones-signalements`
**Commit principal** : `e885cd1` (`feat: ajouter les endpoints API auth, zones et signalements du Sprint 1`)
**Commit CORS** : `40f0de6` (`chore: configurer CORS de développement pour Flutter Web (D19)`)

---

## Ce qui est livré

### Endpoints API (Sprint 1 — 11 routes)

| Méthode | URI | Rôle | Permission |
|---|---|---|---|
| POST | `/api/register` | public | — (US-01) |
| POST | `/api/login` | public | — (US-01) |
| POST | `/api/logout` | authentifié | — |
| GET | `/api/me` | authentifié | — |
| GET | `/api/zones` | tous rôles | `zone.read` |
| POST | `/api/zones` | gestionnaire | `zone.manage` |
| PATCH | `/api/zones/{zone}` | gestionnaire | `zone.manage` |
| DELETE | `/api/zones/{zone}` | gestionnaire | `zone.manage` |
| GET | `/api/signalements` | périmètre par rôle | `signalement.read.own/zone/all` |
| GET | `/api/signalements/{signalement}` | périmètre par rôle | `signalement.read.own/zone/all` |
| POST | `/api/signalements` | citoyen | `signalement.create` |

### Contrôleurs API

- `App\Http\Controllers\Api\AuthController` — `register`, `login`, `logout`, `me`
- `App\Http\Controllers\Api\ZoneController` — `index`, `store`, `update`, `destroy`
- `App\Http\Controllers\Api\SignalementController` — `index`, `store`, `show`

### Policies

- `App\Policies\ZonePolicy` — `viewAny`, `create`, `update`, `delete`
- `App\Policies\SignalementPolicy` — `viewAny`, `view`, `create`

### Form Requests (validation)

- `StoreZoneRequest`, `UpdateZoneRequest`
- `StoreSignalementRequest`
- `RegisterRequest`, `LoginRequest`

### Resources (sérialisation)

- `UserResource` — expose `id`, `name`, `email`, `role`, `organisation_id`, `actif`, `created_at`, `updated_at` (jamais `password`, `remember_token`)
- `ZoneResource` — `id`, `nom`, `description`, `actif`, `created_at`, `updated_at`
- `SignalementResource` — `id`, `zone` (id+nom), `citoyen` (id+name, **jamais email**), `description`, `statut`, `latitude`, `longitude`, `poubelle_id`, `collecte_par`, `collecte_at`, dates

### Routes

`routes/api.php` — 11 routes, `auth:sanctum` + middleware `role:...` (gestionnaire sur zones, citoyen sur POST signalements).

### Gestion des erreurs API

`bootstrap/app.php` — renders JSON pour `api/*` :
- `AuthenticationException` → 401 `{ "message": "Non authentifié." }`
- `AccessDeniedHttpException` → 403 `{ "message": "Vous n'avez pas le droit d'effectuer cette action." }`
- `NotFoundHttpException` → 404 `{ "message": "Ressource introuvable." }`
- 422 → format Laravel standard `{ "message": "...", "errors": { ... } }` (messages en français via Form Requests)

### Tests PHPUnit

- `tests/Feature/AuthTest.php` — 8 tests
- `tests/Feature/ZoneTest.php` — 11 tests
- `tests/Feature/SignalementTest.php` — 24 tests
- `tests/Unit/ExampleTest.php` + `tests/Feature/ExampleTest.php` — 2 tests
- **Total : 45 tests, 235 assertions, tous verts**

Commande : `php artisan test` (nécessite la base `gestion_ordures_test` — voir "Comment tester").

### CORS de développement (D19)

`config/cors.php` configuré pour Flutter Web :
- Origines : `http://localhost:3000`, `8080`, `5173` + pattern `#^http://localhost:\d+$#`
- Méthodes : `GET`, `POST`, `PATCH`, `DELETE`, `OPTIONS`
- Headers : `Content-Type`, `Authorization`, `Accept`, `X-Requested-With`
- `supports_credentials: false` (Bearer token)
- **Pas de `'*'`** (dev uniquement)

Validé : fetch depuis Chrome (`http://localhost:3000` → `http://localhost:8000/api/zones`) → **200 OK**, pas de blocage CORS.

### Collection Postman

- `docs/Gestion Ordures - API Sprint 1/` — collection **YAML v3** (Postman Local Mode)
- `docs/postman_collection.json` — collection **JSON v2.1** (si encore présent — Postman en ligne)
- Dossiers : **Auth**, **Zones**, **Signalements**, **Bonus - RBAC et règles métier**
- Ordre du runner : register → login citoyen → login gestionnaire → me → logout → re-login citoyen → GET zones → POST zone → PATCH zone → DELETE zone → POST signalement → GET signalements → GET signalement/{id}

**⚠️ Postman Local Mode ne supporte plus le JSON** → deux options :
- Se connecter à un compte Postman gratuit (JSON OK)
- Utiliser la version YAML v3 (`Upgrade to v3`)

### Script de validation curl

`backend/scripts/validate_api.sh` (ou `docs/validate_api.sh` — à déplacer) — valide les **13 étapes** du parcours API **sans Postman ni `jq`**. Utilise un fichier temporaire (`--data-binary @fichier`) pour éviter les problèmes de quoting Git Bash.

Résultat : **13 PASS, 0 FAIL**.

### README

`README.md` à la racine — présentation, prérequis, installation backend/mobile, comptes de démo, tests, CORS D19, documentation, contribution.

---

## Ce qui est abandonné ou reporté

| Élément | Raison | Sprint cible |
|---|---|---|
| `PATCH /api/signalements/{id}/statut` (`signalement.statut.update`, RM-05, RM-09, RM-10, RM-11, US-05, US-06) | Hors périmètre Sprint 1 (contrôleur = index, store, show) | Sprint 2 |
| `GET /api/dashboard/stats` (`dashboard.read`) | M3 — dashboard Blade | Sprint 2 |
| `POST/GET/PATCH/DELETE /api/users` (`user.manage`, US-24, US-25, US-26, US-12) | Permission Sprint 2 | Sprint 2 |
| `GET/POST/PATCH/DELETE /api/poubelles` (`poubelle.manage`, `poubelle.read.own`, US-21, US-22) | Fonctionnalité **Could** | Non planifié |
| `GET /api/email/verify/{id}/{hash}` + `POST /api/email/verification-notification` (US-27) | **US-27 abandonnée** (Won't) | Abandonné |
| Vues users (dashboard) | M3 — Sprint 2 | Sprint 2 |
| Stats dashboard | M3 — Sprint 2 | Sprint 2 |

---

## Écarts par rapport au plan

| Écart | Détail |
|---|---|
| **CORS ajouté** | Suite à **D19** (navigateur autorisé pour l'itération mobile). Configuré dans `config/cors.php` + documenté dans le README. |
| **Tests sur MySQL** (`gestion_ordures_test`) | `phpunit.xml` modifié (SQLite `:memory:` → MySQL `gestion_ordures_test`). Plus fidèle aux règles métier (RM-07, RM-08 unicité insensible à la casse). **Prérequis** : créer la base. |
| **Messages 422 en français** | Form Requests avec messages personnalisés en français (`Le nom de la zone est obligatoire.`, `La zone est obligatoire.`). Cohérent avec le contrat ("texte lisible par un humain"). |
| **Resources ajoutées** | Non mentionnées dans le prompt initial. Créées pour la sérialisation propre (pas d'email citoyen exposé, cast float pour lat/long). |
| **Re-login après logout** | Le logout révoque le token → la collection Postman et le script curl font un **re-login** avant les étapes 10-12 (sinon 401). |
| **Nombre de tests** | 45 tests (vs "24 attendus" dans le prompt initial). Les fichiers de test sont plus complets que prévu. |

---

## Bugs connus

**Aucun bug bloquant.**

Points d'attention connus :
- **Postman Local Mode** ne supporte plus le JSON → M2 doit se connecter ou utiliser le YAML v3.
- **`curl` Git Bash Windows** : `-d "..."` avec JSON échoue (body vide) → utiliser `--data-binary @fichier` (fait dans le script `validate_api.sh`).
- **CORS `127.0.0.1`** : le pattern n'accepte que `localhost` → utiliser `http://localhost:...` (pas `127.0.0.1`) dans Chrome.
- **Base `gestion_ordures_test`** : doit exister pour `php artisan test` (à documenter dans le README — fait).

---

## Leçons pour le sprint suivant

1. **Tester avec `curl` + fichier temporaire** sous Git Bash (pas `-d "..."`) — sinon body JSON vide.
2. **Documenter les prérequis de test** (base MySQL `gestion_ordures_test`) dans le README — un nouveau membre doit pouvoir lancer `php artisan test` en < 10 min.
3. **Postman Local Mode** : préférer un compte en ligne ou le format YAML v3 (le JSON n'est plus supporté en Local Mode).
4. **Re-login après logout** dans les scénarios de test (le logout révoque le token).
5. **Messages 422** : les Form Requests en français sont cohérents avec le contrat — continuer.
6. **Découpage des commits** : 1 commit par sujet (`feat:` code, `chore:` CORS) — lisible dans l'historique.

---

## Comment tester

### Prérequis

- PHP ≥ 8.2, Composer ≥ 2, MySQL ≥ 8.0
- `php artisan serve` en cours d'exécution
- Bases MySQL : `gestion_ordures` (dev) et `gestion_ordures_test` (tests)

```sql
CREATE DATABASE gestion_ordures CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE gestion_ordures_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

