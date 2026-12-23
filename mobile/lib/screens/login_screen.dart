import 'package:material_ui/material_ui.dart';

import '../config/app_tokens.dart';
import '../models/enums.dart';
import '../services/api_client.dart';
import '../services/auth_service.dart';
import 'citizen_home_screen.dart';
import 'collector_home_screen.dart';
import 'register_screen.dart';

/// Écran de connexion (US-01).
///
/// 401 → message générique (RM-23). 422 → erreurs par champ. Le gestionnaire
/// n'a pas accès au mobile : son token est effacé.
/// Design System : un seul primaire (P3), cibles ≥ 44 px (P8), labels au-dessus.
/// Transitions d'authentification conformes à D20.
class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key, this.authService, this.home});

  /// Injection optionnelle, réservée aux tests widget. En production null :
  /// l'écran utilise le singleton.
  final AuthService? authService;

  /// Écran d'accueil de substitution, réservé aux tests. En production null :
  /// l'accueil est choisi selon le rôle.
  final Widget? home;

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  late final AuthService _authService =
      widget.authService ?? AuthService.instance;

  final _emailController = TextEditingController();
  final _passwordController = TextEditingController();

  bool _isLoading = false;
  String? _errorMessage;
  Map<String, String> _fieldErrors = {};

  @override
  void dispose() {
    _emailController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  /// Accueil selon le rôle, ou écran témoin injecté par un test.
  Widget _homeFor(RoleUtilisateur role) {
    if (widget.home != null) return widget.home!;
    return role == RoleUtilisateur.collecteur
        ? const CollectorHomeScreen()
        : const CitizenHomeScreen();
  }

  Future<void> _submit() async {
    if (_isLoading) return;

    setState(() {
      _isLoading = true;
      _errorMessage = null;
      _fieldErrors = {};
    });

    try {
      final user = await _authService.login(
        email: _emailController.text.trim(),
        password: _passwordController.text,
      );
      if (!mounted) return;

      if (user.role == RoleUtilisateur.gestionnaire) {
        // Le gestionnaire pilote via le dashboard Blade. On efface le token
        // stocké par login pour ne pas laisser une session valide pour un rôle
        // qui n'utilise pas l'application.
        await ApiClient.instance.clearToken();
        if (!mounted) return;
        setState(() {
          _errorMessage = "Ce compte n'a pas accès à l'application mobile.";
        });
        return;
      }

      // D20 : la pile est vidée, aucun retour vers l'authentification.
      Navigator.pushAndRemoveUntil(
        context,
        MaterialPageRoute(builder: (_) => _homeFor(user.role)),
        (route) => false,
      );
    } on AuthException {
      if (!mounted) return;
      setState(() {
        _errorMessage = 'Identifiants incorrects ou compte inactif.';
      });
    } on ValidationException catch (e) {
      if (!mounted) return;
      final fields = e.fieldErrors;
      setState(() {
        _fieldErrors = fields;
        _errorMessage = fields.isEmpty ? e.globalMessage : null;
      });
    } on GenericException {
      if (!mounted) return;
      setState(() {
        _errorMessage = 'Une erreur est survenue. Veuillez réessayer.';
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _errorMessage = 'Impossible de joindre le serveur. Vérifiez votre connexion, puis réessayez.';
      });
    } finally {
      if (mounted) {
        setState(() {
          _isLoading = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return Scaffold(
      appBar: AppBar(title: const Text('Connexion')),
      body: SafeArea(
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: AppTokens.formMaxWidth),
            child: SingleChildScrollView(
              padding: const EdgeInsets.all(AppTokens.space4),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text('Connexion', style: theme.textTheme.headlineMedium),
                  const SizedBox(height: AppTokens.space5),

                  if (_errorMessage != null) ...[
                    Container(
                      padding: const EdgeInsets.all(AppTokens.space3),
                      decoration: BoxDecoration(
                        color: AppTokens.feedbackErrorBg,
                        borderRadius: BorderRadius.circular(AppTokens.radiusMd),
                      ),
                      child: Text(
                        _errorMessage!,
                        style: theme.textTheme.bodySmall?.copyWith(
                          color: AppTokens.feedbackErrorText,
                        ),
                      ),
                    ),
                    const SizedBox(height: AppTokens.space3),
                  ],

                  TextFormField(
                    controller: _emailController,
                    keyboardType: TextInputType.emailAddress,
                    autofillHints: const [AutofillHints.email],
                    textInputAction: TextInputAction.next,
                    enabled: !_isLoading,
                    decoration: InputDecoration(
                      labelText: 'Adresse email',
                      hintText: 'vous@exemple.com',
                      errorText: _fieldErrors['email'],
                    ),
                  ),
                  const SizedBox(height: AppTokens.space3),

                  TextFormField(
                    controller: _passwordController,
                    obscureText: true,
                    autofillHints: const [AutofillHints.password],
                    textInputAction: TextInputAction.done,
                    enabled: !_isLoading,
                    onFieldSubmitted: (_) => _submit(),
                    decoration: InputDecoration(
                      labelText: 'Mot de passe',
                      errorText: _fieldErrors['password'],
                    ),
                  ),
                  const SizedBox(height: AppTokens.space5),

                  // Seul élément Bleu Roi de l'écran (P3).
                  FilledButton(
                    onPressed: _isLoading ? null : _submit,
                    child: _isLoading
                        ? const SizedBox(
                            width: AppTokens.iconMd,
                            height: AppTokens.iconMd,
                            child: CircularProgressIndicator(),
                          )
                        : const Text('Se connecter'),
                  ),
                  const SizedBox(height: AppTokens.space3),

                  OutlinedButton(
                    onPressed: _isLoading
                        ? null
                        : () => Navigator.push(
                            context,
                            MaterialPageRoute(
                              builder: (_) => const RegisterScreen(),
                            ),
                          ),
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
