import 'api_client.dart';
import '../models/zone.dart';

/// Service de gestion des zones de collecte.
///
/// Expose la liste des zones actives pour le dropdown du formulaire de
/// signalement (US-03). Le filtrage (zones actives uniquement) est fait
/// côté backend, pas côté mobile.
///
/// Couche pure : aucun import Material.
class ZoneService {
  ZoneService._();

  static final ZoneService _instance = ZoneService._();
  static ZoneService get instance => _instance;

  final ApiClient _client = ApiClient.instance;

  /// Récupère la liste des zones actives.
  ///
  /// Lève [GenericException] (500) en cas d'erreur serveur.
  /// Lève [AuthException] (401) si le token est invalide (l'utilisateur doit
  /// être reconnecté).
  Future<List<Zone>> list() async {
    final response = await _client.get('/zones');
    final zonesJson = response['data'] as List<dynamic>;
    return zonesJson
        .map((json) => Zone.fromJson(json as Map<String, dynamic>))
        .toList();
  }
}
