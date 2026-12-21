import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mobile/config/app_theme.dart';
import 'package:mobile/models/enums.dart';
import 'package:mobile/models/user.dart';
import 'package:mobile/screens/login_screen.dart';
import 'package:mobile/services/api_client.dart';

import 'fakes.dart';

/// Tests widget de l'écran de connexion (US-01, RM-23, D20).
void main() {
  Widget wrap(Widget child) {
    return MaterialApp(theme: AppTheme.light, home: child);
  }

  User citoyen() => const User(
    id: 1,
    name: 'Citoyen Test',
    email: 'citoyen@test.com',
    role: RoleUtilisateur.citoyen,
    actif: true,
  );

  testWidgets('affiche le formulaire de connexion', (tester) async {
    await tester.pumpWidget(wrap(const LoginScreen()));

    expect(find.byType(TextFormField), findsNWidgets(2));
    expect(find.text('Adresse email'), findsOneWidget);
    expect(find.text('Mot de passe'), findsOneWidget);
    expect(find.text('Se connecter'), findsOneWidget);
    expect(find.text('Créer un compte'), findsOneWidget);
  });

  testWidgets('un 401 affiche un message generique', (tester) async {
    final auth = FakeAuthService(loginError: AuthException('Identifiants'));

    await tester.pumpWidget(wrap(LoginScreen(authService: auth)));

    await tester.enterText(find.byType(TextFormField).at(0), 'a@b.com');
    await tester.enterText(find.byType(TextFormField).at(1), 'mauvais');
    await tester.tap(find.text('Se connecter'));
    await tester.pumpAndSettle();

    expect(auth.loginCalls, 1);
    expect(
      find.text('Identifiants incorrects ou compte inactif.'),
      findsOneWidget,
    );
  });

  testWidgets('un 422 affiche l\'erreur sous le champ', (tester) async {
    final auth = FakeAuthService(
      loginError: ValidationException({
        'email': ['Le champ email est obligatoire.'],
      }),
    );

    await tester.pumpWidget(wrap(LoginScreen(authService: auth)));

    await tester.tap(find.text('Se connecter'));
    await tester.pumpAndSettle();

    expect(find.text('Le champ email est obligatoire.'), findsOneWidget);
  });

  testWidgets('une connexion reussie redirige et vide la pile', (tester) async {
    final auth = FakeAuthService(user: citoyen());

    await tester.pumpWidget(
      wrap(LoginScreen(authService: auth, home: const Text('ACCUEIL_TEMOIN'))),
    );

    await tester.enterText(
      find.byType(TextFormField).at(0),
      'citoyen@test.com',
    );
    await tester.enterText(find.byType(TextFormField).at(1), 'password');
    await tester.tap(find.text('Se connecter'));
    await tester.pumpAndSettle();

    expect(find.text('ACCUEIL_TEMOIN'), findsOneWidget);
    // D20 : l'écran de connexion n'est plus dans la pile.
    expect(find.text('Se connecter'), findsNothing);
  });

  testWidgets('le lien Creer un compte ouvre l\'inscription', (tester) async {
    await tester.pumpWidget(wrap(const LoginScreen()));

    await tester.tap(find.text('Créer un compte'));
    await tester.pumpAndSettle();

    expect(find.text("S'inscrire"), findsOneWidget);
    expect(find.text('Confirmer le mot de passe'), findsOneWidget);
  });
}
