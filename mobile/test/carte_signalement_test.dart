import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mobile/config/app_theme.dart';
import 'package:mobile/models/enums.dart';
import 'package:mobile/models/signalement.dart';
import 'package:mobile/widgets/carte_signalement.dart';

/// Tests du widget partagé : badge statut couleur + icône + libellé (P4),
/// une seule action primaire par carte (P3).
void main() {
  Widget wrap(Widget child) {
    return MaterialApp(
      theme: AppTheme.light,
      home: Scaffold(body: child),
    );
  }

  Signalement signalement(StatutSignalement statut, {String? description}) {
    final now = DateTime.now();
    return Signalement(
      id: 1,
      zoneId: 1,
      zoneNom: 'Zone A',
      citoyenId: 2,
      description: description,
      statut: statut,
      createdAt: now,
      updatedAt: now,
    );
  }

  testWidgets('badge en attente : icone et libelle', (tester) async {
    await tester.pumpWidget(
      wrap(
        CarteSignalement(signalement: signalement(StatutSignalement.enAttente)),
      ),
    );

    expect(find.text('En attente'), findsOneWidget);
    expect(find.byIcon(Icons.hourglass_empty), findsOneWidget);
  });

  testWidgets('badge en cours : icone et libelle', (tester) async {
    await tester.pumpWidget(
      wrap(
        CarteSignalement(signalement: signalement(StatutSignalement.enCours)),
      ),
    );

    expect(find.text('En cours'), findsOneWidget);
    expect(find.byIcon(Icons.pending), findsOneWidget);
  });

  testWidgets('badge collecte : icone et libelle', (tester) async {
    await tester.pumpWidget(
      wrap(
        CarteSignalement(signalement: signalement(StatutSignalement.collecte)),
      ),
    );

    expect(find.text('Collecté'), findsOneWidget);
    expect(find.byIcon(Icons.check_circle), findsOneWidget);
  });

  testWidgets('sans actionLabel : aucun bouton sur la carte', (tester) async {
    await tester.pumpWidget(
      wrap(
        CarteSignalement(signalement: signalement(StatutSignalement.collecte)),
      ),
    );

    expect(find.byType(FilledButton), findsNothing);
  });

  testWidgets('avec actionLabel : un seul bouton primaire, action declenchee', (
    tester,
  ) async {
    var appels = 0;

    await tester.pumpWidget(
      wrap(
        CarteSignalement(
          signalement: signalement(StatutSignalement.enAttente),
          actionLabel: 'Prendre en charge',
          onAction: () => appels++,
        ),
      ),
    );

    expect(find.byType(FilledButton), findsOneWidget);
    await tester.tap(find.text('Prendre en charge'));
    expect(appels, 1);
  });

  testWidgets('description absente : aucun texte de remplissage', (
    tester,
  ) async {
    await tester.pumpWidget(
      wrap(
        CarteSignalement(signalement: signalement(StatutSignalement.enAttente)),
      ),
    );

    expect(find.text('Aucune description'), findsNothing);
  });

  testWidgets('zoneLabel fourni : il est affiche', (tester) async {
    await tester.pumpWidget(
      wrap(
        CarteSignalement(
          signalement: signalement(StatutSignalement.enAttente),
          zoneLabel: 'Zone B',
        ),
      ),
    );

    expect(find.text('Zone B'), findsOneWidget);
  });
}
