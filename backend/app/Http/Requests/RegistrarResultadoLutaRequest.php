<?php

namespace App\Http\Requests;

use App\Enums\ResultadoLuta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class RegistrarResultadoLutaRequest extends FormRequest
{
    public function authorize(): bool
    {
        // A permissão (só o organizador dono) é checada no controller via Gate.
        return true;
    }

    public function rules(): array
    {
        return [
            'resultado' => ['required', new Enum(ResultadoLuta::class)],
        ];
    }
}
