/// Énumération des rôles utilisateur, conforme au Glossaire et au MLD.
enum RoleUtilisateur {
  citoyen('citoyen'),
  collecteur('collecteur'),
  gestionnaire('gestionnaire');

  final String apiValue;
  const RoleUtilisateur(this.apiValue);

  /// Parse la valeur reçue de l'API (ex: 'citoyen') en enum Dart.
  factory RoleUtilisateur.fromString(String value) {
    return values.firstWhere(
      (e) => e.apiValue == value.toLowerCase(),
      orElse: () => citoyen, // Fallback sécurisé
    );
  }

  @override
  String toString() => apiValue;
}

/// Énumération des statuts de signalement, conforme au Glossaire et au MLD.
enum StatutSignalement {
  enAttente('en_attente'),
  enCours('en_cours'),
  collecte('collecte');

  final String apiValue;
  const StatutSignalement(this.apiValue);

  /// Parse la valeur reçue de l'API (ex: 'en_attente') en enum Dart.
  factory StatutSignalement.fromString(String value) {
    return values.firstWhere(
      (e) => e.apiValue == value.toLowerCase(),
      orElse: () => enAttente, // Fallback sécurisé
    );
  }

  @override
  String toString() => apiValue;
}
