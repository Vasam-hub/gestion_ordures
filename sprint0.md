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


### Parties M1, M3 et D

À compléter par chacun au point de fin de sprint.
