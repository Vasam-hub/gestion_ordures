import 'enums.dart';

/// Modèle du signalement, aligné sur SignalementResource de l'API.
///
/// L'API n'expose pas zone_id / citoyen_id à plat : les identifiants et les
/// libellés viennent des relations imbriquées `zone` et `citoyen`, présentes
/// seulement si le contrôleur les charge (whenLoaded). Ces champs sont donc
/// nullables, et le parsing tolère les deux formes.
class Signalement {
  final int id;
  final int? zoneId;
  final String? zoneNom;
  final int? citoyenId;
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
    this.zoneId,
    this.zoneNom,
    this.citoyenId,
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
    final zoneRaw = json['zone'];
    final citoyenRaw = json['citoyen'];
    final zoneMap = zoneRaw is Map ? zoneRaw : null;
    final citoyenMap = citoyenRaw is Map ? citoyenRaw : null;

    return Signalement(
      id: json['id'] as int,
      // Champ plat s'il existe, sinon identifiant de la relation chargée.
      zoneId: (json['zone_id'] as int?) ?? (zoneMap?['id'] as int?),
      zoneNom: (json['zone_nom'] as String?) ?? (zoneMap?['nom'] as String?),
      citoyenId: (json['citoyen_id'] as int?) ?? (citoyenMap?['id'] as int?),
      citoyenNom:
          (json['citoyen_nom'] as String?) ?? (citoyenMap?['name'] as String?),
      description: json['description'] as String?,
      statut: StatutSignalement.fromString(
        json['statut'] as String? ?? StatutSignalement.enAttente.apiValue,
      ),
      // L'API renvoie des nombres JSON ; num? couvre int et double.
      latitude: (json['latitude'] as num?)?.toDouble(),
      longitude: (json['longitude'] as num?)?.toDouble(),
      collectePar: json['collecte_par'] as int?,
      collecteAt: json['collecte_at'] == null
          ? null
          : DateTime.parse(json['collecte_at'] as String),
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
      'statut': statut.apiValue,
      'latitude': latitude,
      'longitude': longitude,
      'collecte_par': collectePar,
      'collecte_at': collecteAt?.toIso8601String(),
      'created_at': createdAt.toIso8601String(),
      'updated_at': updatedAt.toIso8601String(),
    };
  }
}
