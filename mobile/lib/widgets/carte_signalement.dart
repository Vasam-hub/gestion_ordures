import 'package:material_ui/material_ui.dart';

import '../config/app_tokens.dart';
import '../models/enums.dart';
import '../models/signalement.dart';

/// Carte de signalement partagée par l'écran citoyen et l'écran collecteur.
///
/// Emplacement prévu par 07_ARCHITECTURE.md (lib/widgets/) et nommé par le
/// diagramme 9 de 08_UML.md (CarteSignalement).
///
/// Design System §5.3 : fond surface, bordure fine, rayon radius.md,
/// padding space.4. Contenu : zone (titre), description si présente, badge de
/// statut, date relative. Action collecteur : un seul bouton primaire en bas
/// de carte (P3). « Ouvrir dans Maps » (US-23) est secondaire, sous le primaire.
class CarteSignalement extends StatelessWidget {
  const CarteSignalement({
    super.key,
    required this.signalement,
    this.zoneLabel,
    this.actionLabel,
    this.onAction,
    this.isActionLoading = false,
    this.onOpenMaps,
  });

  final Signalement signalement;

  /// Nom de zone à afficher. Null : on utilise signalement.zoneNom.
  /// Permet à l'écran citoyen d'injecter son repli sur la liste des zones.
  final String? zoneLabel;

  /// Libellé du bouton d'action. Null : aucune action affichée (cas du citoyen,
  /// ou signalement déjà collecté — état terminal, RM-10).
  final String? actionLabel;

  /// Callback de l'action. Null avec un libellé présent : bouton affiché mais
  /// désactivé (une autre action est en cours).
  final VoidCallback? onAction;

  /// True pendant l'appel PATCH de cette carte : spinner et bouton désactivé.
  final bool isActionLoading;

  /// Callback « Ouvrir dans Maps » (US-23). Fourni uniquement par l'écran
  /// collecteur. Le bouton n'apparaît que si le signalement porte les deux
  /// coordonnées (RM-17 : les deux ou aucun).
  final VoidCallback? onOpenMaps;

  /// Date relative (Design System §5.3 : « il y a 2 h »).
  static String formatDateRelative(DateTime date) {
    final diff = DateTime.now().difference(date);
    if (diff.inSeconds < 60) return "à l'instant";
    if (diff.inMinutes < 60) return 'il y a ${diff.inMinutes} min';
    if (diff.inHours < 24) return 'il y a ${diff.inHours} h';
    if (diff.inDays < 30) return 'il y a ${diff.inDays} j';
    return 'il y a ${diff.inDays ~/ 30} mois';
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final description = signalement.description;
    final hasAction = actionLabel != null;

    // RM-17 : les deux coordonnées ou aucune. Le bouton Maps n'apparaît que
    // si le point est localisable et si l'écran demande cette action.
    final hasCoordinates =
        signalement.latitude != null && signalement.longitude != null;
    final showMaps = onOpenMaps != null && hasCoordinates;

    return Card(
      margin: const EdgeInsets.only(bottom: AppTokens.space3),
      child: Padding(
        padding: const EdgeInsets.all(AppTokens.space4),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              zoneLabel ?? signalement.zoneNom ?? 'Zone inconnue',
              style: theme.textTheme.titleMedium,
            ),
            if (description != null && description.isNotEmpty) ...[
              const SizedBox(height: AppTokens.space1),
              Text(description, style: theme.textTheme.bodyMedium),
            ],
            const SizedBox(height: AppTokens.space2),
            Wrap(
              spacing: AppTokens.space2,
              runSpacing: AppTokens.space1,
              crossAxisAlignment: WrapCrossAlignment.center,
              children: [
                BadgeStatut(statut: signalement.statut),
                Text(
                  formatDateRelative(signalement.createdAt),
                  style: theme.textTheme.bodySmall?.copyWith(
                    color: AppTokens.textMuted,
                  ),
                ),
              ],
            ),
            if (hasAction) ...[
              const SizedBox(height: AppTokens.space3),
              SizedBox(
                width: double.infinity,
                // Seul élément Bleu Roi de la carte (P3).
                child: FilledButton(
                  onPressed: (isActionLoading || onAction == null)
                      ? null
                      : onAction,
                  child: isActionLoading
                      ? const SizedBox(
                          width: AppTokens.iconMd,
                          height: AppTokens.iconMd,
                          child: CircularProgressIndicator(),
                        )
                      : Text(actionLabel!),
                ),
              ),
            ],
            if (showMaps) ...[
              const SizedBox(height: AppTokens.space2),
              SizedBox(
                width: double.infinity,
                // Secondaire : transparent + bordure, pas de bleu (P3).
                child: OutlinedButton.icon(
                  onPressed: onOpenMaps,
                  icon: Icon(Icons.map, size: AppTokens.iconMd),
                  label: const Text('Ouvrir dans Maps'),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

/// Badge de statut : couleur + icône + libellé (P4, §4.4 et §5.3).
/// Rayon radius.sm, padding space.1 vertical / space.2 horizontal, texte xs.
class BadgeStatut extends StatelessWidget {
  const BadgeStatut({super.key, required this.statut});

  final StatutSignalement statut;

  @override
  Widget build(BuildContext context) {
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
          // Le libellé texte adjacent porte l'information : icône décorative.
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
}
