import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mobile/config/app_theme.dart';
import 'package:mobile/models/enums.dart';
import 'package:mobile/models/signalement.dart';
import 'package:mobile/models/zone.dart';
import 'package:mobile/screens/citizen_home_screen.dart';
import 'package:mobile/widgets/carte_signalement.dart';

import 'fakes.dart';

/// Tests widget de l'écran citoyen (US-02, US-03, P7).
void main() {
  Widget wrap(Widget child) {
    return MaterialApp(theme: AppTheme.light, home: child);
  }

  const zoneA = Zone(id: 1, nom: 'Zone A', actif: true);

  Signalement signalement(int id) {
    final now = DateTime.now();
    return Signalement(
      id: id,
      zoneId: 1,
      zoneNom: 'Zone A',
      citoyenId: 2,
      description: 'Poubelle pleine',
      statut: StatutSignalement.enAttente,
      createdAt: now,
      updatedAt: now,
    );
  }

  Widget ecran({
    required FakeSignalementService signalements,
    FakeZoneService? zones,
  }) {
    return wrap(
      CitizenHomeScreen(
        zoneService: zones ?? FakeZoneService(zones: [zoneA]),
        signalementService: signalements,
        authService: FakeAuthService(),
      ),
    );
  }

  testWidgets('liste vide : message et indication d\'action', (tester) async {
    await tester.pumpWidget(ecran(signalements: FakeSignalementService()));
    await tester.pumpAndSettle();

    expect(find.text("Aucun signalement pour l'instant."), findsOneWidget);
    expect(
      find.text(
        'Utilisez le formulaire ci-dessus pour signaler une poubelle pleine.',
      ),
      findsOneWidget,
    );
  });

  testWidgets('le bouton Signaler est desactive sans zone choisie', (
    tester,
  ) async {
    await tester.pumpWidget(ecran(signalements: FakeSignalementService()));
    await tester.pumpAndSettle();

    final bouton = tester.widget<FilledButton>(find.byType(FilledButton));
    expect(bouton.onPressed, isNull);
  });

  testWidgets('creer un signalement met a jour la liste', (tester) async {
    final signalements = FakeSignalementService();

    await tester.pumpWidget(ecran(signalements: signalements));
    await tester.pumpAndSettle();

    // Ouvre le menu déroulant, puis choisit la zone dans le menu.
    await tester.tap(find.byType(DropdownButtonFormField<Zone>));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Zone A').last);
    await tester.pumpAndSettle();

    await tester.tap(find.text('Signaler'));
    await tester.pumpAndSettle();

    expect(signalements.createCalls, [1]);
    expect(find.text('En attente'), findsOneWidget);
    expect(find.text("Aucun signalement pour l'instant."), findsNothing);
  });

  testWidgets('la liste existante affiche zone, description et badge', (
    tester,
  ) async {
    await tester.pumpWidget(
      ecran(
        signalements: FakeSignalementService(signalements: [signalement(11)]),
      ),
    );
    await tester.pumpAndSettle();

    // Assertion scopée à la carte : un dropdown fermé affiche son hint, pas
    // les libellés de ses items. Compter les occurrences globales de « Zone A »
    // dépendrait du rendu interne de Flutter, pas de notre code.
    expect(
      find.descendant(
        of: find.byType(CarteSignalement),
        matching: find.text('Zone A'),
      ),
      findsOneWidget,
    );
    expect(find.text('Poubelle pleine'), findsOneWidget);
    expect(find.text('En attente'), findsOneWidget);
  });
}
