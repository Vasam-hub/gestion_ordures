import 'package:mobile/models/enums.dart';
import 'package:mobile/models/itineraire.dart';
import 'package:mobile/models/signalement.dart';
import 'package:mobile/models/user.dart';
import 'package:mobile/models/zone.dart';
import 'package:mobile/services/api_client.dart';
import 'package:mobile/services/auth_service.dart';
import 'package:mobile/services/signalement_service.dart';
import 'package:mobile/services/tournee_service.dart';
import 'package:mobile/services/zone_service.dart';

/// Faux service de signalements pour les tests widget.
///
/// Aucun réseau, aucun plugin : les réponses sont en mémoire. Les méthodes non
/// utilisées par l'écran testé lèvent [UnimplementedError] pour qu'un appel
/// imprévu échoue bruyamment au lieu de passer silencieusement.
class FakeSignalementService implements SignalementService {
  FakeSignalementService({
    List<Signalement> signalements = const [],
    this.listError,
    this.updateError,
    this.createError,
    this.created,
  }) : _signalements = List.of(signalements);

  final List<Signalement> _signalements;

  /// Exceptions levées à la demande, pour tester les chemins d'erreur.
  final Object? listError;
  final Object? updateError;
  final Object? createError;

  /// Signalement renvoyé par [create]. Si null, il est construit à partir des
  /// arguments reçus.
  final Signalement? created;

  /// Dernier tri reçu par [listMine], pour vérifier US-10.
  String? lastSort;

  /// Couples (id, statut) reçus par [updateStatut], dans l'ordre des appels.
  final List<(int, StatutSignalement)> updateCalls = [];

  /// Identifiants de zone reçus par [create], dans l'ordre des appels.
  final List<int> createCalls = [];

  @override
  Future<List<Signalement>> listMine({String? statut, String? sort}) async {
    lastSort = sort;
    if (listError != null) throw listError!;
    return List.of(_signalements);
  }

  @override
  Future<Signalement> updateStatut(int id, StatutSignalement statut) async {
    updateCalls.add((id, statut));
    if (updateError != null) throw updateError!;

    final index = _signalements.indexWhere((s) => s.id == id);
    if (index == -1) throw NotFoundException('Signalement introuvable.');

    final ancien = _signalements[index];
    final misAJour = Signalement(
      id: ancien.id,
      zoneId: ancien.zoneId,
      zoneNom: ancien.zoneNom,
      citoyenId: ancien.citoyenId,
      citoyenNom: ancien.citoyenNom,
      description: ancien.description,
      statut: statut,
      latitude: ancien.latitude,
      longitude: ancien.longitude,
      // Le serveur renseigne ces champs au passage à collecte (RM-11).
      collectePar: statut == StatutSignalement.collecte
          ? 99
          : ancien.collectePar,
      collecteAt: statut == StatutSignalement.collecte
          ? DateTime.now()
          : ancien.collecteAt,
      createdAt: ancien.createdAt,
      updatedAt: DateTime.now(),
    );
    _signalements[index] = misAJour;
    return misAJour;
  }

  @override
  Future<Signalement> create({
    required int zoneId,
    String? description,
    double? latitude,
    double? longitude,
    int? poubelleId,
  }) async {
    createCalls.add(zoneId);
    if (createError != null) throw createError!;

    final now = DateTime.now();
    final nouveau =
        created ??
        Signalement(
          id: 900 + createCalls.length,
          zoneId: zoneId,
          zoneNom: 'Zone A',
          citoyenId: 2,
          citoyenNom: 'Citoyen Test',
          description: description,
          statut: StatutSignalement.enAttente,
          latitude: latitude,
          longitude: longitude,
          createdAt: now,
          updatedAt: now,
        );
    _signalements.insert(0, nouveau);
    return nouveau;
  }

  @override
  Future<Signalement> get(int id) =>
      throw UnimplementedError('get non utilisé par ces écrans');
}

/// Faux service d'authentification. [logout] compte les appels, les autres
/// opérations renvoient l'utilisateur fourni ou lèvent l'erreur demandée.
class FakeAuthService implements AuthService {
  FakeAuthService({this.user, this.loginError, this.registerError});

  final User? user;
  final Object? loginError;
  final Object? registerError;

  int logoutCalls = 0;
  int loginCalls = 0;
  int registerCalls = 0;

  @override
  Future<User> login({required String email, required String password}) async {
    loginCalls++;
    if (loginError != null) throw loginError!;
    return user!;
  }

  @override
  Future<User> register({
    required String name,
    required String email,
    required String password,
    required String passwordConfirmation,
  }) async {
    registerCalls++;
    if (registerError != null) throw registerError!;
    return user!;
  }

  @override
  Future<void> logout() async {
    logoutCalls++;
  }

  @override
  Future<User> me() async => user!;

  @override
  Future<bool> hasToken() async => user != null;
}

/// Faux service de zones.
class FakeZoneService implements ZoneService {
  FakeZoneService({List<Zone> zones = const [], this.listError})
    : _zones = List.of(zones);

  final List<Zone> _zones;
  final Object? listError;

  int listCalls = 0;

  @override
  Future<List<Zone>> list() async {
    listCalls++;
    if (listError != null) throw listError!;
    return List.of(_zones);
  }
}

/// Faux service d'itinéraire (US-28).
///
/// Option A : l'algorithme vit côté serveur. Ce faux renvoie un ordre de visite
/// déjà calculé, ce qui permet de tester le rendu sans réseau et sans réécrire
/// l'algorithme dans les tests.
class FakeTourneeService implements TourneeService {
  FakeTourneeService({this.itineraire, this.error});

  /// Itinéraire renvoyé par [suggestion]. Requis si [error] est null.
  final Itineraire? itineraire;

  /// Exception levée à la demande (403, 404, 422, réseau).
  final Object? error;

  /// Identifiants de zone reçus par [suggestion], dans l'ordre des appels.
  final List<int> suggestionCalls = [];

  @override
  Future<Itineraire> suggestion(int zoneId) async {
    suggestionCalls.add(zoneId);
    if (error != null) throw error!;
    return itineraire!;
  }
}
