import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mobile/config/app_theme.dart';
import 'package:mobile/models/enums.dart';
import 'package:mobile/models/signalement.dart';
import 'package:mobile/screens/collector_home_screen.dart';
import 'package:mobile/services/api_client.dart';

import 'fakes.dart';

/// Tests widget de l'écran collecteur (US-04, US-05, US-06, US-10, P7).
///
/// Les services sont injectés : aucun réseau, aucun plugin de stockage.
void main() {
  Widget wrap(Widget child) {
    return MaterialApp(theme: AppTheme.light, home: child);
  }

  Signalement signalement({
    required int id,
    String zoneNom = 'Zone A',
    StatutSignalement statut = StatutSignalement.enAttente,
  }) {
    final now = DateTime.now();
    return Signalement(
      id: id,
      zoneId: 1,
      zoneNom: zoneNom,
      citoyenId: 2,
      citoyenNom: 'Citoyen Test',
      description: 'Poubelle pleine',
      statut: statut,
      createdAt: now,
      updatedAt: now,
    );
  }

  testWidgets('affiche les signalements des zones et trie par anciennete', (
    tester,
  ) async {
    final service = FakeSignalementService(
      signalements: [
        signalement(id: 1, zoneNom: 'Zone A'),
        signalement(
          id: 2,
          zoneNom: 'Zone B',
          statut: StatutSignalement.enCours,
        ),
      ],
    );

    await tester.pumpWidget(
      wrap(CollectorHomeScreen(signalementService: service)),
    );
    await tester.pumpAndSettle();

    expect(find.text('Zone A'), findsOneWidget);
    expect(find.text('Zone B'), findsOneWidget);
    expect(find.text('En attente'), findsOneWidget);
    expect(find.text('En cours'), findsOneWidget);
    expect(find.text('Prendre en charge'), findsOneWidget);
    expect(find.text('Valider la collecte'), findsOneWidget);

    // US-10 : le tri demandé est bien celui du contrat.
    expect(service.lastSort, 'created_at_asc');
  });

  testWidgets('etat vide pour un collecteur sans zone affectee', (
    tester,
  ) async {
    await tester.pumpWidget(
      wrap(CollectorHomeScreen(signalementService: FakeSignalementService())),
    );
    await tester.pumpAndSettle();

    expect(
      find.text("Aucun signalement dans vos zones pour l'instant."),
      findsOneWidget,
    );
    expect(find.text('Actualiser'), findsOneWidget);
  });

  testWidgets('prendre en charge fait passer le signalement en cours', (
    tester,
  ) async {
    final service = FakeSignalementService(signalements: [signalement(id: 7)]);

    await tester.pumpWidget(
      wrap(CollectorHomeScreen(signalementService: service)),
    );
    await tester.pumpAndSettle();

    await tester.tap(find.text('Prendre en charge'));
    await tester.pumpAndSettle();

    expect(service.updateCalls, [(7, StatutSignalement.enCours)]);
    expect(find.text('En cours'), findsOneWidget);
    expect(find.text('Valider la collecte'), findsOneWidget);
    expect(find.text('Prendre en charge'), findsNothing);
  });

  testWidgets('valider la collecte marque collecte et retire toute action', (
    tester,
  ) async {
    final service = FakeSignalementService(
      signalements: [signalement(id: 8, statut: StatutSignalement.enCours)],
    );

    await tester.pumpWidget(
      wrap(CollectorHomeScreen(signalementService: service)),
    );
    await tester.pumpAndSettle();

    await tester.tap(find.text('Valider la collecte'));
    await tester.pumpAndSettle();

    expect(service.updateCalls, [(8, StatutSignalement.collecte)]);
    expect(find.text('Collecté'), findsOneWidget);
    // Etat terminal RM-10 : plus aucun bouton d'action sur la carte.
    expect(find.text('Valider la collecte'), findsNothing);
    expect(find.text('Prendre en charge'), findsNothing);
  });

  testWidgets('une transition refusee affiche le message du serveur', (
    tester,
  ) async {
    final service = FakeSignalementService(
      signalements: [signalement(id: 9)],
      updateError: ValidationException('Transition interdite.'),
    );

    await tester.pumpWidget(
      wrap(CollectorHomeScreen(signalementService: service)),
    );
    await tester.pumpAndSettle();

    await tester.tap(find.text('Prendre en charge'));
    await tester.pumpAndSettle();

    expect(find.text('Transition interdite.'), findsOneWidget);
  });

  testWidgets('un chargement en erreur affiche un message actionnable', (
    tester,
  ) async {
    final service = FakeSignalementService(
      listError: GenericException('Serveur injoignable.'),
    );

    await tester.pumpWidget(
      wrap(CollectorHomeScreen(signalementService: service)),
    );
    await tester.pumpAndSettle();

    expect(
      find.textContaining('Impossible de charger les signalements'),
      findsOneWidget,
    );
  });
}
