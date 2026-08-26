<?php

namespace App\Enums;

enum StatusInscricao: string
{
    case Pendente = 'pendente';
    case Confirmada = 'confirmada';
    case Cancelada = 'cancelada';
}
