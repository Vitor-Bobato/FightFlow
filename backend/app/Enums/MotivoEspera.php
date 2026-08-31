<?php

namespace App\Enums;

// Espelha pareamento.modelos.MotivoEspera do núcleo Python.
enum MotivoEspera: string
{
    case SozinhoNaCategoria = 'sozinho_na_categoria';
    case CartelIncompativel = 'cartel_incompativel';
    case SemParDisponivel = 'sem_par_disponivel';
}
