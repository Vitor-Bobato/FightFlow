<?php

namespace App\Http\Requests;

use App\Enums\Sexo;
use App\Enums\StatusEvento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEventoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $eventoId = $this->route('evento')?->id;

        return [
            'nome' => ['sometimes', 'required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string'],
            'local' => ['sometimes', 'required', 'string', 'max:255'],
            'data_inicio' => ['sometimes', 'required', 'date'],
            'inscricoes_inicio' => ['sometimes', 'required', 'date'],
            'inscricoes_fim' => ['sometimes', 'required', 'date', 'after_or_equal:inscricoes_inicio'],
            'limite_vagas' => ['nullable', 'integer', 'min:1'],
            'taxa_inscricao' => ['nullable', 'numeric', 'min:0'],
            'status' => ['sometimes', Rule::enum(StatusEvento::class)],
            'telefone_evento' => ['sometimes', 'required', 'string', 'max:32'],
            'email_evento' => ['nullable', 'email', 'max:255'],
            'redes_sociais_evento' => ['nullable', 'string', 'max:255'],
            'modalidade_ids' => ['sometimes', 'array', 'min:1'],
            'modalidade_ids.*' => ['integer', 'exists:modalidades,id'],
            'categoria_peso_ids' => ['sometimes', 'array'],
            'categoria_peso_ids.*' => [
                'integer',
                Rule::exists('categorias_peso', 'id')->where(
                    fn ($query) => $query->whereNull('evento_personalizado_id')
                        ->orWhere('evento_personalizado_id', $eventoId)
                ),
            ],
            'categorias_peso_personalizadas' => ['sometimes', 'array'],
            'categorias_peso_personalizadas.*.nome' => ['required', 'string', 'max:255'],
            'categorias_peso_personalizadas.*.peso_minimo_kg' => ['nullable', 'numeric', 'min:0'],
            'categorias_peso_personalizadas.*.peso_maximo_kg' => ['nullable', 'numeric', 'min:0'],
            'categorias_peso_personalizadas.*.sexo' => ['required', Rule::enum(Sexo::class)],
            'categorias_peso_personalizadas.*.faixa_etaria' => ['nullable', 'string', 'max:255'],
        ];
    }
}
