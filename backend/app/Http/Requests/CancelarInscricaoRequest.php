<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CancelarInscricaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'motivo_cancelamento' => [
                $this->motivoObrigatorio() ? 'required' : 'nullable',
                'string',
                'max:1000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'motivo_cancelamento.required' => 'O organizador precisa informar o motivo do cancelamento.',
        ];
    }

    /**
     * Motivo é obrigatório só quando quem cancela é o organizador do evento.
     * O próprio atleta (ou Responsável vinculado) cancela sem motivo.
     */
    private function motivoObrigatorio(): bool
    {
        $inscricao = $this->route('inscricao');
        $user = $this->user();

        return $user->id === $inscricao->evento->organizador_id
            && $user->id !== $inscricao->atleta_id;
    }
}
