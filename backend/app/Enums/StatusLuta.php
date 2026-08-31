<?php

namespace App\Enums;

enum StatusLuta: string
{
    case Pendente = 'pendente';
    case Confirmada = 'confirmada';
    case Negada = 'negada';
}
