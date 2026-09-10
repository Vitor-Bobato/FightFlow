<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EventoPublicoResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'descricao' => $this->descricao,
            'local' => $this->local,
            'data_inicio' => $this->data_inicio?->format('Y-m-d'),
            'inscricoes_inicio' => $this->inscricoes_inicio,
            'inscricoes_fim' => $this->inscricoes_fim,
            'limite_vagas' => $this->limite_vagas,
            'taxa_inscricao' => $this->taxa_inscricao,
            'inscricoes_abertas' => $this->inscricoesAbertas(),
            'encerrado' => $this->estaEncerrado(),
            // O mural e o carrossel avisam se o card de lutas já saiu, do mesmo
            // jeito que avisam sobre a janela de inscrição.
            'chaveamento_publicado' => $this->chaveamentoPublicado(),
            'organizador_nome' => $this->organizador?->name,
            'telefone_evento' => $this->telefone_evento,
            'email_evento' => $this->email_evento,
            'redes_sociais_evento' => $this->redes_sociais_evento,
            'modalidades' => $this->modalidades->map(fn ($modalidade) => [
                'id' => $modalidade->id,
                'nome' => $modalidade->nome,
            ]),
            'categorias_peso' => $this->categoriasPeso->map(fn ($categoria) => [
                'id' => $categoria->id,
                'nome' => $categoria->nome,
                'peso_minimo_kg' => $categoria->peso_minimo_kg,
                'peso_maximo_kg' => $categoria->peso_maximo_kg,
                'sexo' => $categoria->sexo,
                'faixa_etaria' => $categoria->faixa_etaria,
            ]),
        ];
    }
}
