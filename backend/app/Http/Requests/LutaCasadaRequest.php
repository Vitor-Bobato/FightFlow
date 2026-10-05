<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidaParDeLuta;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class LutaCasadaRequest extends FormRequest
{
    use ValidaParDeLuta;

    public function authorize(): bool
    {
        // A permissão (só o organizador dono) é checada no controller via Gate.
        return true;
    }

    public function rules(): array
    {
        return [
            'inscricao_a_id' => ['required', 'integer', 'different:inscricao_b_id'],
            'inscricao_b_id' => ['required', 'integer'],
            'modalidade_id' => ['required', 'integer'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            // A luta casada ignora categoria de peso e cartel de propósito: é o
            // override manual do organizador sobre o algoritmo.
            $this->validarPar($validator, $this->route('evento'));
        });
    }
}
