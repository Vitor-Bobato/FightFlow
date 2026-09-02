<?php

namespace App\Enums;

// Motivos comuns para o organizador cancelar uma luta (RF05). Opcional: a luta
// pode ser cancelada sem motivo. Com "outro", o texto livre vai em
// motivo_cancelamento_outro.
enum MotivoCancelamentoLuta: string
{
    case AtletaAusente = 'atleta_ausente';
    case Lesao = 'lesao';
    case Desistencia = 'desistencia';
    case ReprovadoPesagem = 'reprovado_pesagem';
    case ProblemaPareamento = 'problema_pareamento';
    case Outro = 'outro';
}
