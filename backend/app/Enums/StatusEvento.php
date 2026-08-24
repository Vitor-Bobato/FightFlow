<?php

namespace App\Enums;

enum StatusEvento: string
{
    case Rascunho = 'rascunho';
    case Publicado = 'publicado';
    case Cancelado = 'cancelado';
}
