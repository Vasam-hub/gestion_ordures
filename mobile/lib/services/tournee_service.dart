import '../models/itineraire.dart';
import 'api_client.dart';

/// Service de consultation de l'itinéraire suggéré (US-28).
///
/// Option A : le mobile ne contient aucun algorithme d'optimisation. Il
/// consomme GET /api/tournees/suggestion, qui appelle lui-même
/// ItineraireService::suggerer($zone) côté serveur. Le dashboard et le mobile
/// affichent ainsi le même ordre pour la même zone.
///
/// Couche pure : aucun import Material.
class TourneeService {
  TourneeService._();

  static final TourneeService _instance = TourneeService._();
  static TourneeService get instance => _instance;

  final ApiClient _client = ApiClient.instance;

  /// Récupère l'ordre de visite suggéré pour une zone.
  ///
  /// [zoneId] est obligatoire : l'API répond 422 s'il manque.
  ///
  /// Lève [AuthException] (401) si le jeton est invalide,
  /// [ForbiddenException] (403) si le collecteur n'est pas affecté à la zone
  /// (RM-05, RM-06) ou si le rôle est citoyen,
  /// [NotFoundException] (404) si la zone n'existe pas ou est supprimée
  /// logiquement,
  /// [ValidationException] (422) si zone_id est manquant ou invalide.
  Future<Itineraire> suggestion(int zoneId) async {
    final response = await _client.get(
      '/tournees/suggestion',
      query: {'zone_id': zoneId.toString()},
    );
    final data = response['data'] as Map<String, dynamic>;
    return Itineraire.fromJson(data);
  }
}
