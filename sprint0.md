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

## Limites connues
- Pas de Policies, de contrôleurs ni de Form Requests : c'est le Sprint 1.
- `routes/api.php` n'est pas modifié : le middleware `role` est enregistré mais pas encore utilisé.
- Pas de contrainte CHECK sur latitude/longitude : validation applicative (RM-17).
- La table `poubelles` et le modèle `Poubelle` sont créés mais la fonctionnalité reste Could.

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