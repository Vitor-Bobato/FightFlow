<?php

namespace App\Enums;

enum TipoConta: string
{
    case Competidor = 'competidor';
    case CompetidorResponsavel = 'competidor_responsavel';
    case Responsavel = 'responsavel';
    case Organizador = 'organizador';
}
