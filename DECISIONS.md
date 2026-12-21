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




## D20 - Transitions de navigation du mobile après authentification

**Énoncé.** Les transitions d'authentification de l'application mobile utilisent
`Navigator.pushAndRemoveUntil` avec un prédicat qui retire toutes les routes
(`(route) => false`). Trois transitions sont concernées : connexion vers l'écran
d'accueil, inscription vers l'écran d'accueil, déconnexion vers l'écran de
connexion. `Navigator.pop` reste utilisé pour les retours normaux à l'intérieur du
parcours d'authentification. Aucun package de routing externe n'est introduit.

**Ce que ça implique.** `Navigator.pushReplacement` ne remplace que le sommet de la
pile. Or l'inscription est empilée sur la connexion : `LoginScreen` pousse
`RegisterScreen`, puis l'inscription réussie remplace `RegisterScreen` par
l'accueil. `LoginScreen` reste donc sous l'accueil, et le retour arrière Android
ramène sur le formulaire de connexion alors que l'utilisateur est authentifié. La
même accumulation se produit à la déconnexion, qui empile un second écran de
connexion. Avec `pushAndRemoveUntil`, l'écran atteint devient l'unique racine de la
pile : le retour arrière quitte l'application au lieu de revenir sur un écran
d'authentification. Le document Sprint 1 (section « Gestion des états et de la
navigation ») prescrivait `pushReplacement` pour login/register vers home : la
présente décision révise cette consigne pour le mobile. L'esprit est conservé :
Navigator pur, pas de package de routing externe au Sprint 1, `Navigator.pop`
conservé pour les retours.

**Comment on l'applique.** Cinq sites, tous dans `mobile/lib/screens/` :
`login_screen.dart` (branche citoyen et branche collecteur), `register_screen.dart`
(après inscription réussie), `citizen_home_screen.dart` (`_logout`),
`collector_home_screen.dart` (`_logout`). Le prédicat est `(route) => false`. Les
vérifications `mounted` après chaque `await` restent obligatoires avant d'appeler
le Navigator. Le lien « Déjà un compte ? Se connecter » de `register_screen.dart`
conserve `Navigator.pop`. Les écrans du Sprint 2 (espace collecteur) suivent la
même convention.

**Comment on vérifie.** `grep -rn "pushReplacement" lib` ne renvoie rien.
`flutter analyze` ne renvoie aucune erreur et `flutter test` passe. Sur émulateur
Android : après inscription, le retour arrière depuis l'accueil quitte
l'application sans afficher l'écran de connexion ; après déconnexion, le retour
arrière depuis l'écran de connexion quitte l'application sans afficher un second
écran de connexion.

**Décision prise le 20 décembre 2026** par M2 (Product Owner, lead Flutter).
Révision de la consigne de navigation du Sprint 1. À reporter également en
« Écarts par rapport au plan » du journal de clôture du Sprint 1.