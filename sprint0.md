## Journal de clôture

### Ce qui est livré

- Périmètre M2 : dépôt, branche `develop` et `.gitignore` racine vérifiés (aucun fichier interdit suivi, `.env.example` versionné).
- Procédure commune après clonage : `composer install`, `.env` configuré pour MySQL XAMPP, `php artisan key:generate`, `flutter pub get`.
- `mobile/lib/` : les 5 sous-dossiers créés (`screens`, `services`, `models`, `widgets`, `config`), `.gitkeep` conservés dans les dossiers vides.
- `app_tokens.dart` : deux couches (primitives + sémantiques), espacements, tailles, rayons, ombres, typographie mobile, mouvement.
- `app_theme.dart` : `ThemeData` Material 3 clair dérivé des tokens sémantiques (appBar, card, filledButton, outlinedButton, inputDecoration, textTheme).
- `api_config.dart` : URL par cible via `--dart-define`, en-têtes JSON du contrat d'API. Aucun appel réseau au Sprint 0.
- `main.dart` + `screens/login_screen.dart` : écran de connexion statique (email, mot de passe, bouton primaire Bleu Roi, bouton secondaire), un seul primaire (P3), cibles ≥ 44 px (P8), labels au-dessus (P8), aucune couleur en dur.
- `test/widget_test.dart` : test de fumée du rendu de l'écran de connexion.
- `AndroidManifest.xml` : permission `INTERNET` + `usesCleartextTraffic`.
- Migration vers le paquet officiel `material_ui` (D18).
- Vérifications : `flutter analyze` → No issues found! ; `flutter test` → All tests passed! ; `grep flutter/material.dart` → vide.

### Ce qui est abandonné ou reporté

- Appels API, `ApiClient`, `AuthService`, `ZoneService`, `SignalementService` : Sprint 1.
- `RegisterScreen` et navigation par rôle : Sprint 1.
- Validation du rendu sur émulateur Android : à faire au point de fin de sprint (critère de sortie M2, D19).
- APK sur téléphone physique : reporté à l'évolution de l'application (D11, D19).

### Écarts par rapport au plan

- D2 révisée : Laravel 11 → Laravel 12 (alignement des documents).
- Équipe : 5 → 4 membres (CONTRIBUTING v2, D16).
- D18 : couche Material via le paquet officiel `material_ui` (dépréciation Flutter 3.50).
- D19 : navigateur autorisé comme outil d'itération visuelle ; validation de référence Android inchangée.
- Nom réel du paquet Dart : `mobile` au lieu de `gestion_ordures` (écart doc/réalité tracé dans 07_ARCHITECTURE).
- Commits regroupés par bloc logique (2 commits de code + 1 commit docs) au lieu de micro-commits, conforme à CONTRIBUTING.
- Temps consommé par le diagnostic de la dépréciation `material.dart` : fausse piste « altération du SDK », corrigée après vérification aux sources officielles.

### Bugs connus

- Aucun sur le mobile : `flutter analyze` sans erreur, test de fumée passant.
- Le formulaire de connexion n'a aucune validation ni soumission : voulu au Sprint 0 (écran statique).

### Leçons pour le sprint suivant

- Un message d'outil (analyseur, IDE) se vérifie contre les documents du projet **et** la documentation officielle avant d'être appliqué.
- Ne pas lancer `dart fix --apply` sans relire les corrections proposées.
- Vérifier le nom réel du paquet (`pubspec.yaml`) avant d'écrire les imports de test.
- Toute dérogation est discutée, validée, puis tracée (D18, D19) avant application.




## Ce qui a été fait
Socle mobile Sprint 0 : sous-dossiers de `lib/`, tokens du design system (deux couches),
thème Material 3 clair dérivé des tokens, `api_config.dart` par cible, écran de connexion
statique, test de fumée. Permission INTERNET + usesCleartextTraffic dans le manifest.
Migration vers le paquet officiel `material_ui` (D18).

## Comment tester
cd mobile && flutter pub get && flutter analyze && flutter test

flutter run -d chrome --no-web-resources-cdn --dart-define=API_BASE_URL=http://localhost:8000/api

      # itération visuelle (D19)


flutter run                      # émulateur Android, validation de référence

## Limites connues
Écran de connexion statique : aucun appel API, aucune validation de formulaire (Sprint 1).
`services/`, `models/`, `widgets/` restent vides (Sprint 1).

## Références
US-01 (socle de connexion), Sprint 0 tâches M2 1 à 9, D2 révisée, D11, D18, D19.
Design System §2.2, §3, §5.2, §5.3, P1/P3/P8, §9.2.

## Revue attendue
@M3 co-owner du design system (tokens + thème). @M1 informé (manifest Android).

## Checklist
Toutes les cases cochées sauf « tests manuels de la fonctionnalité » : le rendu visuel
est vérifié juste après l'ouverture de la PR (Chrome puis émulateur Android).


### Parties M1
## Ce qui a été fait
- 7 migrations dans l'ordre du MLD : organisations, users (modifiée), zones, poubelles, signalements, zone_collecteur, audit_logs.
- 2 enums : RoleUtilisateur (citoyen, collecteur, gestionnaire) et StatutSignalement (en_attente, en_cours, collecte).
- 6 modèles Eloquent avec $fillable explicite, casts et relations : User, Organisation, Zone, Poubelle, Signalement, AuditLog.
- Middleware RoleMiddleware (alias `role`) enregistré dans bootstrap/app.php.

## Comment tester
1. `cd backend && composer install`
2. `php artisan migrate:fresh` : les 10 migrations passent sur une base vierge.
3. `php artisan route:list` : la route `api/user` apparaît.
4. `php artisan tinker` : les modèles se chargent et les relations s'exécutent.

## À lire avant de merger
- **Après le merge, chaque membre doit lancer `php artisan migrate:fresh --seed`** : la migration `users` standard a été modifiée (D12, MLD) et la table `organisations` a été ajoutée.
- **@D (seeders)** : `role`, `organisation_id`, `actif` et `last_login_at` ne sont volontairement pas dans le `$fillable` de `User` (RM-22). Dans les seeders, assigne-les explicitement (`$user->role = RoleUtilisateur::Gestionnaire`) ou utilise `forceFill([...])`. Il faut au moins 2 gestionnaires (D4), 2 collecteurs et 3 citoyens.
- Les enums sont en VARCHAR + cast PHP, jamais en ENUM MySQL (MLD).

À compléter par chacun au point de fin de sprint.



---

### Partie D — Seeders (assurée par le dev  M2 en remplacement, dev D indisponible)

#### Ce qui est livré

- 5 seeders écrits contre le MLD et les enums de M1 (`RoleUtilisateur`, `StatutSignalement`) :
  - `DatabaseSeeder` (point d'entrée, appel des 4 autres dans l'ordre).
  - `OrganisationSeeder` : 2 organisations (`Mairie de Cotonou` type mairie, `PME Collecte Plus` type entreprise).
  - `ZoneSeeder` : 3 zones (`Zone A`, `Zone B`, `Zone C`), noms uniques.
  - `UserSeeder` : 1 gestionnaire, 2 collecteurs, 3 citoyens, avec affectation des collecteurs aux zones via le pivot `zone_collecteur`.
  - `SignalementSeeder` : 10 signalements répartis sur les 3 zones (5 `en_attente`, 3 `en_cours`, 2 `collecte` avec `collecte_par` et `collecte_at` renseignés).
- Mots de passe affectés en clair (`'password'`), hachés automatiquement par le cast `hashed` du modèle `User`.
- Affectation des collecteurs aux zones via `$user->zones()->attach()` (RM-06).
- Signalements `collecte` cohérents avec RM-11 (collecteur affecté à la zone, horodatage postérieur à la création).
- `php artisan migrate:fresh --seed` OK, 10 migrations + 4 seeders sans erreur.

#### Ce qui est abandonné ou reporté

- Collection Postman : Sprint 1.
- README à la racine : Sprint 1.
- Vues zones et users (périmètre D du Sprint 1 et 2) : reportées.
- Diagrammes UML (owner D) : déjà à jour, aucune modification nécessaire au Sprint 0.

#### Écarts par rapport au plan

- **D indisponible au Sprint 0.** Le périmètre seeders est assuré par M2 en remplacement, conformément au mécanisme de réassignation de D16 (flexibilité d'équipe). L'owner D reprendra son périmètre (Postman, README, vues zones) dès que disponible.
- **Citoyens non rattachés à une organisation.** Le doc Sprint 0 indiquait `citoyen1`/`citoyen2` rattachés à la Mairie et `citoyen3` à PME. Décision prise en cours de sprint : les citoyens (ménages, D3) ne sont pas rattachés à une organisation, cohérent avec D5 (le champ `organisation_id` existe mais le filtrage UI est Should) et avec la réalité métier. Aucune organisation n'est laissée orpheline : la Mairie et PME existent, rattachent le gestionnaire et les collecteurs.
- **Gestionnaire rattaché à PME Collecte Plus** (au lieu de Mairie de Cotonou comme indiqué dans le doc Sprint 0). Décision de l'équipe, sans impact fonctionnel au Sprint 0.
- **Hashage par le cast `hashed` du modèle**, pas par `Hash::make()` explicite. Le modèle `User` de M1 porte le cast `hashed`, donc l'assignation directe est la méthode recommandée par Laravel. Évite le double hashage.
- **Commits regroupés par bloc logique** (2 commits de code : feat + chore, puis 1 commit docs) au lieu de micro-commits, conforme à CONTRIBUTING.

#### Bugs connus

- Aucun. `migrate:fresh --seed` passe, tous les compteurs sont conformes.
- Les 3 citoyens n'ont pas d'`organisation_id` : voulu (voir écarts), pas un bug.
- Le gestionnaire est rattaché à PME Collecte Plus : voulu (voir écarts), pas un bug.

#### Leçons pour le sprint suivant

- **Écrire les seeders contre le MLD, pas contre les migrations.** Le MLD est le contrat figé ; les migrations peuvent être ajustées par M1 sans casser les seeders tant que les colonnes restent conformes.
- **Utiliser le cast `hashed` du modèle** plutôt que `Hash::make()` explicite : plus idiomatique, évite les erreurs de double hashage.
- **Créer les enums PHP (`RoleUtilisateur`, `StatutSignalement`) avant les seeders.** Les seeders dépendent de ces enums pour assigner les rôles et statuts de manière type-safe.
- **Tester le pivot `zone_collecteur`** avec `DB::table('zone_collecteur')->count()` en plus des compteurs de modèles : c'est la seule façon de vérifier que les collecteurs voient bien les signalements de leurs zones.
- **Documenter les décisions d'écart** (citoyens sans organisation, gestionnaire dans PME) dans le journal de clôture pour traçabilité.

---




## Références
- Règles métier : RM-01, RM-02, RM-03, RM-06, RM-07, RM-08, RM-11, RM-12, RM-13, RM-14, RM-18, RM-22
- Décisions : D3, D4, D5, D12, D17
- Documents : 05_MCD_MLD.md, 04_RBAC.md, 07_ARCHITECTURE.md

### Parties M3

## Ce qui a été fait
- Tokens CSS du dashboard dans `backend/public/css/tokens.css`.
- Styles des composants dans `backend/public/css/dashboard.css`, exclusivement avec les variables CSS.
- Routes web de connexion, déconnexion et dashboard.
- Contrôleur de connexion par session Laravel.
- Layout Blade, page `/login` et page `/dashboard` vide.

## Comment tester
1. `cd backend && composer install`
2. `php artisan route:list --path=login`
3. `php artisan route:list --path=dashboard`
4. `php artisan route:list --path=logout`
5. `php artisan test`
6. Lancer `php artisan serve`, puis ouvrir `http://127.0.0.1:8000/login`.

Résultat attendu : la page de connexion s'affiche. Après le merge de M1 et D,
tester `admin@test.com / password` et vérifier la redirection vers
`/dashboard`.


## Limites connues
- La page `/dashboard` est volontairement vide au Sprint 0.
- La connexion complète dépend du merge des modèles M1 et des seeders D.

## Références
- Décisions : D10, ADR-04
- Documents : 12_DESIGN_SYSTEM.md, 04_RBAC.md, 07_ARCHITECTURE.md,
  06_CONTRAT_API.md
