import 'package:material_ui/material_ui.dart';

import '../config/app_tokens.dart';

/// Écran de connexion — Sprint 0 : rendu STATIQUE.
/// Aucun appel API, aucune logique d'authentification (ce sera le Sprint 1).
/// Source : Sprint 0 tâche 7 ; 12_DESIGN_SYSTEM.md §5.3, P1, P3, P8.
/// Aucune couleur en dur ici : tout passe par le thème et les tokens (§9.2).
class LoginScreen extends StatelessWidget {
  const LoginScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final ThemeData theme = Theme.of(context);

    return Scaffold(
      appBar: AppBar(title: const Text('Gestion des ordures')),
      body: SafeArea(
        child: Center(
          child: ConstrainedBox(
            // Largeur max du formulaire sur tablette (§3.2, §6).
            constraints: const BoxConstraints(maxWidth: AppTokens.formMaxWidth),
            child: SingleChildScrollView(
              // Marge de page mobile 16 (§3.1). Scroll : clavier + textScaler (§5.4).
              padding: const EdgeInsets.all(AppTokens.space4),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text('Connexion', style: theme.textTheme.headlineMedium),
                  const SizedBox(height: AppTokens.space5),
                  TextFormField(
                    keyboardType: TextInputType.emailAddress,
                    autofillHints: const [AutofillHints.email],
                    textInputAction: TextInputAction.next,
                    decoration: const InputDecoration(
                      labelText: 'Adresse email', // label toujours présent (P8)
                      hintText: 'vous@exemple.com', // exemple, pas étiquette
                    ),
                  ),
                  const SizedBox(height: AppTokens.space3),
                  TextFormField(
                    obscureText: true,
                    autofillHints: const [AutofillHints.password],
                    textInputAction: TextInputAction.done,
                    decoration: const InputDecoration(
                      labelText: 'Mot de passe',
                    ),
                  ),
                  const SizedBox(height: AppTokens.space5),
                  FilledButton(
                    // Sprint 1 : brancher AuthService.login puis navigation par rôle.
                    onPressed: () {},
                    child: const Text('Se connecter'),
                  ),
                  const SizedBox(height: AppTokens.space3),
                  OutlinedButton(
                    // Sprint 1 : navigation vers RegisterScreen.
                    onPressed: () {},
                    child: const Text('Créer un compte'),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}
