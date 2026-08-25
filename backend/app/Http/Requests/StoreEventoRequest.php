<?php

namespace App\Http\Requests;

use App\Enums\Sexo;
use App\Enums\StatusEvento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEventoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string'],
            'local' => ['required', 'string', 'max:255'],
            'data_inicio' => ['required', 'date'],
            'inscricoes_inicio' => ['required', 'date'],
            'inscricoes_fim' => ['required', 'date', 'after_or_equal:inscricoes_inicio'],
            'limite_vagas' => ['nullable', 'integer', 'min:1'],
            'taxa_inscricao' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', Rule::enum(StatusEvento::class)],
            'telefone_evento' => ['required', 'string', 'max:32'],
            'email_evento' => ['nullable', 'email', 'max:255'],
            'redes_sociais_evento' => ['nullable', 'string', 'max:255'],
            'modalidade_ids' => ['required', 'array', 'min:1'],
            'modalidade_ids.*' => ['integer', 'exists:modalidades,id'],
            'categoria_peso_ids' => ['nullable', 'array'],
            'categoria_peso_ids.*' => [
                'integer',
                Rule::exists('categorias_peso', 'id')->whereNull('evento_personalizado_id'),
            ],
            'categorias_peso_personalizadas' => ['nullable', 'array'],
            'categorias_peso_personalizadas.*.nome' => ['required', 'string', 'max:255'],
            'categorias_peso_personalizadas.*.peso_minimo_kg' => ['nullable', 'numeric', 'min:0'],
            'categorias_peso_personalizadas.*.peso_maximo_kg' => ['nullable', 'numeric', 'min:0'],
            'categorias_peso_personalizadas.*.sexo' => ['required', Rule::enum(Sexo::class)],
            'categorias_peso_personalizadas.*.faixa_etaria' => ['nullable', 'string', 'max:255'],
        ];
    }
}
