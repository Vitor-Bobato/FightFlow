<?php

namespace App\Http\Requests;

use App\Enums\MotivoCancelamentoLuta;
use App\Enums\StatusLuta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class ConfirmarLutaRequest extends FormRequest
{
    public function authorize(): bool
    {
        // A permissão (só o organizador dono) é checada no controller via Gate.
        return true;
    }

    public function rules(): array
    {
        return [
            // O organizador só move a luta para confirmada ou cancelada, nunca de
            // volta para pendente.
            'status' => ['required', new Enum(StatusLuta::class), Rule::in([
                StatusLuta::Confirmada->value,
                StatusLuta::Cancelada->value,
            ])],
            // Motivo do cancelamento: totalmente opcional. Só vale quando o status
            // vai para cancelada; com "outro", o texto livre é obrigatório.
            'motivo_cancelamento' => ['nullable', new Enum(MotivoCancelamentoLuta::class)],
            'motivo_cancelamento_outro' => [
                'nullable',
                'string',
                'max:500',
                Rule::requiredIf(fn () => $this->input('motivo_cancelamento') === MotivoCancelamentoLuta::Outro->value),
            ],
        ];
    }
}
