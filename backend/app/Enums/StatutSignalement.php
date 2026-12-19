<?php

namespace App\Enums;

/**
 * Les trois statuts d'un signalement (RM-03, 01_GLOSSAIRE.md).
 * Les transitions autorisées (RM-04, RM-10) sont contrôlées côté application.
 */
enum StatutSignalement: string
{
    case EnAttente = 'en_attente';
    case EnCours = 'en_cours';
    case Collecte = 'collecte';
}
