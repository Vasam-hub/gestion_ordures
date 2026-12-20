import 'api_client.dart';
import '../models/signalement.dart';

/// Service de gestion des signalements.
///
/// Expose les opérations de création et de consultation des signalements
/// pour le citoyen connecté (US-03, US-10).
///
/// Couche pure : aucun import Material.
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

  /// Récupère les signalements du citoyen connecté.
  ///
  /// L'API expose `GET /api/signalements` : le filtrage par auteur est fait
  /// côté serveur selon le rôle (RM-02, US-03). Il n'existe pas de route
  /// `/signalements/mine` — le nom de cette méthode exprime l'intention,
  /// pas le chemin de l'endpoint.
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
}
