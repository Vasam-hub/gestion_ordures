/// Configuration de l'API — prête pour le Sprint 1, AUCUN appel au Sprint 0.
/// Source : 07_ARCHITECTURE.md « Configuration par cible mobile » ; 06_CONTRAT_API.md.
///
/// URL de base selon la cible :
///  - Émulateur Android : http://10.0.2.2:8000/api  (défaut, validation de référence)
///  - Émulateur iOS     : http://localhost:8000/api
///  - Navigateur (dev)  : http://localhost:8000/api  (D19, itération visuelle)
///  - Téléphone physique: http://< IP_PC >:8000/api   (D11, même WiFi ou hotspot)
///
/// Changer de cible sans modifier le code :
///   flutter run -d chrome --no-web-resources-cdn --dart-define=API_BASE_URL=http://localhost:8000/api
///   flutter run --dart-define=API_BASE_URL=http://192.168.1.20:8000/api
class ApiConfig {
  ApiConfig._();

  /// URL de base de l'API. Défaut : émulateur Android (cible de vérification Sprint 0).
  static const String baseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'http://10.0.2.2:8000/api',
  );

  /// En-têtes imposés par le contrat d'API (06_CONTRAT_API.md, conventions générales).
  /// Le header Authorization: Bearer < token > sera ajouté par ApiClient au Sprint 1.
  static const Map<String, String> jsonHeaders = <String, String>{
    'Accept': 'application/json',
    'Content-Type': 'application/json',
  };
}
