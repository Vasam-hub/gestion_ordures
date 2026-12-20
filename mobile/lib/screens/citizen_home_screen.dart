import 'package:material_ui/material_ui.dart';

import '../config/app_tokens.dart';
import '../models/enums.dart';
import '../models/signalement.dart';
import '../models/zone.dart';
import '../services/api_client.dart';
import '../services/auth_service.dart';
import '../services/signalement_service.dart';
import '../services/zone_service.dart';
import 'login_screen.dart';

/// Écran principal du citoyen (Sprint 1, US-02, US-03).
///
/// Formulaire de signalement + liste « Mes signalements ».
/// États chargement / erreur / contenu (P7), badge statut couleur + icône +
/// libellé (P4), un seul primaire (P3), cibles ≥ 44 px (P8).
class CitizenHomeScreen extends StatefulWidget {
  const CitizenHomeScreen({super.key});

  @override
  State<CitizenHomeScreen> createState() => _CitizenHomeScreenState();
}

class _CitizenHomeScreenState extends State<CitizenHomeScreen> {
  final _descriptionController = TextEditingController();

  /// Clé du champ zone : permet de le réinitialiser après un envoi réussi.
  /// `initialValue` ne pilote que la valeur initiale, il ne se met pas à jour
  /// quand l'état change : sans cette clé, le dropdown garderait la zone choisie.
  final _zoneFieldKey = GlobalKey<FormFieldState<Zone>>();

  List<Zone> _zones = [];
  List<Signalement> _signalements = [];
  int? _selectedZoneId;

  // true dès le départ : les chargements sont lancés dans initState, sans
  // setState pendant initState.
  bool _isLoadingZones = true;
  bool _isLoadingSignalements = true;
  bool _isLoadingSubmit = false;

  String? _errorMessage;
  Map<String, String> _fieldErrors = {};

  @override
  void initState() {
    super.initState();
    _loadZones();
    _loadSignalements();
  }

  @override
  void dispose() {
    _descriptionController.dispose();
    super.dispose();
  }

  Future<void> _loadZones() async {
    try {
      final zones = await ZoneService.instance.list();
      if (!mounted) return;
      setState(() {
        _zones = zones;
        _isLoadingZones = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _isLoadingZones = false;
        _errorMessage = 'Impossible de charger les zones. Vérifiez que le serveur est démarré.';
      });
    }
  }

  Future<void> _loadSignalements() async {
    try {
      // Pas de paramètre `sort` : le format exact doit être confirmé dans
      // 06_CONTRAT_API.md avant d'être envoyé (aucune valeur inventée).
      final signalements = await SignalementService.instance.listMine();
      if (!mounted) return;
      setState(() {
        _signalements = signalements;
        _isLoadingSignalements = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _isLoadingSignalements = false;
        _errorMessage =
            'Impossible de charger vos signalements. Vérifiez votre connexion.';
      });
    }
  }

  Future<void> _submitSignalement() async {
    if (_isLoadingSubmit || _selectedZoneId == null) return;

    setState(() {
      _isLoadingSubmit = true;
      _errorMessage = null;
      _fieldErrors = {};
    });

    try {
      final description = _descriptionController.text.trim();
      final signalement = await SignalementService.instance.create(
        zoneId: _selectedZoneId!,
        description: description.isEmpty ? null : description,
      );
      if (!mounted) return;

      setState(() {
        _signalements.insert(0, signalement);
        _descriptionController.clear();
        _selectedZoneId = null;
      });
      // Réinitialise le champ zone à sa valeur initiale (null).
      _zoneFieldKey.currentState?.reset();
    } on ValidationException catch (e) {
      if (!mounted) return;
      final fields = e.fieldErrors;
      setState(() {
        _fieldErrors = fields;
        _errorMessage = fields.isEmpty ? e.globalMessage : null;
      });
    } on ForbiddenException {
      if (!mounted) return;
      setState(() {
        _errorMessage = "Vous n'avez pas la permission de signaler.";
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
          _isLoadingSubmit = false;
        });
      }
    }
  }

  Future<void> _logout() async {
    await AuthService.instance.logout();
    if (!mounted) return;
    Navigator.pushAndRemoveUntil(
      context,
      MaterialPageRoute(builder: (_) => const LoginScreen()),
      (route) => false,
    );
  }

  /// Nom de zone affiché : libellé de l'API si présent, sinon retrouvé dans la
  /// liste chargée, sinon repli explicite (P7 : jamais d'affichage vide).
  String _zoneLabel(Signalement signalement) {
    final nom = signalement.zoneNom;
    if (nom != null && nom.isNotEmpty) return nom;

    final zoneId = signalement.zoneId;
    if (zoneId != null) {
      for (final zone in _zones) {
        if (zone.id == zoneId) return zone.nom;
      }
      return 'Zone $zoneId';
    }
    return 'Zone inconnue';
  }

  String _formatRelativeDate(DateTime date) {
    final diff = DateTime.now().difference(date);
    if (diff.inSeconds < 60) return "à l'instant";
    if (diff.inMinutes < 60) return 'il y a ${diff.inMinutes} min';
    if (diff.inHours < 24) return 'il y a ${diff.inHours} h';
    if (diff.inDays < 30) return 'il y a ${diff.inDays} j';
    return 'il y a ${diff.inDays ~/ 30} mois';
  }

  /// Badge de statut : couleur + icône + libellé (P4). Tokens §2.2, §4.4.
  Widget _buildStatutBadge(StatutSignalement statut) {
    final (bgColor, textColor, icon, label) = switch (statut) {
      StatutSignalement.enAttente => (
        AppTokens.statusEnAttenteBg,
        AppTokens.statusEnAttenteText,
        Icons.hourglass_empty,
        'En attente',
      ),
      StatutSignalement.enCours => (
        AppTokens.statusEnCoursBg,
        AppTokens.statusEnCoursText,
        Icons.pending,
        'En cours',
      ),
      StatutSignalement.collecte => (
        AppTokens.statusCollecteBg,
        AppTokens.statusCollecteText,
        Icons.check_circle,
        'Collecté',
      ),
    };

    return Container(
      padding: const EdgeInsets.symmetric(
        horizontal: AppTokens.space2,
        vertical: AppTokens.space1,
      ),
      decoration: BoxDecoration(
        color: bgColor,
        borderRadius: BorderRadius.circular(AppTokens.radiusSm),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          // Le libellé porte l'information : l'icône est décorative (§2.4).
          // Le libellé texte adjacent porte l'information : icône décorative (§2.4).
          Icon(icon, size: AppTokens.iconSm, color: textColor),
          const SizedBox(width: AppTokens.space1),
          Text(
            label,
            style: TextStyle(
              fontSize: AppTokens.fontSizeXs,
              fontWeight: FontWeight.w500,
              color: textColor,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildSignalementCard(Signalement signalement) {
    final theme = Theme.of(context);

    return Card(
      margin: const EdgeInsets.only(bottom: AppTokens.space3),
      child: Padding(
        padding: const EdgeInsets.all(AppTokens.space4),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(_zoneLabel(signalement), style: theme.textTheme.titleMedium),
            const SizedBox(height: AppTokens.space1),
            Text(
              signalement.description ?? 'Aucune description',
              style: theme.textTheme.bodyMedium,
            ),
            const SizedBox(height: AppTokens.space2),
            Wrap(
              spacing: AppTokens.space2,
              runSpacing: AppTokens.space1,
              crossAxisAlignment: WrapCrossAlignment.center,
              children: [
                _buildStatutBadge(signalement.statut),
                Text(
                  _formatRelativeDate(signalement.createdAt),
                  style: theme.textTheme.bodySmall?.copyWith(
                    color: AppTokens.textMuted,
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  /// Section liste : chargement, puis vide, puis contenu (P7).
  Widget _buildListeSection() {
    final theme = Theme.of(context);

    if (_isLoadingSignalements) {
      return const Padding(
        padding: EdgeInsets.all(AppTokens.space5),
        child: Center(child: CircularProgressIndicator()),
      );
    }

    if (_signalements.isEmpty) {
      return Padding(
        padding: const EdgeInsets.all(AppTokens.space5),
        child: Column(
          children: [
            Icon(
              Icons.inbox,
              size: AppTokens.iconLg,
              color: AppTokens.textMuted,
            ),
            const SizedBox(height: AppTokens.space3),
            Text(
              "Aucun signalement pour l'instant.",
              style: theme.textTheme.bodyMedium,
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: AppTokens.space2),
            Text(
              'Utilisez le formulaire ci-dessus pour signaler une poubelle pleine.',
              style: theme.textTheme.bodySmall?.copyWith(
                color: AppTokens.textMuted,
              ),
              textAlign: TextAlign.center,
            ),
          ],
        ),
      );
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: _signalements.map(_buildSignalementCard).toList(),
    );
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Mes signalements'),
        actions: [
          IconButton(
            icon: const Icon(Icons.logout),
            onPressed: _logout,
            tooltip: 'Se déconnecter',
          ),
        ],
      ),
      body: SafeArea(
        // Alignement en haut et non centré verticalement : le contenu de cet
        // écran grandit vers le bas (formulaire puis liste), il doit rester
        // ancré en haut. Largeur plafonnée comme les écrans d'authentification.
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
                    'Nouveau signalement',
                    style: theme.textTheme.titleLarge,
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

                  DropdownButtonFormField<Zone>(
                    key: _zoneFieldKey,
                    items: _zones
                        .map(
                          (zone) => DropdownMenuItem<Zone>(
                            value: zone,
                            child: Text(zone.nom),
                          ),
                        )
                        .toList(),
                    onChanged: (_isLoadingSubmit || _isLoadingZones)
                        ? null
                        : (zone) {
                            setState(() {
                              _selectedZoneId = zone?.id;
                            });
                          },
                    decoration: InputDecoration(
                      labelText: 'Zone',
                      hintText: 'Sélectionnez une zone',
                      errorText: _fieldErrors['zone_id'],
                      suffixIcon: _isLoadingZones
                          ? const Padding(
                              padding: EdgeInsets.all(AppTokens.space3),
                              child: SizedBox(
                                width: AppTokens.iconSm,
                                height: AppTokens.iconSm,
                                child: CircularProgressIndicator(),
                              ),
                            )
                          : null,
                    ),
                    isExpanded: true,
                  ),
                  const SizedBox(height: AppTokens.space3),

                  TextFormField(
                    controller: _descriptionController,
                    minLines: 3,
                    maxLines: 3,
                    enabled: !_isLoadingSubmit,
                    decoration: InputDecoration(
                      labelText: 'Description',
                      hintText: 'Décrivez la situation (facultatif)',
                      errorText: _fieldErrors['description'],
                    ),
                  ),
                  const SizedBox(height: AppTokens.space4),

                  // Seul élément Bleu Roi de l'écran (P3).
                  FilledButton(
                    onPressed: (_isLoadingSubmit || _selectedZoneId == null)
                        ? null
                        : _submitSignalement,
                    child: _isLoadingSubmit
                        ? const SizedBox(
                            width: AppTokens.iconMd,
                            height: AppTokens.iconMd,
                            child: CircularProgressIndicator(),
                          )
                        : const Text('Signaler'),
                  ),
                  const SizedBox(height: AppTokens.space6),

                  Text('Mes signalements', style: theme.textTheme.titleLarge),
                  const SizedBox(height: AppTokens.space4),
                  _buildListeSection(),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}
