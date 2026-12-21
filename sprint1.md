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
- Modification des tokens CSS ou de `dashboard.css` : aucune modification
  nécessaire au Sprint 1.

### Écarts par rapport au plan

- Les validations sont écrites directement dans `ZoneController`, faute de
  Form Requests disponibles dans le dépôt.
- Le dashboard utilise la session Laravel, conformément à ADR-04/D10.
- Les erreurs de validation web sont affichées sous les champs avec une
  redirection HTTP 302, contrairement au statut 422 utilisé par l'API.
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

- La liste des zones s'affiche.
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
2. Se connecter avec `citoyen1@test.com / password`.
3. Ouvrir `http://127.0.0.1:8000/dashboard/zones`.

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