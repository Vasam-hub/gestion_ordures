import 'api_client.dart';
import '../models/signalement.dart';
import '../models/enums.dart';

/// Service de gestion des signalements.
///
/// Création et consultation pour le citoyen (US-02, US-03), consultation des
/// zones affectées et changement de statut pour le collecteur (US-04, US-05,
/// US-06). Le périmètre est toujours filtré côté serveur selon le rôle.
///
/// Couche pure : aucun import Material.
///
///
class SignalementService {
  SignalementService._();

  static final SignalementService _instance = SignalementService._();
  static SignalementService get instance => _instance;

  final ApiClient _client = ApiClient.instance;

  /// Crée un nouveau signalement pour le citoyen connecté.
  ///
  /// [zoneId] est obligatoire (RM-01). [description], [latitude], [longitude],
  /// [poubelleId] sont optionnels (US-03).
  ///
  /// Lève [ValidationException] (422) si la zone n'existe pas ou si les
  /// coordonnées sont hors bornes (RM-17).
  Future<Signalement> create({
    required int zoneId,
    String? description,
    double? latitude,
    double? longitude,
    int? poubelleId,
  }) async {
    final body = <String, dynamic>{'zone_id': zoneId};

    if (description != null) body['description'] = description;
    if (latitude != null) body['latitude'] = latitude;
    if (longitude != null) body['longitude'] = longitude;
    if (poubelleId != null) body['poubelle_id'] = poubelleId;

    final response = await _client.post('/signalements', body: body);
    final signalementJson = response['data'] as Map<String, dynamic>;
    return Signalement.fromJson(signalementJson);
  }

  /// Récupère les signalements du périmètre de l'utilisateur connecté.
  ///
  /// L'API expose `GET /api/signalements` : le périmètre est filtré côté
  /// serveur selon le rôle (RM-02, RM-06). Un citoyen reçoit ses propres
  /// signalements (US-03), un collecteur ceux des zones qui lui sont affectées
  /// (US-04), un gestionnaire tous les signalements. Aucun `zone_id` n'est
  /// envoyé : le filtrage par zones est déjà fait par le backend.
  ///
  /// [sort] accepte `created_at_asc` (US-10) ou `created_at_desc` (défaut).
  ///
  ///
  Future<List<Signalement>> listMine({String? statut, String? sort}) async {
    final query = <String, String>{};
    if (statut != null) query['statut'] = statut;
    if (sort != null) query['sort'] = sort;

    final response = await _client.get('/signalements', query: query);
    final signalementsJson = response['data'] as List<dynamic>;
    return signalementsJson
        .map((json) => Signalement.fromJson(json as Map<String, dynamic>))
        .toList();
  }

  /// Récupère un signalement spécifique par son ID.
  ///
  /// Utile pour afficher le détail d'un signalement (Sprint 2).
  /// Lève [NotFoundException] (404) si le signalement n'existe pas.
  Future<Signalement> get(int id) async {
    final response = await _client.get('/signalements/$id');
    final signalementJson = response['data'] as Map<String, dynamic>;
    return Signalement.fromJson(signalementJson);
  }

  /// Change le statut d'un signalement (US-05, US-06).
  ///
  /// PATCH /api/signalements/{id}/statut — le body ne contient que `statut`.
  /// Le serveur renseigne lui-même collecte_par et collecte_at au passage à
  /// collecte (RM-11) : ces champs ne sont jamais envoyés par le client.
  ///
  /// Transitions autorisées (RM-04) : en_attente → en_cours, puis
  /// en_cours → collecte. Toute autre transition est refusée par le serveur.
  ///
  /// Lève [ValidationException] (422) si la transition est interdite ou si le
  /// signalement est déjà collecté (RM-10).
  /// Lève [ForbiddenException] (403) si le collecteur n'est pas affecté à la
  /// zone du signalement (RM-05, RM-06).
  /// Lève [NotFoundException] (404) si le signalement n'existe pas.
  Future<Signalement> updateStatut(int id, StatutSignalement statut) async {
    final response = await _client.patch(
      '/signalements/$id/statut',
      body: {'statut': statut.apiValue},
    );
    final signalementJson = response['data'] as Map<String, dynamic>;
    return Signalement.fromJson(signalementJson);
  }
}
