import 'enums.dart';

/// Modèle du signalement, mappé sur la table `signalements` du MLD.
class Signalement {
  final int id;
  final int zoneId;
  final String? zoneNom;
  final int citoyenId;
  final String? citoyenNom;
  final String? description;
  final StatutSignalement statut;
  final double? latitude;
  final double? longitude;
  final int? collectePar;
  final DateTime? collecteAt;
  final DateTime createdAt;
  final DateTime updatedAt;

  const Signalement({
    required this.id,
    required this.zoneId,
    this.zoneNom,
    required this.citoyenId,
    this.citoyenNom,
    this.description,
    required this.statut,
    this.latitude,
    this.longitude,
    this.collectePar,
    this.collecteAt,
    required this.createdAt,
    required this.updatedAt,
  });

  factory Signalement.fromJson(Map<String, dynamic> json) {
    // Gestion robuste : si l'API renvoie un objet 'zone' ou 'citoyen', on extrait le nom.
    // Sinon, on cherche les champs plats 'zone_nom' / 'citoyen_nom'.
    final zoneData = json['zone'] as Map<String, dynamic>?;
    final citoyenData = json['citoyen'] as Map<String, dynamic>?;

    return Signalement(
      id: json['id'] as int,
      zoneId: json['zone_id'] as int,
      zoneNom: json['zone_nom'] as String? ?? zoneData?['nom'] as String?,
      citoyenId: json['citoyen_id'] as int,
      citoyenNom:
          json['citoyen_nom'] as String? ?? citoyenData?['name'] as String?,
      description: json['description'] as String?,
      statut: StatutSignalement.fromString(json['statut'] as String),
      // Conversion sécurisée num -> double (évite le crash si l'API renvoie 0 au lieu de 0.0)
      latitude: (json['latitude'] as num?)?.toDouble(),
      longitude: (json['longitude'] as num?)?.toDouble(),
      collectePar: json['collecte_par'] as int?,
      collecteAt: json['collecte_at'] != null
          ? DateTime.parse(json['collecte_at'] as String)
          : null,
      createdAt: DateTime.parse(json['created_at'] as String),
      updatedAt: DateTime.parse(json['updated_at'] as String),
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'zone_id': zoneId,
      'citoyen_id': citoyenId,
      'description': description,
      'statut': statut.toString(),
      'latitude': latitude,
      'longitude': longitude,
      'collecte_par': collectePar,
      'collecte_at': collecteAt?.toIso8601String(),
      'created_at': createdAt.toIso8601String(),
      'updated_at': updatedAt.toIso8601String(),
    };
  }
}
