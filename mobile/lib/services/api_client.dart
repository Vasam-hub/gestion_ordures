import 'dart:async';
import 'dart:convert';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;

import '../config/api_config.dart';

/// Client HTTP centralisé pour l'API Laravel.
///
/// Couche pure : aucun import Material, aucune logique d'interface.
/// Responsabilités : transport, en-têtes, token, traduction des codes HTTP
/// et des pannes techniques en exceptions typées.
class ApiClient {
  ApiClient._();

  static final ApiClient _instance = ApiClient._();
  static ApiClient get instance => _instance;

  /// Clé unique du token dans le stockage sécurisé (source de vérité).
  static const String tokenKey = 'auth_token';

  final http.Client _client = http.Client();
  final FlutterSecureStorage _storage = const FlutterSecureStorage();

  String get baseUrl => ApiConfig.baseUrl;

  // ── Token ────────────────────────────────────────────────────────────────

  Future<void> saveToken(String token) async {
    try {
      await _storage.write(key: tokenKey, value: token);
    } catch (_) {
      throw GenericException(
        'Impossible de mémoriser la session sur cet appareil.',
      );
    }
  }

  Future<void> clearToken() async {
    try {
      await _storage.delete(key: tokenKey);
    } catch (_) {
      // Stockage indisponible : rien à effacer localement. On ne bloque pas
      // la déconnexion pour autant.
    }
  }

  // ── En-têtes ─────────────────────────────────────────────────────────────

  Future<Map<String, String>> _getHeaders() async {
    final headers = Map<String, String>.from(ApiConfig.jsonHeaders);
    try {
      final token = await _storage.read(key: tokenKey);
      if (token != null && token.isNotEmpty) {
        headers['Authorization'] = 'Bearer $token';
      }
    } catch (_) {
      // Stockage illisible : on envoie sans token. L'API répondra 401 sur un
      // endpoint protégé, ce qui produira une AuthException exploitable.
    }
    return headers;
  }

  // ── Traduction des pannes techniques ─────────────────────────────────────

  /// Enveloppe toute requête : les pannes réseau deviennent GenericException.
  /// Les exceptions métier levées par _handleResponse traversent intactes.
  ///
  /// Pas d'import dart:io : il casserait la compilation web (D19). package:http
  /// convertit déjà les SocketException mobiles en ClientException, et les
  /// échecs réseau du navigateur remontent aussi en ClientException.
  ///
  Future<dynamic> _guarded(Future<dynamic> Function() action) async {
    try {
      return await action();
    } on http.ClientException {
      throw GenericException(
        "Impossible de joindre le serveur. Vérifiez qu'il est démarré et joignable.",
      );
    } on TimeoutException {
      throw GenericException(
        'Le serveur ne répond pas. Réessayez dans un instant.',
      );
    } on FormatException {
      throw GenericException('La réponse du serveur est illisible.');
    }
  }

  // ── Codes HTTP ───────────────────────────────────────────────────────────

  Future<dynamic> _handleResponse(http.Response response) async {
    if (response.statusCode >= 200 && response.statusCode < 300) {
      if (response.body.isEmpty) return null; // 204 No Content
      return jsonDecode(response.body);
    }

    switch (response.statusCode) {
      case 401:
        // Sprint 1 : un 401 déclenche la déconnexion locale puis lève l'exception.
        await clearToken();
        throw AuthException('Session expirée ou identifiants incorrects.');
      case 403:
        throw ForbiddenException(
          "Vous n'avez pas la permission d'effectuer cette action.",
        );
      case 404:
        throw NotFoundException('La ressource demandée est introuvable.');
      case 422:
        final decoded = jsonDecode(response.body);
        final errors = decoded is Map
            ? (decoded['errors'] ??
                  decoded['message'] ??
                  'Erreur de validation.')
            : 'Erreur de validation.';
        throw ValidationException(errors);
      default:
        throw GenericException(
          'Une erreur inattendue est survenue (code ${response.statusCode}).',
        );
    }
  }

  // ── Méthodes publiques ───────────────────────────────────────────────────

  Future<dynamic> get(String path, {Map<String, String>? query}) {
    return _guarded(() async {
      final uri = Uri.parse('$baseUrl$path').replace(queryParameters: query);
      final headers = await _getHeaders();
      final response = await _client.get(uri, headers: headers);
      return _handleResponse(response);
    });
  }

  Future<dynamic> post(String path, {Map<String, dynamic>? body}) {
    return _guarded(() async {
      final uri = Uri.parse('$baseUrl$path');
      final headers = await _getHeaders();
      final response = await _client.post(
        uri,
        headers: headers,
        body: body != null ? jsonEncode(body) : null,
      );
      return _handleResponse(response);
    });
  }

  Future<dynamic> patch(String path, {Map<String, dynamic>? body}) {
    return _guarded(() async {
      final uri = Uri.parse('$baseUrl$path');
      final headers = await _getHeaders();
      final response = await _client.patch(
        uri,
        headers: headers,
        body: body != null ? jsonEncode(body) : null,
      );
      return _handleResponse(response);
    });
  }

  Future<dynamic> delete(String path) {
    return _guarded(() async {
      final uri = Uri.parse('$baseUrl$path');
      final headers = await _getHeaders();
      final response = await _client.delete(uri, headers: headers);
      return _handleResponse(response);
    });
  }
}

// ============================================================================
// Exceptions typées
// ============================================================================

class AuthException implements Exception {
  final String message;
  AuthException(this.message);
  @override
  String toString() => 'AuthException: $message';
}

class ForbiddenException implements Exception {
  final String message;
  ForbiddenException(this.message);
  @override
  String toString() => 'ForbiddenException: $message';
}

class NotFoundException implements Exception {
  final String message;
  NotFoundException(this.message);
  @override
  String toString() => 'NotFoundException: $message';
}

class ValidationException implements Exception {
  final dynamic errors;
  ValidationException(this.errors);

  /// Erreurs par champ au format Laravel : {champ: [messages]}.
  /// Tolère aussi {champ: "message"} pour rester robuste.
  Map<String, String> get fieldErrors {
    final result = <String, String>{};
    final raw = errors;
    if (raw is Map) {
      raw.forEach((key, value) {
        if (value is List && value.isNotEmpty) {
          result[key.toString()] = value.first.toString();
        } else if (value is String) {
          result[key.toString()] = value;
        }
      });
    }
    return result;
  }

  /// Message global quand aucune erreur par champ n'est exploitable.
  String get globalMessage {
    final raw = errors;
    if (raw is String && raw.isNotEmpty) return raw;
    return 'Certaines valeurs sont invalides. Vérifiez le formulaire.';
  }

  @override
  String toString() => 'ValidationException: $errors';
}

class GenericException implements Exception {
  final String message;
  GenericException(this.message);
  @override
  String toString() => 'GenericException: $message';
}
