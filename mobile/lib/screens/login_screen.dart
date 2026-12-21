import 'package:material_ui/material_ui.dart';

import '../config/app_tokens.dart';
import '../models/enums.dart';
import '../services/api_client.dart';
import '../services/auth_service.dart';
import 'citizen_home_screen.dart';
import 'collector_home_screen.dart';
import 'register_screen.dart';

/// Écran de connexion (Sprint 1, US-01).
///
/// 401 → message générique (RM-23). 422 → erreurs par champ.
/// Le gestionnaire n'a pas accès au mobile : son token est effacé.
/// Design System : un seul primaire (P3), cibles ≥ 44 px (P8), labels au-dessus (P8).
class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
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

  Future<void> _submit() async {
    if (_isLoading) return;

    setState(() {
      _isLoading = true;
      _errorMessage = null;
      _fieldErrors = {};
    });

    try {
      final user = await AuthService.instance.login(
        email: _emailController.text.trim(),
        password: _passwordController.text,
      );
      if (!mounted) return;

      if (user.role == RoleUtilisateur.citoyen) {
        Navigator.pushAndRemoveUntil(
          context,
          MaterialPageRoute(builder: (_) => const CitizenHomeScreen()),
          (route) => false,
        );
      } else if (user.role == RoleUtilisateur.collecteur) {
        Navigator.pushAndRemoveUntil(
          context,
          MaterialPageRoute(builder: (_) => const CollectorHomeScreen()),
          (route) => false,
        );
      } else {
        // Gestionnaire : pas d'accès mobile (dashboard Blade). On efface le
        // token stocké par login pour ne pas laisser une session valide
        // pour un rôle qui n'utilise pas l'application.
        await ApiClient.instance.clearToken();
        if (!mounted) return;
        setState(() {
          _errorMessage = "Ce compte n'a pas accès à l'application mobile.";
        });
      }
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
      // Filet : serveur éteint, CORS bloquant, réponse inattendue.
      // Sans ce catch, l'exception remonte et l'écran devient rouge.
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
