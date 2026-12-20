import 'enums.dart';

/// Modèle de l'utilisateur, mappé sur la table `users` du MLD.
class User {
  final int id;
  final String name;
  final String email;
  final RoleUtilisateur role;
  final int? organisationId;
  final bool actif;

  const User({
    required this.id,
    required this.name,
    required this.email,
    required this.role,
    this.organisationId,
    required this.actif,
  });

  factory User.fromJson(Map<String, dynamic> json) {
    return User(
      id: json['id'] as int,
      name: json['name'] as String,
      email: json['email'] as String,
      role: RoleUtilisateur.fromString(json['role'] as String),
      organisationId: json['organisation_id'] as int?,
      actif: json['actif'] as bool,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'name': name,
      'email': email,
      'role': role.toString(),
      'organisation_id': organisationId,
      'actif': actif,
    };
  }
}
