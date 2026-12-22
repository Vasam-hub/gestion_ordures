import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../config/app_tokens.dart';
import '../models/etape_itineraire.dart';
import '../models/itineraire.dart';
import '../models/signalement_sans_coordonnees.dart';
import '../models/zone.dart';
import '../services/api_client.dart';
import '../services/tournee_service.dart';
import '../services/zone_service.dart';
import '../widgets/carte_signalement.dart';
import 'login_screen.dart';

/// Écran d'itinéraire suggéré (Sprint 3, US-28).
///
/// Option A : l'ordre de visite est calculé côté serveur par ItineraireService
/// (nearest neighbor + Haversine, RM-26) et exposé par
/// GET /api/tournees/suggestion. Cet écran n'ordonne rien et ne calcule aucune
/// distance : il affiche le résultat reçu, identique à celui du dashboard.
///
/// Design System : badge de statut réutilisé (P4, P6), aucun bouton primaire
/// (P3 : les boutons Maps sont secondaires), états chargement / erreur / vide /
/// contenu (P7), cibles ≥ 44 px et labels au-dessus (P8).
class TourneeSuggestionScreen extends StatefulWidget {
  const TourneeSuggestionScreen({
    super.key,
    this.tourneeService,
    this.zoneService,
    this.mapLauncher,
  });

  /// Injection optionnelle, réservée aux tests widget. En production null :
  /// l'écran utilise les singletons.
  final TourneeService? tourneeService;
  final ZoneService? zoneService;

  /// Ouverture de cartes injectable (US-23 réutilisé). En production null :
  /// l'écran appelle url_launcher.
  final Future<bool> Function(double latitude, double longitude)? mapLauncher;

  @override
  State<TourneeSuggestionScreen> createState() =>
      _TourneeSuggestionScreenState();
}

class _TourneeSuggestionScreenState extends State<TourneeSuggestionScreen> {
  late final TourneeService _tourneeService =
      widget.tourneeService ?? TourneeService.instance;
  late final ZoneService _zoneService =
      widget.zoneService ?? ZoneService.instance;

  List<Zone> _zones = [];
  int? _selectedZoneId;
  Itineraire? _itineraire;

  // true dès le départ : le chargement est lancé dans initState sans
  // setState pendant initState.
  bool _isLoadingZones = true;
  bool _isLoadingItineraire = false;
  String? _errorMessage;

  @override
  void initState() {
    super.initState();
    _loadZones();
  }

  /// Format français des distances : « 0,35 km » (2 décimales, virgule).
  static String _formatKm(double valeur) {
    return '${valeur.toStringAsFixed(2).replaceAll('.', ',')} km';
  }

  /// Format français des durées : « 1,4 min » (1 décimale, virgule).
  static String _formatMin(double valeur) {
    return '${valeur.toStringAsFixed(1).replaceAll('.', ',')} min';
  }

  Future<void> _loadZones() async {
    try {
      final zones = await _zoneService.list();
      if (!mounted) return;
      setState(() {
        _zones = zones;
        _isLoadingZones = false;
        // Présélection quand il n'y a qu'une seule zone possible.
        if (zones.length == 1) {
          _selectedZoneId = zones.first.id;
        }
      });
      if (_selectedZoneId != null) {
        await _loadItineraire(_selectedZoneId!);
      }
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _isLoadingZones = false;
        _errorMessage = 'Impossible de charger les zones. Vérifiez que le serveur est démarré.';
      });
    }
  }

  Future<void> _loadItineraire(int zoneId) async {
    setState(() {
      _isLoadingItineraire = true;
      _errorMessage = null;
      // On efface le résultat précédent : afficher l'itinéraire d'une autre
      // zone pendant une erreur serait trompeur.
      _itineraire = null;
    });

    try {
      final itineraire = await _tourneeService.suggestion(zoneId);
      if (!mounted) return;
      setState(() {
        _itineraire = itineraire;
        _isLoadingItineraire = false;
      });
    } on AuthException {
      // ApiClient a déjà effacé le jeton : retour à la connexion (D20).
      await _redirectToLogin();
    } on ForbiddenException {
      if (!mounted) return;
      setState(() {
        _isLoadingItineraire = false;
        _errorMessage = "Vous n'êtes pas affecté à cette zone. Choisissez une zone qui vous est affectée.";
      });
    } on NotFoundException {
      if (!mounted) return;
      setState(() {
        _isLoadingItineraire = false;
        _errorMessage = "Cette zone n'existe plus. Choisissez une autre zone.";
      });
    } on ValidationException catch (e) {
      if (!mounted) return;
      setState(() {
        _isLoadingItineraire = false;
        _errorMessage = e.globalMessage;
      });
    } on GenericException {
      if (!mounted) return;
      setState(() {
        _isLoadingItineraire = false;
        _errorMessage = 'Une erreur est survenue. Veuillez réessayer.';
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _isLoadingItineraire = false;
        _errorMessage = 'Impossible de joindre le serveur. Vérifiez votre connexion, puis réessayez.';
      });
    }
  }

  /// US-23 réutilisé : même URL HTTPS que sur les cartes de signalement, pour
  /// fonctionner sur Android et sur Chrome (D19). Pas de canLaunchUrl, qui
  /// exigerait des entrées queries dans AndroidManifest.xml.
  Future<void> _ouvrirDansMaps(EtapeItineraire etape) async {
    setState(() {
      _errorMessage = null;
    });

    try {
      final launcher = widget.mapLauncher;
      final opened = launcher != null
          ? await launcher(etape.latitude, etape.longitude)
          : await launchUrl(
              Uri.https('www.google.com', '/maps/search/', {
                'api': '1',
                'query': '${etape.latitude},${etape.longitude}',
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

  Future<void> _redirectToLogin() async {
    if (!mounted) return;
    Navigator.pushAndRemoveUntil(
      context,
      MaterialPageRoute(builder: (_) => const LoginScreen()),
      (route) => false,
    );
  }

  /// Une étape de l'ordre de visite. Le badge est le widget partagé (P6).
  Widget _buildEtape(EtapeItineraire etape) {
    final theme = Theme.of(context);

    return Card(
      margin: const EdgeInsets.only(bottom: AppTokens.space3),
      child: Padding(
        padding: const EdgeInsets.all(AppTokens.space4),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('Étape ${etape.position}', style: theme.textTheme.titleMedium),
            const SizedBox(height: AppTokens.space1),
            Text(
              etape.description ?? 'Sans description',
              style: theme.textTheme.bodyMedium,
            ),
            const SizedBox(height: AppTokens.space2),
            Wrap(
              spacing: AppTokens.space2,
              runSpacing: AppTokens.space1,
              crossAxisAlignment: WrapCrossAlignment.center,
              children: [
                BadgeStatut(statut: etape.statut),
                Text(
                  _formatKm(etape.distanceDepuisPrecedentKm),
                  style: theme.textTheme.bodySmall?.copyWith(
                    color: AppTokens.textMuted,
                  ),
                ),
                Text(
                  _formatMin(etape.tempsEstimeMin),
                  style: theme.textTheme.bodySmall?.copyWith(
                    color: AppTokens.textMuted,
                  ),
                ),
              ],
            ),
            const SizedBox(height: AppTokens.space3),
            SizedBox(
              width: double.infinity,
              // Secondaire : aucun élément Bleu Roi sur cet écran (P3).
              child: OutlinedButton.icon(
                onPressed: () => _ouvrirDansMaps(etape),
                icon: Icon(Icons.map, size: AppTokens.iconMd),
                label: const Text('Ouvrir dans Maps'),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildTotaux(Itineraire itineraire) {
    final theme = Theme.of(context);

    return Card(
      margin: const EdgeInsets.only(bottom: AppTokens.space3),
      child: Padding(
        padding: const EdgeInsets.all(AppTokens.space4),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('Totaux', style: theme.textTheme.titleMedium),
            const SizedBox(height: AppTokens.space2),
            Text(
              'Distance totale : ${_formatKm(itineraire.distanceTotaleKm)}',
              style: theme.textTheme.bodyMedium,
            ),
            const SizedBox(height: AppTokens.space1),
            Text(
              'Temps estimé total : '
              '${_formatMin(itineraire.tempsEstimeTotalMin)}',
              style: theme.textTheme.bodyMedium,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildSansCoordonneesItem(SignalementSansCoordonnees item) {
    final theme = Theme.of(context);

    return Padding(
      padding: const EdgeInsets.only(bottom: AppTokens.space2),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            item.description ?? 'Sans description',
            style: theme.textTheme.bodyMedium,
          ),
          Text(
            CarteSignalement.formatDateRelative(item.createdAt),
            style: theme.textTheme.bodySmall?.copyWith(
              color: AppTokens.textMuted,
            ),
          ),
        ],
      ),
    );
  }

  /// Bloc des signalements non localisables (RM-26), affiché si non vide.
  Widget _buildSansCoordonnees(Itineraire itineraire) {
    final theme = Theme.of(context);

    return Card(
      margin: const EdgeInsets.only(bottom: AppTokens.space3),
      child: Padding(
        padding: const EdgeInsets.all(AppTokens.space4),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Signalements sans coordonnées',
              style: theme.textTheme.titleMedium,
            ),
            const SizedBox(height: AppTokens.space2),
            Text(
              "Ces signalements n'ont pas de coordonnées GPS et ne peuvent pas "
              'être optimisés.',
              style: theme.textTheme.bodySmall?.copyWith(
                color: AppTokens.textMuted,
              ),
            ),
            const SizedBox(height: AppTokens.space3),
            ...itineraire.signalementsSansCoordonnees.map(
              _buildSansCoordonneesItem,
            ),
          ],
        ),
      ),
    );
  }

  /// Zone de contenu : chargement, erreur déjà affichée au-dessus, puis
  /// invite, vide ou contenu (P7).
  Widget _buildContenu() {
    final theme = Theme.of(context);

    if (_isLoadingItineraire) {
      return const Padding(
        padding: EdgeInsets.all(AppTokens.space5),
        child: Center(child: CircularProgressIndicator()),
      );
    }

    final itineraire = _itineraire;

    if (itineraire == null) {
      return Padding(
        padding: const EdgeInsets.all(AppTokens.space5),
        child: Column(
          children: [
            Icon(Icons.map, size: AppTokens.iconLg, color: AppTokens.textMuted),
            const SizedBox(height: AppTokens.space3),
            Text(
              'Choisissez une zone pour voir son itinéraire suggéré.',
              style: theme.textTheme.bodyMedium,
              textAlign: TextAlign.center,
            ),
          ],
        ),
      );
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (itineraire.estVide)
          Padding(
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
                  'Aucun signalement à optimiser dans cette zone.',
                  style: theme.textTheme.bodyMedium,
                  textAlign: TextAlign.center,
                ),
              ],
            ),
          )
        else ...[
          Text('Ordre de visite suggéré', style: theme.textTheme.titleLarge),
          const SizedBox(height: AppTokens.space2),
          Text(
            'Distance depuis l\'étape précédente et temps estimé.',
            style: theme.textTheme.bodySmall?.copyWith(
              color: AppTokens.textMuted,
            ),
          ),
          const SizedBox(height: AppTokens.space4),
          ...itineraire.ordreVisite.map(_buildEtape),
          _buildTotaux(itineraire),
        ],
        if (itineraire.signalementsSansCoordonnees.isNotEmpty)
          _buildSansCoordonnees(itineraire),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return Scaffold(
      appBar: AppBar(title: const Text('Itinéraire suggéré')),
      body: SafeArea(
        child: Align(
          alignment: Alignment.topCenter,
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: AppTokens.formMaxWidth),
            child: SingleChildScrollView(
              padding: const EdgeInsets.all(AppTokens.space4),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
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
                    initialValue: _zones
                        .where((zone) => zone.id == _selectedZoneId)
                        .firstOrNull,
                    items: _zones
                        .map(
                          (zone) => DropdownMenuItem<Zone>(
                            value: zone,
                            child: Text(zone.nom),
                          ),
                        )
                        .toList(),
                    onChanged: (_isLoadingZones || _isLoadingItineraire)
                        ? null
                        : (zone) {
                            if (zone == null) return;
                            setState(() {
                              _selectedZoneId = zone.id;
                            });
                            _loadItineraire(zone.id);
                          },
                    decoration: InputDecoration(
                      labelText: 'Zone',
                      hintText: 'Sélectionnez une zone',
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
                  const SizedBox(height: AppTokens.space4),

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
