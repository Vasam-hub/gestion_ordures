/// Modèle de la zone de collecte, mappé sur la table `zones` du MLD.
class Zone {
  final int id;
  final String nom;
  final String? description;
  final bool actif;

  const Zone({
    required this.id,
    required this.nom,
    this.description,
    required this.actif,
  });

  factory Zone.fromJson(Map<String, dynamic> json) {
    return Zone(
      id: json['id'] as int,
      nom: json['nom'] as String,
      description: json['description'] as String?,
      actif: json['actif'] as bool,
    );
  }

  Map<String, dynamic> toJson() {
    return {'id': id, 'nom': nom, 'description': description, 'actif': actif};
  }
}
