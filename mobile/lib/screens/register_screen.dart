import 'package:material_ui/material_ui.dart';

import '../config/app_tokens.dart';
import '../services/api_client.dart';
import '../services/auth_service.dart';
import 'citizen_home_screen.dart';

/// Écran d'inscription (US-01).
///
/// Auto-login : le token est déjà stocké par AuthService.register, on redirige
/// vers l'accueil citoyen. 422 → erreurs par champ. Transition conforme à D20.
class RegisterScreen extends StatefulWidget {
  const RegisterScreen({super.key, this.authService, this.home});

  /// Injection optionnelle, réservée aux tests widget.
  final AuthService? authService;

  /// Écran d'accueil de substitution, réservé aux tests.
  final Widget? home;

  @override
  State<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends State<RegisterScreen> {
  late final AuthService _authService =
      widget.authService ?? AuthService.instance;

  final _nameController = TextEditingController();
  final _emailController = TextEditingController();
  final _passwordController = TextEditingController();
  final _passwordConfirmationController = TextEditingController();

  bool _isLoading = false;
  String? _errorMessage;
  Map<String, String> _fieldErrors = {};

  @override
  void dispose() {
    _nameController.dispose();
    _emailController.dispose();
    _passwordController.dispose();
    _passwordConfirmationController.dispose();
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
      await _authService.register(
        name: _nameController.text.trim(),
        email: _emailController.text.trim(),
        password: _passwordController.text,
        passwordConfirmation: _passwordConfirmationController.text,
      );
      if (!mounted) return;

      // D20 : l'accueil devient la racine, aucun retour vers login/register.
      Navigator.pushAndRemoveUntil(
        context,
        MaterialPageRoute(
          builder: (_) => widget.home ?? const CitizenHomeScreen(),
        ),
        (route) => false,
      );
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
      appBar: AppBar(title: const Text('Inscription')),
      body: SafeArea(
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: AppTokens.formMaxWidth),
            child: SingleChildScrollView(
              padding: const EdgeInsets.all(AppTokens.space4),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text('Inscription', style: theme.textTheme.headlineMedium),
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
                    controller: _nameController,
                    textCapitalization: TextCapitalization.words,
                    textInputAction: TextInputAction.next,
                    enabled: !_isLoading,
                    decoration: InputDecoration(
                      labelText: 'Nom',
                      errorText: _fieldErrors['name'],
                    ),
                  ),
                  const SizedBox(height: AppTokens.space3),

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
                    autofillHints: const [AutofillHints.newPassword],
                    textInputAction: TextInputAction.next,
                    enabled: !_isLoading,
                    decoration: InputDecoration(
                      labelText: 'Mot de passe',
                      errorText: _fieldErrors['password'],
                    ),
                  ),
                  const SizedBox(height: AppTokens.space3),

                  TextFormField(
                    controller: _passwordConfirmationController,
                    obscureText: true,
                    autofillHints: const [AutofillHints.newPassword],
                    textInputAction: TextInputAction.done,
                    enabled: !_isLoading,
                    onFieldSubmitted: (_) => _submit(),
                    decoration: InputDecoration(
                      labelText: 'Confirmer le mot de passe',
                      errorText: _fieldErrors['password_confirmation'],
                    ),
                  ),
                  const SizedBox(height: AppTokens.space5),

                  FilledButton(
                    onPressed: _isLoading ? null : _submit,
                    child: _isLoading
                        ? const SizedBox(
                            width: AppTokens.iconMd,
                            height: AppTokens.iconMd,
                            child: CircularProgressIndicator(),
                          )
                        : const Text("S'inscrire"),
                  ),
                  const SizedBox(height: AppTokens.space3),

                  OutlinedButton(
                    onPressed: _isLoading ? null : () => Navigator.pop(context),
                    child: const Text('Déjà un compte ? Se connecter'),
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
