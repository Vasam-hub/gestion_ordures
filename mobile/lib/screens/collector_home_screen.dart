import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../config/app_tokens.dart';
import '../models/enums.dart';
import '../models/signalement.dart';
import '../services/api_client.dart';
import '../services/auth_service.dart';
import '../services/signalement_service.dart';
import '../widgets/carte_signalement.dart';
import 'login_screen.dart';
import 'tournee_suggestion_screen.dart';

/// Écran collecteur (Sprint 2 : US-04, US-05, US-06, US-10, US-23 ;
/// Sprint 3 : accès à US-28).
///
/// Liste les signalements des zones affectées au collecteur. Le périmètre est
/// filtré côté serveur (RM-06) : aucun zone_id n'est envoyé. Tri par ancienneté
/// via sort=created_at_asc (US-10, 06_CONTRAT_API).
///
/// Design System : un seul bouton primaire par carte (P3), badge de statut
/// couleur + icône + libellé (P4), états chargement / erreur / vide / contenu
/// (P7), cibles ≥ 44 px (P8). Navigation de déconnexion conforme à D20.
class CollectorHomeScreen extends StatefulWidget {
  const CollectorHomeScreen({
    super.key,
    this.signalementService,
    this.authService,
    this.mapLauncher,
  });

  /// Injection optionnelle, réservée aux tests widget. En production ces
  /// paramètres sont null et l'écran utilise les singletons. Les appels
  /// `const CollectorHomeScreen()` existants restent valides.
  final SignalementService? signalementService;
  final AuthService? authService;

  /// Ouverture de cartes injectable (US-23). En production null : l'écran
  /// appelle url_launcher. En test, un faux évite le canal plateforme.
  final Future<bool> Function(double latitude, double longitude)? mapLauncher;

  @override
  State<CollectorHomeScreen> createState() => _CollectorHomeScreenState();
}

class _CollectorHomeScreenState extends State<CollectorHomeScreen> {
  late final SignalementService _signalementService =
      widget.signalementService ?? SignalementService.instance;
  late final AuthService _authService =
      widget.authService ?? AuthService.instance;

  List<Signalement> _signalements = [];

  // true dès le départ : le chargement est lancé dans initState sans
  // setState pendant initState.
  bool _isLoading = true;
  bool _isRefreshing = false;
  String? _errorMessage;

  /// Identifiant du signalement dont le PATCH est en cours. Une seule action
  /// à la fois : les autres boutons sont désactivés pendant l'appel.
  int? _actionInProgressId;

  @override
  void initState() {
    super.initState();
    // showSpinner false : _isLoading vaut déjà true, pas de setState ici.
    _loadSignalements(showSpinner: false);
  }

  /// Charge ou recharge la liste.
  ///
  /// [clearError] à false lors d'une resynchronisation déclenchée après une
  /// erreur : le message d'erreur doit rester visible, sinon l'utilisateur ne
  /// comprend pas pourquoi son action a échoué.
  Future<void> _loadSignalements({
    bool showSpinner = true,
    bool clearError = true,
  }) async {
    if (showSpinner) {
      setState(() {
        _isRefreshing = true;
      });
    }

    try {
      final signalements = await _signalementService.listMine(
        sort: 'created_at_asc',
      );
      if (!mounted) return;
      setState(() {
        _signalements = signalements;
        _isLoading = false;
        _isRefreshing = false;
        if (clearError) _errorMessage = null;
      });
    } on AuthException {
      // ApiClient a déjà effacé le token : on renvoie vers la connexion (D20).
      await _redirectToLogin();
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _isLoading = false;
        _isRefreshing = false;
        _errorMessage = 'Impossible de charger les signalements. Vérifiez que le serveur est démarré, puis actualisez.';
      });
    }
  }

  /// Statut cible d'une transition, ou null si le signalement est terminal.
  StatutSignalement? _statutCible(StatutSignalement statut) {
    return switch (statut) {
      StatutSignalement.enAttente => StatutSignalement.enCours,
      StatutSignalement.enCours => StatutSignalement.collecte,
      StatutSignalement.collecte => null,
    };
  }

  /// Libellé du bouton d'action, ou null si aucune action n'est possible.
  String? _actionLabel(StatutSignalement statut) {
    return switch (statut) {
      StatutSignalement.enAttente => 'Prendre en charge',
      StatutSignalement.enCours => 'Valider la collecte',
      StatutSignalement.collecte => null,
    };
  }

  Future<void> _changerStatut(Signalement signalement) async {
    final cible = _statutCible(signalement.statut);
    if (cible == null || _actionInProgressId != null) return;

    setState(() {
      _actionInProgressId = signalement.id;
      _errorMessage = null;
    });

    try {
      final updated = await _signalementService.updateStatut(
        signalement.id,
        cible,
      );
      if (!mounted) return;
      setState(() {
        final index = _signalements.indexWhere((s) => s.id == updated.id);
        if (index != -1) {
          _signalements[index] = updated;
        }
        _actionInProgressId = null;
      });
    } on AuthException {
      await _redirectToLogin();
    } on ValidationException catch (e) {
      if (!mounted) return;
      setState(() {
        _actionInProgressId = null;
        _errorMessage = e.globalMessage;
      });
      // Transition refusée : l'état a pu changer côté serveur (un autre
      // collecteur est passé avant). On resynchronise sans effacer le message.
      await _loadSignalements(showSpinner: false, clearError: false);
    } on ForbiddenException {
      if (!mounted) return;
      setState(() {
        _actionInProgressId = null;
        _errorMessage = "Vous n'êtes pas affecté à la zone de ce signalement.";
      });
    } on NotFoundException {
      if (!mounted) return;
      setState(() {
        _actionInProgressId = null;
        _errorMessage =
            "Ce signalement n'existe plus. La liste a été actualisée.";
      });
      await _loadSignalements(showSpinner: false, clearError: false);
    } on GenericException {
      if (!mounted) return;
      setState(() {
        _actionInProgressId = null;
        _errorMessage = 'Une erreur est survenue. Veuillez réessayer.';
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _actionInProgressId = null;
        _errorMessage = 'Impossible de joindre le serveur. Vérifiez votre connexion, puis réessayez.';
      });
    }
  }

  /// US-23 : ouvre l'application de cartes sur le point du signalement.
  ///
  /// URL HTTPS plutôt que le schéma geo: : elle fonctionne sur Android et sur
  /// Chrome, ce qui permet l'itération visuelle (D19). Pas de canLaunchUrl :
  /// elle exigerait des entrées queries dans AndroidManifest.xml.
  Future<void> _ouvrirDansMaps(Signalement signalement) async {
    final latitude = signalement.latitude;
    final longitude = signalement.longitude;
    if (latitude == null || longitude == null) return;

    setState(() {
      _errorMessage = null;
    });

    try {
      final launcher = widget.mapLauncher;
      final opened = launcher != null
          ? await launcher(latitude, longitude)
          : await launchUrl(
              Uri.https('www.google.com', '/maps/search/', {
                'api': '1',
                'query': '$latitude,$longitude',
              }),
              mode: LaunchMode.externalApplication,
            );

      if (!mounted) return;
      if (!opened) {
        setState(() {
          _errorMessage =
              "Impossible d'ouvrir l'application de cartes sur cet appareil.";
        });
      }
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _errorMessage =
            "Impossible d'ouvrir l'application de cartes sur cet appareil.";
      });
    }
  }

  /// Accès à l'itinéraire suggéré (US-28). Navigation empilée : le bouton back
  /// de l'AppBar ramène sur la liste des signalements. Ce n'est pas une
  /// transition d'authentification, donc D20 ne s'applique pas ici.
  void _ouvrirItineraire() {
    Navigator.push(
      context,
      MaterialPageRoute(builder: (_) => const TourneeSuggestionScreen()),
    );
  }

  Future<void> _logout() async {
    await _authService.logout();
    await _redirectToLogin();
  }

  /// Transition d'authentification : la pile est vidée (D20).
  Future<void> _redirectToLogin() async {
    if (!mounted) return;
    Navigator.pushAndRemoveUntil(
      context,
      MaterialPageRoute(builder: (_) => const LoginScreen()),
      (route) => false,
    );
  }

  Widget _buildContenu() {
    final theme = Theme.of(context);

    if (_isLoading) {
      return const Padding(
        padding: EdgeInsets.all(AppTokens.space5),
        child: Center(child: CircularProgressIndicator()),
      );
    }

    if (_signalements.isEmpty) {
      return Padding(
        padding: const EdgeInsets.all(AppTokens.space5),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Icon(
              Icons.inbox,
              size: AppTokens.iconLg,
              color: AppTokens.textMuted,
            ),
            const SizedBox(height: AppTokens.space3),
            Text(
              "Aucun signalement dans vos zones pour l'instant.",
              style: theme.textTheme.bodyMedium,
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: AppTokens.space2),
            Text(
              'Les signalements des zones qui vous sont affectées apparaîtront ici.',
              style: theme.textTheme.bodySmall?.copyWith(
                color: AppTokens.textMuted,
              ),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: AppTokens.space4),
            // Secondaire : le primaire reste réservé aux cartes (P3).
            OutlinedButton(
              onPressed: _isRefreshing ? null : () => _loadSignalements(),
              child: const Text('Actualiser'),
            ),
          ],
        ),
      );
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: _signalements.map((signalement) {
        final busy = _actionInProgressId != null;
        return CarteSignalement(
          signalement: signalement,
          actionLabel: _actionLabel(signalement.statut),
          onAction: busy ? null : () => _changerStatut(signalement),
          isActionLoading: _actionInProgressId == signalement.id,
          onOpenMaps: () => _ouvrirDansMaps(signalement),
        );
      }).toList(),
    );
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Espace collecteur'),
        actions: [
          // Icône de navigation, pas une action primaire (P3). Cible 48 px
          // par défaut, donc ≥ 44 px (P8). Le tooltip porte le libellé.
          IconButton(
            icon: const Icon(Icons.route),
            onPressed: _ouvrirItineraire,
            tooltip: 'Itinéraire suggéré',
          ),
          IconButton(
            icon: const Icon(Icons.refresh),
            onPressed: _isRefreshing ? null : () => _loadSignalements(),
            tooltip: 'Actualiser',
          ),
          IconButton(
            icon: const Icon(Icons.logout),
            onPressed: _logout,
            tooltip: 'Se déconnecter',
          ),
        ],
      ),
      body: SafeArea(
        // Ancrage en haut : le contenu grandit vers le bas. Largeur plafonnée
        // comme les autres écrans, aucun scroll horizontal.
        child: Align(
          alignment: Alignment.topCenter,
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: AppTokens.formMaxWidth),
            child: SingleChildScrollView(
              padding: const EdgeInsets.all(AppTokens.space4),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(
                    'Signalements à ramasser',
                    style: theme.textTheme.titleLarge,
                  ),
                  const SizedBox(height: AppTokens.space2),
                  Text(
                    'Du plus ancien au plus récent.',
                    style: theme.textTheme.bodySmall?.copyWith(
                      color: AppTokens.textMuted,
                    ),
                  ),
                  const SizedBox(height: AppTokens.space4),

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

                  _buildContenu(),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}
