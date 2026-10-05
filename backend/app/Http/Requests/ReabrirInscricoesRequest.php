<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Reabre a janela de inscrição de um evento, para o atleta de última hora
 * conseguir se inscrever pelo caminho normal (RF05, decisão de 2026-10-05).
 *
 * Mexe só em `inscricoes_fim`: a janela volta a abrir porque
 * `Evento::inscricoesAbertas()` é calculada a partir dela, e o fluxo de
 * inscrição já checa esse método.
 */
class ReabrirInscricoesRequest extends FormRequest
{
    public function authorize(): bool
    {
        // A permissão (só o organizador dono) é checada no controller via Gate.
        return true;
    }

    public function rules(): array
    {
        return [
            'inscricoes_fim' => ['required', 'date', 'after:now'],
        ];
    }

    public function messages(): array
    {
        return [
            'inscricoes_fim.after' => 'A nova data de fim das inscrições precisa estar no futuro.',
        ];
    }
}
