import 'package:material_ui/material_ui.dart';

import 'config/app_theme.dart';
import 'models/enums.dart';
import 'models/user.dart';
import 'screens/citizen_home_screen.dart';
import 'screens/collector_home_screen.dart';
import 'screens/login_screen.dart';
import 'services/api_client.dart';
import 'services/auth_service.dart';

/// État de connexion. Sert uniquement à décider l'écran initial au démarrage.
/// Ensuite, la navigation est portée par les écrans via Navigator (Sprint 1).
enum AuthState { loading, authenticated, unauthenticated }

void main() {
  // Requis avant tout usage de plugin (flutter_secure_storage) au démarrage.
  WidgetsFlutterBinding.ensureInitialized();
  runApp(const GestionOrduresApp());
}

class GestionOrduresApp extends StatefulWidget {
  const GestionOrduresApp({super.key});

  @override
  State<GestionOrduresApp> createState() => _GestionOrduresAppState();
}

class _GestionOrduresAppState extends State<GestionOrduresApp> {
  AuthState _authState = AuthState.loading;
  User? _currentUser;

  @override
  void initState() {
    super.initState();
    _bootstrap();
  }

  /// Restaure la session une seule fois, puis fige l'écran initial.
  /// Après ce setState, plus aucun setState ici : les écrans naviguent seuls.
  Future<void> _bootstrap() async {
    final User? user = await _restoreSession();
    if (!mounted) return;
    setState(() {
      _currentUser = user;
      _authState = user == null
          ? AuthState.unauthenticated
          : AuthState.authenticated;
    });
  }

  /// Retourne l'utilisateur connecté, ou null si la session n'est pas restaurable.
  ///
  /// Toute erreur (token expiré, serveur éteint, réseau, CORS) nettoie le token
  /// local et renvoie null : on retombe sur la connexion au lieu de crasher.

  /// Retourne l'utilisateur connecté, ou null si la session n'est pas restaurable.
  ///
  /// Tout est enveloppé : hasToken() comme me() peuvent échouer si le stockage
  /// sécurisé est indisponible. Aucun cas ne doit faire échouer le démarrage.
  ///
  Future<User?> _restoreSession() async {
    try {
      if (!await AuthService.instance.hasToken()) return null;

      final user = await AuthService.instance.me();

      // Le gestionnaire pilote via le dashboard Blade : pas d'accès mobile.
      if (user.role == RoleUtilisateur.gestionnaire) {
        await ApiClient.instance.clearToken();
        return null;
      }
      return user;
    } catch (_) {
      await ApiClient.instance.clearToken();
      return null;
    }
  }

  /// Écran initial selon l'état de connexion.
  Widget _home() {
    switch (_authState) {
      case AuthState.loading:
        return const _SplashScreen();
      case AuthState.unauthenticated:
        return const LoginScreen();
      case AuthState.authenticated:
        // _currentUser est non nul dès que _authState == authenticated.
        return _currentUser!.role == RoleUtilisateur.collecteur
            ? const CollectorHomeScreen()
            : const CitizenHomeScreen();
    }
  }

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Gestion des ordures',
      debugShowCheckedModeBanner: false,
      theme: AppTheme.light,
      themeMode: ThemeMode.light, // thème clair uniquement au MVP (§3.6)
      home: _home(),
    );
  }
}

/// Écran d'attente minimaliste pendant la restauration de session.
class _SplashScreen extends StatelessWidget {
  const _SplashScreen();

  @override
  Widget build(BuildContext context) {
    return const Scaffold(body: Center(child: CircularProgressIndicator()));
  }
}
