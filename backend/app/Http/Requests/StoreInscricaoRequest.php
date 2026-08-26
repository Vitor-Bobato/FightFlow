<?php

namespace App\Http\Requests;

use App\Enums\StatusInscricao;
use App\Enums\TipoConta;
use App\Models\Inscricao;
use App\Models\User;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class StoreInscricaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $atletaId = (int) $this->input('atleta_id', $user->id);

        if ($atletaId === $user->id) {
            return in_array(
                $user->tipo_conta,
                [TipoConta::Competidor, TipoConta::CompetidorResponsavel],
                true,
            );
        }

        return $user->atletas()->whereKey($atletaId)->exists();
    }

    public function rules(): array
    {
        return [
            'atleta_id' => ['nullable', 'integer', 'exists:users,id'],
            'modalidade_id' => ['required', 'integer'],
            'categoria_peso_id' => ['required', 'integer'],
            'aceite_termo_aptidao' => ['required', 'accepted'],
            'academia_declarada' => ['nullable', 'string', 'max:120'],
        ];
    }

    public function messages(): array
    {
        return [
            'aceite_termo_aptidao.required' => 'É obrigatório aceitar o termo de aptidão.',
            'aceite_termo_aptidao.accepted' => 'É obrigatório aceitar o termo de aptidão.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $evento = $this->route('evento');

            if (! $evento->inscricoesAbertas()) {
                $validator->errors()->add('evento', 'As inscrições para este evento não estão abertas.');

                return;
            }

            if (! $evento->modalidades()->whereKey($this->input('modalidade_id'))->exists()) {
                $validator->errors()->add('modalidade_id', 'Modalidade não oferecida por este evento.');
            }

            $categoria = $evento->categoriasPeso()->whereKey($this->input('categoria_peso_id'))->first();

            if (! $categoria) {
                $validator->errors()->add('categoria_peso_id', 'Categoria de peso não oferecida por este evento.');
            }

            $atletaId = (int) $this->input('atleta_id', $this->user()->id);
            $atleta = User::find($atletaId);

            if ($categoria && $atleta && $categoria->sexo !== $atleta->sexo) {
                $validator->errors()->add('categoria_peso_id', 'A categoria de peso não corresponde ao sexo do atleta.');
            }

            $jaInscrito = Inscricao::where('evento_id', $evento->id)
                ->where('atleta_id', $atletaId)
                ->where('status', '!=', StatusInscricao::Cancelada)
                ->exists();

            if ($jaInscrito) {
                $validator->errors()->add('atleta_id', 'Este atleta já tem uma inscrição ativa neste evento.');
            }
        });
    }
}
