<?php

namespace App\Enums;

enum StatusChaveamento: string
{
    case NaoGerado = 'nao_gerado';
    case Processando = 'processando';
    case Concluido = 'concluido';
    case Erro = 'erro';
}
