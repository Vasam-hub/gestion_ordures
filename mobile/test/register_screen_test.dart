import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mobile/config/app_theme.dart';
import 'package:mobile/models/enums.dart';
import 'package:mobile/models/user.dart';
import 'package:mobile/screens/register_screen.dart';
import 'package:mobile/services/api_client.dart';

import 'fakes.dart';

/// Tests widget de l'écran d'inscription (US-01, auto-login, D20).
void main() {
  Widget wrap(Widget child) {
    return MaterialApp(theme: AppTheme.light, home: child);
  }

  User citoyen() => const User(
    id: 1,
    name: 'Nouveau Citoyen',
    email: 'nouveau@test.com',
    role: RoleUtilisateur.citoyen,
    actif: true,
  );

  testWidgets('affiche les quatre champs du formulaire', (tester) async {
    await tester.pumpWidget(wrap(const RegisterScreen()));

    expect(find.byType(TextFormField), findsNWidgets(4));
    expect(find.text('Nom'), findsOneWidget);
    expect(find.text('Adresse email'), findsOneWidget);
    expect(find.text('Mot de passe'), findsOneWidget);
    expect(find.text('Confirmer le mot de passe'), findsOneWidget);
    expect(find.text("S'inscrire"), findsOneWidget);
  });

  testWidgets('un 422 affiche l\'erreur et reste sur l\'inscription', (
    tester,
  ) async {
    final auth = FakeAuthService(
      registerError: ValidationException({
        'email': ['Cet email est déjà utilisé.'],
      }),
    );

    await tester.pumpWidget(wrap(RegisterScreen(authService: auth)));

    await tester.tap(find.text("S'inscrire"));
    await tester.pumpAndSettle();

    expect(find.text('Cet email est déjà utilisé.'), findsOneWidget);
    expect(find.text("S'inscrire"), findsOneWidget);
  });

  testWidgets('une inscription reussie connecte et redirige', (tester) async {
    final auth = FakeAuthService(user: citoyen());

    await tester.pumpWidget(
      wrap(
        RegisterScreen(authService: auth, home: const Text('ACCUEIL_TEMOIN')),
      ),
    );

    final champs = find.byType(TextFormField);
    await tester.enterText(champs.at(0), 'Nouveau Citoyen');
    await tester.enterText(champs.at(1), 'nouveau@test.com');
    await tester.enterText(champs.at(2), 'password');
    await tester.enterText(champs.at(3), 'password');
    await tester.tap(find.text("S'inscrire"));
    await tester.pumpAndSettle();

    expect(auth.registerCalls, 1);
    expect(find.text('ACCUEIL_TEMOIN'), findsOneWidget);
    expect(find.text("S'inscrire"), findsNothing);
  });
}
