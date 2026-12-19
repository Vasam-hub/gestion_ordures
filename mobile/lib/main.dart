import 'package:material_ui/material_ui.dart';

import 'config/app_theme.dart';
import 'screens/login_screen.dart';

/// Point d'entrée — Sprint 0 : affiche l'écran de login statique.
/// La gestion de l'état de connexion et la navigation par rôle arrivent au Sprint 1
/// (07_ARCHITECTURE.md, 08_UML.md diagramme 9).
void main() {
  runApp(const GestionOrduresApp());
}

class GestionOrduresApp extends StatelessWidget {
  const GestionOrduresApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Gestion des ordures',
      debugShowCheckedModeBanner: false,
      theme: AppTheme.light,
      themeMode: ThemeMode.light, // thème clair uniquement au MVP (§3.6)
      home: const LoginScreen(),
    );
  }
}
