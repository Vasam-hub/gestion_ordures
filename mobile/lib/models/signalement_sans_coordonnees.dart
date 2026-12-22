/// Signalement non collecté mais sans coordonnées GPS (RM-26).
///
/// Il est exclu du calcul de distance et listé à part, trié par ancienneté
/// côté serveur. Le mobile l'affiche dans un bloc séparé pour que le
/// collecteur sache qu'il reste des points non localisables.
class SignalementSansCoordonnees {
  final int signalementId;
  final String? description;
  final DateTime createdAt;

  const SignalementSansCoordonnees({
    required this.signalementId,
    this.description,
    required this.createdAt,
  });

  factory SignalementSansCoordonnees.fromJson(Map<String, dynamic> json) {
    return SignalementSansCoordonnees(
      signalementId: json['signalement_id'] as int,
      description: json['description'] as String?,
      createdAt: DateTime.parse(json['created_at'] as String),
    );
  }
}
