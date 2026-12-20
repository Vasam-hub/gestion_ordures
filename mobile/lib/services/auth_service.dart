import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import 'api_client.dart';
import '../models/user.dart';

/// Service d'authentification.
///
/// Gère le cycle de vie du token (stockage après login/register, effacement
/// après logout) et expose les opérations d'auth au reste de l'app.
///
/// Couche pure : aucun import Material.
class AuthService {
  AuthService._();

  static final AuthService _instance = AuthService._();
  static AuthService get instance => _instance;

  final ApiClient _client = ApiClient.instance;
  final FlutterSecureStorage _storage = const FlutterSecureStorage();

  /// Inscription d'un nouveau citoyen.
  ///
  /// Le rôle citoyen est assigné côté backend (RM-22 : le champ role dans le
  /// body est ignoré). En succès, le token est stocké et l'utilisateur est
  /// considéré comme connecté (auto-login, US-01).
  ///
  /// Lève [ValidationException] (422) si l'email est déjà utilisé ou si les
  /// mots de passe ne correspondent pas.
  Future<User> register({
    required String name,
    required String email,
    required String password,
    required String passwordConfirmation,
  }) async {
    final response = await _client.post(
      '/register',
      body: {
        'name': name,
        'email': email,
        'password': password,
        'password_confirmation': passwordConfirmation,
      },
    );

    final data = response['data'] as Map<String, dynamic>;
    final token = data['token'] as String;
    final userJson = data['user'] as Map<String, dynamic>;

    await _client.saveToken(token);
    return User.fromJson(userJson);
  }

  /// Connexion d'un utilisateur existant.
  ///
  /// Lève [AuthException] (401) si les identifiants sont incorrects ou si le
  /// compte est inactif (RM-23). Le message est générique pour ne pas révéler
  /// si c'est l'email ou le mot de passe qui est en cause.
  Future<User> login({required String email, required String password}) async {
    final response = await _client.post(
      '/login',
      body: {'email': email, 'password': password},
    );

    final data = response['data'] as Map<String, dynamic>;
    final token = data['token'] as String;
    final userJson = data['user'] as Map<String, dynamic>;

    await _client.saveToken(token);
    return User.fromJson(userJson);
  }

  /// Déconnexion. Révoque le token côté serveur puis efface le token local.
  ///
  /// Si le token est déjà invalide (401 serveur), on efface quand même le
  /// token local pour ne pas bloquer l'utilisateur sur un état incohérent.
  Future<void> logout() async {
    try {
      await _client.post('/logout');
    } on AuthException {
      // Token déjà invalide côté serveur : on continue pour nettoyer l'état local.
    } finally {
      await _client.clearToken();
    }
  }

  /// Récupère l'utilisateur courant à partir du token stocké.
  ///
  /// GET /api/me renvoie une JsonResource : Laravel enveloppe directement les
  /// champs de l'utilisateur dans "data". Il n'y a pas de sous-clé "user"
  /// (contrairement à /login et /register qui construisent leur envelope).
  Future<User> me() async {
    final response = await _client.get('/me');
    final userJson = response['data'] as Map<String, dynamic>;
    return User.fromJson(userJson);
  }

  /// Indique si un token est présent localement.
  ///
  /// Ne présume pas de sa validité côté serveur : seul [me] le confirme.
  /// Retourne false si le stockage est illisible (test widget, appareil restreint).
  Future<bool> hasToken() async {
    try {
      final token = await _storage.read(key: ApiClient.tokenKey);
      return token != null && token.isNotEmpty;
    } catch (_) {
      return false;
    }
  }
}
