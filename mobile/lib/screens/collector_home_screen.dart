import 'package:material_ui/material_ui.dart';

import '../config/app_tokens.dart';
import '../services/auth_service.dart';
import 'login_screen.dart';

/// Écran "À venir" pour le collecteur au Sprint 1.
///
/// Le collecteur peut se connecter (le rôle est géré par LoginScreen), mais
/// son espace complet (liste des signalements de ses zones, prise en charge,
/// validation de collecte) arrive au Sprint 2. Cet écran affiche un message
/// clair et propose la déconnexion.
///
/// Respecte le Design System : pas de bouton primaire (P3), aucun élément bleu,
/// cibles ≥ 44 px (P8).
class CollectorHomeScreen extends StatelessWidget {
  const CollectorHomeScreen({super.key});

  Future<void> _logout(BuildContext context) async {
    await AuthService.instance.logout();
    if (!context.mounted) return;
    Navigator.pushAndRemoveUntil(
      context,
      MaterialPageRoute(builder: (_) => const LoginScreen()),
      (route) => false,
    );
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return Scaffold(
      appBar: AppBar(title: const Text('Espace collecteur')),
      body: SafeArea(
        child: Center(
          child: Padding(
            padding: const EdgeInsets.all(AppTokens.space4),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Icon(
                  Icons.construction,
                  size: AppTokens.iconLg,
                  color: AppTokens.textMuted,
                ),
                const SizedBox(height: AppTokens.space4),
                Text(
                  'Fonctionnalité à venir',
                  style: theme.textTheme.headlineMedium,
                  textAlign: TextAlign.center,
                ),
                const SizedBox(height: AppTokens.space3),
                Text(
                  "L'espace collecteur sera disponible au Sprint 2.",
                  style: theme.textTheme.bodyMedium,
                  textAlign: TextAlign.center,
                ),
                const SizedBox(height: AppTokens.space6),
                OutlinedButton(
                  onPressed: () => _logout(context),
                  child: const Text('Se déconnecter'),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
