<?php

namespace App\Http\Requests;

use App\Enums\StatusInscricao;
use App\Models\Inscricao;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class LutaCasadaRequest extends FormRequest
{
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
            $evento = $this->route('evento');

            $inscricoes = Inscricao::whereIn('id', [$this->input('inscricao_a_id'), $this->input('inscricao_b_id')])
                ->where('evento_id', $evento->id)
                ->where('status', StatusInscricao::Confirmada)
                ->with('atleta:id,sexo')
                ->get();

            if ($inscricoes->count() < 2) {
                $validator->errors()->add(
                    'inscricoes',
                    'As duas inscrições precisam existir, estar confirmadas e pertencer a este evento.',
                );

                return;
            }

            // A luta casada ignora categoria de peso e cartel de propósito, mas
            // segue o recorte por sexo (as categorias são segregadas por sexo).
            if ($inscricoes->pluck('atleta.sexo')->unique()->count() > 1) {
                $validator->errors()->add('inscricoes', 'A luta casada precisa ser entre atletas do mesmo sexo.');
            }

            if (! $evento->modalidades()->whereKey($this->input('modalidade_id'))->exists()) {
                $validator->errors()->add('modalidade_id', 'Modalidade não oferecida por este evento.');
            }
        });
    }
}
