import 'enums.dart';

/// Une étape de l'ordre de visite suggéré (US-28).
///
/// L'ordre est calculé côté serveur par ItineraireService (Option A :
/// nearest neighbor + Haversine). Le mobile n'ordonne rien : il affiche
/// l'ordre reçu tel quel.
///
/// RM-26 : seules les étapes localisables et non collectées figurent dans
/// l'ordre de visite. latitude et longitude sont donc toujours présentes.
class EtapeItineraire {
  final int position;
  final int signalementId;
  final String? description;
  final StatutSignalement statut;
  final double latitude;
  final double longitude;
  final double distanceDepuisPrecedentKm;
  final double tempsEstimeMin;

  const EtapeItineraire({
    required this.position,
    required this.signalementId,
    this.description,
    required this.statut,
    required this.latitude,
    required this.longitude,
    required this.distanceDepuisPrecedentKm,
    required this.tempsEstimeMin,
  });

  factory EtapeItineraire.fromJson(Map<String, dynamic> json) {
    return EtapeItineraire(
      position: json['position'] as int,
      signalementId: json['signalement_id'] as int,
      description: json['description'] as String?,
      statut: StatutSignalement.fromString(json['statut'] as String),
      // num? puis toDouble : le cast decimal de Laravel peut renvoyer du texte,
      // et le contrat annonce des nombres JSON. num couvre int et double.
      latitude: (json['latitude'] as num).toDouble(),
      longitude: (json['longitude'] as num).toDouble(),
      distanceDepuisPrecedentKm: (json['distance_depuis_precedent_km'] as num)
          .toDouble(),
      tempsEstimeMin: (json['temps_estime_min'] as num).toDouble(),
    );
  }
}
