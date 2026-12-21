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
