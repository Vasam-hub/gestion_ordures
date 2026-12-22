import 'etape_itineraire.dart';
import 'signalement_sans_coordonnees.dart';

/// Résultat de GET /api/tournees/suggestion (US-28).
///
/// Le contrat ne renvoie que `zone: {id, nom}` : on ne réutilise donc pas
/// Zone.fromJson, qui exige `actif`. zoneId et zoneNom portent exactement
/// l'information reçue, sans champ inventé.
///
/// Tout le calcul vient d'ItineraireService via l'API (Option A). Aucune
/// distance ni aucun ordre n'est recalculé côté mobile.
class Itineraire {
  final int zoneId;
  final String zoneNom;
  final List<EtapeItineraire> ordreVisite;
  final double distanceTotaleKm;
  final double tempsEstimeTotalMin;
  final List<SignalementSansCoordonnees> signalementsSansCoordonnees;

  const Itineraire({
    required this.zoneId,
    required this.zoneNom,
    required this.ordreVisite,
    required this.distanceTotaleKm,
    required this.tempsEstimeTotalMin,
    required this.signalementsSansCoordonnees,
  });

  factory Itineraire.fromJson(Map<String, dynamic> json) {
    final zone = json['zone'] as Map<String, dynamic>;
    final ordre = json['ordre_visite'] as List<dynamic>? ?? const [];
    final sansCoordonnees =
        json['signalements_sans_coordonnees'] as List<dynamic>? ?? const [];

    return Itineraire(
      zoneId: zone['id'] as int,
      zoneNom: zone['nom'] as String,
      ordreVisite: ordre
          .map((json) => EtapeItineraire.fromJson(json as Map<String, dynamic>))
          .toList(),
      // Le service renvoie 0 quand la zone n'a aucune étape : ce repli est la
      // valeur documentée du cas vide, pas une donnée inventée.
      distanceTotaleKm: (json['distance_totale_km'] as num?)?.toDouble() ?? 0,
      tempsEstimeTotalMin:
          (json['temps_estime_total_min'] as num?)?.toDouble() ?? 0,
      signalementsSansCoordonnees: sansCoordonnees
          .map(
            (json) => SignalementSansCoordonnees.fromJson(
              json as Map<String, dynamic>,
            ),
          )
          .toList(),
    );
  }

  /// Vrai quand aucune étape n'est optimisable dans la zone (état vide, P7).
  bool get estVide => ordreVisite.isEmpty;
}
