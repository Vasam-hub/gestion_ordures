<?php

namespace App\Enums;

/**
 * Les trois rôles fermés du projet (D3, 04_RBAC.md).
 * Aucun autre rôle n'est autorisé.
 */
enum RoleUtilisateur: string
{
    case Citoyen = 'citoyen';
    case Collecteur = 'collecteur';
    case Gestionnaire = 'gestionnaire';
}
