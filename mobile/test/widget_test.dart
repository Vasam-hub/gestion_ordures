import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mobile/config/app_theme.dart';
import 'package:mobile/screens/login_screen.dart';

/// Tests de fumée du Sprint 1.
///
/// On teste les écrans directement, enveloppés dans un MaterialApp thémé,
/// plutôt que GestionOrduresApp : le boot de l'app lit le stockage sécurisé
/// (plugin absent en test) et affiche un spinner animé qui empêche
/// pumpAndSettle de se stabiliser.
///
/// Aucun appel réseau n'est déclenché : les écrans n'appellent l'API qu'à la
/// soumission du formulaire.
void main() {
  Widget wrap(Widget child) {
    return MaterialApp(theme: AppTheme.light, home: child);
  }

  testWidgets('le formulaire de connexion affiche ses champs et ses actions', (
    tester,
  ) async {
    await tester.pumpWidget(wrap(const LoginScreen()));

    // Deux champs : email et mot de passe.
    expect(find.byType(TextFormField), findsNWidgets(2));

    // Labels toujours présents (P8) : le placeholder ne sert pas d'étiquette.
    expect(find.text('Adresse email'), findsOneWidget);
    expect(find.text('Mot de passe'), findsOneWidget);

    // Action primaire unique (P3) et lien secondaire.
    expect(find.text('Se connecter'), findsOneWidget);
    expect(find.text('Créer un compte'), findsOneWidget);
  });

  testWidgets('le lien Créer un compte ouvre le formulaire d\'inscription', (
    tester,
  ) async {
    await tester.pumpWidget(wrap(const LoginScreen()));

    await tester.tap(find.text('Créer un compte'));
    await tester.pumpAndSettle();

    // Libellés propres à RegisterScreen : confirment la navigation.
    expect(find.text("S'inscrire"), findsOneWidget);
    expect(find.text('Confirmer le mot de passe'), findsOneWidget);
  });
}
