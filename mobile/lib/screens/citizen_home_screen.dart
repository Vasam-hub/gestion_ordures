import 'package:geolocator/geolocator.dart';
import 'package:material_ui/material_ui.dart';

import '../config/app_tokens.dart';
import '../models/signalement.dart';
import '../models/zone.dart';
import '../services/api_client.dart';
import '../services/auth_service.dart';
import '../services/signalement_service.dart';
import '../services/zone_service.dart';
import '../widgets/carte_signalement.dart';
import 'login_screen.dart';

/// Écran principal du citoyen (US-02, US-03, US-14).
///
/// Formulaire de signalement + liste « Mes signalements ».
/// États chargement / erreur / vide / contenu (P7), badge de statut (P4),
/// un seul primaire (P3), cibles ≥ 44 px (P8). Déconnexion conforme à D20.
///
/// US-14 : bouton « Utiliser ma position » sous la description. Facultatif :
/// le citoyen peut signaler sans position GPS (zone seule obligatoire).
class CitizenHomeScreen extends StatefulWidget {
  const CitizenHomeScreen({
    super.key,
    this.zoneService,
    this.signalementService,
    this.authService,
  });

  /// Injection optionnelle, réservée aux tests widget. En production null :
  /// l'écran utilise les singletons.
  final ZoneService? zoneService;
  final SignalementService? signalementService;
  final AuthService? authService;

  @override
  State<CitizenHomeScreen> createState() => _CitizenHomeScreenState();
}

class _CitizenHomeScreenState extends State<CitizenHomeScreen> {
  late final ZoneService _zoneService =
      widget.zoneService ?? ZoneService.instance;
  late final SignalementService _signalementService =
      widget.signalementService ?? SignalementService.instance;
  late final AuthService _authService =
      widget.authService ?? AuthService.instance;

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
  bool _isLoadingPosition = false;

  String? _errorMessage;
  Map<String, String> _fieldErrors = {};

  // US-14 : coordonnées GPS facultatives, stockées localement.
  double? _latitude;
  double? _longitude;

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
      final zones = await _zoneService.list();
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
      // Pas de paramètre `sort` : le défaut de l'API est created_at_desc, soit
      // le plus récent d'abord, ce qui convient à US-03.
      final signalements = await _signalementService.listMine();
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

  /// US-14 : récupère la position GPS actuelle du téléphone.
  ///
  /// Gère les cas : permission refusée, GPS désactivé, erreur technique.
  /// Affiche un message clair et laisse le citoyen signaler sans position.
  Future<void> _utiliserMaPosition() async {
    if (_isLoadingPosition) return;

    setState(() {
      _isLoadingPosition = true;
      _errorMessage = null;
    });

    try {
      // Vérifie si le service de localisation est activé.
      final serviceEnabled = await Geolocator.isLocationServiceEnabled();
      if (!serviceEnabled) {
        if (!mounted) return;
        setState(() {
          _isLoadingPosition = false;
          _errorMessage = 'La localisation est désactivée sur votre appareil. Activez-la dans les paramètres.';
        });
        return;
      }

      // Vérifie et demande la permission.
      var permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
      }

      if (permission == LocationPermission.denied) {
        if (!mounted) return;
        setState(() {
          _isLoadingPosition = false;
          _errorMessage = 'Permission de localisation refusée. Vous pouvez signaler sans position GPS.';
        });
        return;
      }

      if (permission == LocationPermission.deniedForever) {
        if (!mounted) return;
        setState(() {
          _isLoadingPosition = false;
          _errorMessage = 'Permission de localisation refusée de façon permanente. Activez-la dans les paramètres de l\'application.';
        });
        return;
      }

      // Récupère la position actuelle.
      final position = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.medium,
        ),
      );

      if (!mounted) return;
      setState(() {
        _latitude = position.latitude;
        _longitude = position.longitude;
        _isLoadingPosition = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _isLoadingPosition = false;
        _errorMessage = 'Impossible de récupérer la position GPS. Vous pouvez signaler sans position.';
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

      // RM-17 : latitude et longitude doivent être envoyés ensemble ou aucun.
      final hasPosition = _latitude != null && _longitude != null;

      final signalement = await _signalementService.create(
        zoneId: _selectedZoneId!,
        description: description.isEmpty ? null : description,
        latitude: hasPosition ? _latitude : null,
        longitude: hasPosition ? _longitude : null,
      );
      if (!mounted) return;

      setState(() {
        _signalements.insert(0, signalement);
        _descriptionController.clear();
        _selectedZoneId = null;
        // Réinitialise les coordonnées après envoi réussi.
        _latitude = null;
        _longitude = null;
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
    await _authService.logout();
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

  /// La carte est le widget partagé (P6). Le citoyen y injecte son repli de nom
  /// de zone, car il a la liste des zones sous la main.
  Widget _buildSignalementCard(Signalement signalement) {
    return CarteSignalement(
      signalement: signalement,
      zoneLabel: _zoneLabel(signalement),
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
    final hasPosition = _latitude != null && _longitude != null;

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
        // Alignement en haut : le contenu grandit vers le bas (formulaire puis
        // liste), il doit rester ancré en haut. Largeur plafonnée comme les
        // écrans d'authentification.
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
                  const SizedBox(height: AppTokens.space3),

                  // US-14 : bouton « Utiliser ma position » (secondaire, P3).
                  OutlinedButton.icon(
                    onPressed: (_isLoadingSubmit || _isLoadingPosition)
                        ? null
                        : _utiliserMaPosition,
                    icon: _isLoadingPosition
                        ? const SizedBox(
                            width: AppTokens.iconMd,
                            height: AppTokens.iconMd,
                            child: CircularProgressIndicator(strokeWidth: 2),
                          )
                        : Icon(
                            hasPosition
                                ? Icons.location_on
                                : Icons.location_off,
                            size: AppTokens.iconMd,
                          ),
                    label: Text(
                      hasPosition
                          ? 'Position : ${_latitude!.toStringAsFixed(5)}, ${_longitude!.toStringAsFixed(5)}'
                          : 'Utiliser ma position',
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
