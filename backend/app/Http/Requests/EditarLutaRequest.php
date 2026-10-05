<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidaParDeLuta;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Edição completa de uma luta já estabelecida (RF05, decisão de 2026-10-05).
 * É a saída do organizador para o imprevisto de véspera com o chaveamento
 * travado: lesão, desistência, atleta de última hora.
 *
 * Diferente da luta casada, aqui a categoria de peso pode ser informada,
 * porque a luta editada pode continuar sendo uma luta de categoria.
 */
class EditarLutaRequest extends FormRequest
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
            'categoria_peso_id' => ['nullable', 'integer'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $evento = $this->route('luta')->evento;

            $this->validarPar($validator, $evento);

            // Categoria é opcional (luta sem categoria existe, é o caso da
            // casada), mas se vier precisa ser uma das que o evento aceita.
            $categoria = $this->input('categoria_peso_id');

            if ($categoria !== null && ! $evento->categoriasPeso()->whereKey($categoria)->exists()) {
                $validator->errors()->add('categoria_peso_id', 'Categoria de peso não oferecida por este evento.');
            }
        });
    }
}
