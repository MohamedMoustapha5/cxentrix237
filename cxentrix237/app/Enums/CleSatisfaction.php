<?php

namespace App\Enums;

/**
 * Indicateur de satisfaction alimenté automatiquement par les réponses QR (F11).
 */
enum CleSatisfaction: string
{
    case Csat = 'CSAT';
    case Nps = 'NPS';
    case Ces = 'CES';
}
