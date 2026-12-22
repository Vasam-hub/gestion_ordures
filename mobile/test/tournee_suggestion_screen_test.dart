import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mobile/config/app_theme.dart';
import 'package:mobile/models/enums.dart';
import 'package:mobile/models/etape_itineraire.dart';
import 'package:mobile/models/itineraire.dart';
import 'package:mobile/models/signalement_sans_coordonnees.dart';
import 'package:mobile/models/zone.dart';
import 'package:mobile/screens/tournee_suggestion_screen.dart';
import 'package:mobile/services/api_client.dart';

import 'fakes.dart';

/// Tests widget de l'écran d'itinéraire suggéré (US-28, P3, P4, P7).
///
/// Option A : aucun algorithme n'est testé ici. L'ordre de visite vient du
/// serveur ; ces tests vérifient que le mobile l'affiche tel quel.
void main() {
  const zoneA = Zone(id: 1, nom: 'Zone A', actif: true);
  const zoneB = Zone(id: 2, nom: 'Zone B', actif: true);

  Widget wrap(Widget child) {
    return MaterialApp(theme: AppTheme.light, home: child);
  }

  /// Trois étapes : la première à distance nulle (point de départ), une
  /// description absente sur la troisième pour couvrir le repli documenté.
  Itineraire itineraireComplet({bool avecSansCoordonnees = true}) {
    return Itineraire(
      zoneId: 1,
      zoneNom: 'Zone A',
      ordreVisite: const [
        EtapeItineraire(
          position: 1,
          signalementId: 11,
          description: 'Poubelle pleine marché',
          statut: StatutSignalement.enAttente,
          latitude: 6.3654,
          longitude: 2.4183,
          distanceDepuisPrecedentKm: 0,
          tempsEstimeMin: 0,
        ),
        EtapeItineraire(
          position: 2,
          signalementId: 12,
          description: 'Dépôt sauvage rue 12',
          statut: StatutSignalement.enCours,
          latitude: 6.3712,
          longitude: 2.4256,
          distanceDepuisPrecedentKm: 0.35,
          tempsEstimeMin: 1.4,
        ),
        EtapeItineraire(
          position: 3,
          signalementId: 13,
          description: null,
          statut: StatutSignalement.enAttente,
          latitude: 6.3698,
          longitude: 2.4221,
          distanceDepuisPrecedentKm: 0.5,
          tempsEstimeMin: 2,
        ),
      ],
      distanceTotaleKm: 0.85,
      tempsEstimeTotalMin: 3.4,
      signalementsSansCoordonnees: avecSansCoordonnees
          ? [
              SignalementSansCoordonnees(
                signalementId: 21,
                description: 'Ordures sans GPS',
                createdAt: DateTime.now(),
              ),
            ]
          : const [],
    );
  }

  Itineraire itineraireVide() {
    return const Itineraire(
      zoneId: 1,
      zoneNom: 'Zone A',
      ordreVisite: [],
      distanceTotaleKm: 0,
      tempsEstimeTotalMin: 0,
      signalementsSansCoordonnees: [],
    );
  }

  /// Une seule zone : l'écran la présélectionne et charge l'itinéraire.
  Widget ecran({
    required FakeTourneeService tournees,
    List<Zone> zones = const [zoneA],
    Future<bool> Function(double, double)? mapLauncher,
  }) {
    return wrap(
      TourneeSuggestionScreen(
        tourneeService: tournees,
        zoneService: FakeZoneService(zones: zones),
        mapLauncher: mapLauncher,
      ),
    );
  }

  testWidgets('affiche les etapes dans l\'ordre avec distances et temps', (
    tester,
  ) async {
    final tournees = FakeTourneeService(itineraire: itineraireComplet());

    await tester.pumpWidget(ecran(tournees: tournees));
    await tester.pumpAndSettle();

    expect(tournees.suggestionCalls, [1]);
    expect(find.text('Ordre de visite suggéré'), findsOneWidget);
    expect(find.text('Étape 1'), findsOneWidget);
    expect(find.text('Étape 2'), findsOneWidget);
    expect(find.text('Étape 3'), findsOneWidget);

    // Format français documenté : virgule décimale.
    expect(find.text('0,00 km'), findsOneWidget);
    expect(find.text('0,35 km'), findsOneWidget);
    expect(find.text('0,50 km'), findsOneWidget);
    expect(find.text('0,0 min'), findsOneWidget);
    expect(find.text('1,4 min'), findsOneWidget);
    expect(find.text('2,0 min'), findsOneWidget);

    // Badges réutilisés (P4, P6) et repli de description documenté.
    expect(find.text('En attente'), findsNWidgets(2));
    expect(find.text('En cours'), findsOneWidget);
    expect(find.text('Sans description'), findsOneWidget);

    // P3 : aucune action primaire sur cet écran, les boutons Maps sont
    // secondaires.
    expect(find.byType(FilledButton), findsNothing);
  });

  testWidgets('affiche le bloc signalements sans coordonnees si non vide', (
    tester,
  ) async {
    await tester.pumpWidget(
      ecran(tournees: FakeTourneeService(itineraire: itineraireComplet())),
    );
    await tester.pumpAndSettle();

    expect(find.text('Signalements sans coordonnées'), findsOneWidget);
    expect(
      find.textContaining('ne peuvent pas être optimisés'),
      findsOneWidget,
    );
    expect(find.text('Ordures sans GPS'), findsOneWidget);
  });

  testWidgets('masque le bloc sans coordonnees quand la liste est vide', (
    tester,
  ) async {
    await tester.pumpWidget(
      ecran(
        tournees: FakeTourneeService(
          itineraire: itineraireComplet(avecSansCoordonnees: false),
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Signalements sans coordonnées'), findsNothing);
  });

  testWidgets('affiche les totaux quand il y a des etapes', (tester) async {
    await tester.pumpWidget(
      ecran(tournees: FakeTourneeService(itineraire: itineraireComplet())),
    );
    await tester.pumpAndSettle();

    expect(find.text('Totaux'), findsOneWidget);
    expect(find.text('Distance totale : 0,85 km'), findsOneWidget);
    expect(find.text('Temps estimé total : 3,4 min'), findsOneWidget);
  });

  testWidgets('etat vide : message et aucun bloc de totaux', (tester) async {
    await tester.pumpWidget(
      ecran(tournees: FakeTourneeService(itineraire: itineraireVide())),
    );
    await tester.pumpAndSettle();

    expect(
      find.text('Aucun signalement à optimiser dans cette zone.'),
      findsOneWidget,
    );
    expect(find.text('Totaux'), findsNothing);
    expect(find.text('Ordre de visite suggéré'), findsNothing);
  });

  testWidgets('une erreur serveur affiche un message clair', (tester) async {
    await tester.pumpWidget(
      ecran(
        tournees: FakeTourneeService(error: GenericException('Serveur KO')),
      ),
    );
    await tester.pumpAndSettle();

    expect(
      find.text('Une erreur est survenue. Veuillez réessayer.'),
      findsOneWidget,
    );
  });

  testWidgets('une zone non affectee (403) affiche un message clair', (
    tester,
  ) async {
    await tester.pumpWidget(
      ecran(
        tournees: FakeTourneeService(
          error: ForbiddenException('Hors périmètre'),
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(
      find.textContaining("Vous n'êtes pas affecté à cette zone"),
      findsOneWidget,
    );
    // Pas de crash : l'écran reste utilisable, le sélecteur est présent.
    expect(find.byType(DropdownButtonFormField<Zone>), findsOneWidget);
  });

  testWidgets('le bouton Maps appelle le launcher avec les coordonnees', (
    tester,
  ) async {
    final appels = <(double, double)>[];
    Future<bool> launcher(double latitude, double longitude) async {
      appels.add((latitude, longitude));
      return true;
    }

    await tester.pumpWidget(
      ecran(
        tournees: FakeTourneeService(itineraire: itineraireComplet()),
        mapLauncher: launcher,
      ),
    );
    await tester.pumpAndSettle();

    // Un bouton par étape (US-23 réutilisé).
    expect(find.text('Ouvrir dans Maps'), findsNWidgets(3));

    await tester.tap(find.text('Ouvrir dans Maps').first);
    await tester.pumpAndSettle();

    expect(appels, [(6.3654, 2.4183)]);
  });

  testWidgets('le selecteur de zone declenche l\'appel du service', (
    tester,
  ) async {
    final tournees = FakeTourneeService(itineraire: itineraireComplet());

    // Deux zones : pas de présélection, l'utilisateur choisit.
    await tester.pumpWidget(
      ecran(tournees: tournees, zones: const [zoneA, zoneB]),
    );
    await tester.pumpAndSettle();

    expect(tournees.suggestionCalls, isEmpty);
    expect(
      find.text('Choisissez une zone pour voir son itinéraire suggéré.'),
      findsOneWidget,
    );

    await tester.tap(find.byType(DropdownButtonFormField<Zone>));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Zone B').last);
    await tester.pumpAndSettle();

    expect(tournees.suggestionCalls, [2]);
    expect(find.text('Étape 1'), findsOneWidget);
  });
}
