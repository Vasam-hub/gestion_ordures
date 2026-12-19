## D18 - Bibliothèque Material du mobile : paquet officiel material_ui

**Énoncé.** Le mobile Flutter utilise le paquet officiel `material_ui` (éditeur `flutter.dev`) pour toute la couche Material. L'import est `package:material_ui/material_ui.dart`. L'import `package:flutter/material.dart` n'est plus utilisé dans le mobile.

**Ce que ça implique.** Flutter 3.50 déprécie officiellement les bibliothèques de design intégrées au SDK (PR 192957, doc officielle « Migrate to standalone material_ui and cupertino_ui packages »). `material_ui` est la bibliothèque Material 3 officielle, découplée du SDK : ce n'est pas une dépendance exotique au sens de P9. Les deux bibliothèques définissent des classes Dart distinctes ; il est interdit de mélanger `package:flutter/material.dart` et `package:material_ui/material_ui.dart` dans l'application. Aucun token, aucun composant et aucun principe du design system n'est modifié par cette décision. Le backend est inchangé.

**Comment on l'applique.** `flutter pub add material_ui` dans `mobile/`. Tous les fichiers Dart du mobile qui utilisent Material importent `package:material_ui/material_ui.dart`. Le thème reste un `ThemeData` Material 3 clair dérivé des tokens sémantiques (12_DESIGN_SYSTEM §5.2). Les tests n'importent pas Material directement.

**Comment on vérifie.** `grep -rn "flutter/material.dart" lib test` ne renvoie rien. `flutter analyze` ne renvoie aucune erreur ni info de dépréciation. `flutter test` passe. `flutter run` affiche l'écran de connexion avec la palette du design system.

**Décision prise le 19 décembre 2026** par M2 (Product Owner). Revue de PR : M3 (co-owner du design system), M1 informé.



## D19 - Navigateur comme outil d'itération visuelle du mobile

**Énoncé.** Le navigateur (Chrome) est autorisé comme outil d'itération visuelle rapide pour le développement du mobile Flutter. La validation de référence reste l'émulateur Android, puis le téléphone physique en APK sur le même WiFi (D11). Le navigateur ne remplace pas le critère de sortie Android des sprints.

**Ce que ça implique.** `flutter run -d chrome` utilise le dossier `web/` généré, sans le modifier : l'interdiction 6 de CONTRIBUTING reste respectée. Le produit livré reste une application Android ; `web/` n'est pas une cible de livraison du MVP. Sur le web, l'URL de l'API est `http://localhost:8000/api` (et non `10.0.2.2`), fournie par `--dart-define` sans modifier le code. À partir du Sprint 1, un client navigateur appelle l'API depuis une autre origine : une configuration CORS côté backend sera nécessaire pour ce seul usage de développement, ce qui nuance ADR-04 / D10 (« pas de CORS ») pour le canal web de dev uniquement. Le dashboard Blade et l'application Android ne sont pas concernés. Les comportements plateforme (stockage du token, géolocalisation US-14, ouverture Maps US-23) diffèrent sur le web et sont revalidés sur Android.

**Comment on l'applique.** Itération quotidienne : `flutter run -d chrome`. Vérification du rendu mobile : DevTools, émulation de viewport mobile (ex. 390×844). Clôture de sprint : `flutter run` sur émulateur Android, critère de sortie inchangé. Démo : APK sur téléphone physique, même WiFi ou hotspot (D11). Aucune modification de `web/`. La configuration CORS de développement, si elle est ajoutée au Sprint 1, est portée par M1 et documentée dans 07_ARCHITECTURE.

**Comment on vérifie.** Le rendu Chrome respecte la checklist visuelle du design system (fond Slate-50, un seul bouton primaire Bleu Roi, cibles ≥ 44 px, largeur de formulaire ≤ 480 px, aucun scroll horizontal). Le critère de sortie du sprint est validé sur émulateur Android. Aucun fichier de `web/` n'apparaît dans les PR.

**Décision prise le 19 décembre 2026** par M2 (Product Owner).