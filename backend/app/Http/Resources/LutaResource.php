<?php

namespace App\Http\Resources;

use App\Enums\ResultadoLuta;
use App\Models\Inscricao;
use App\Support\CartelDoPerfil;
use Illuminate\Http\Resources\Json\JsonResource;

class LutaResource extends JsonResource
{
    // Relações que a resource precisa carregadas para não gerar N+1.
    public static function relacoes(): array
    {
        return [
            'inscricaoA.atleta:id,name',
            'inscricaoB.atleta:id,name',
            'modalidade:id,nome',
            'categoriaPeso:id,nome',
        ];
    }

    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'origem' => $this->origem,
            'status' => $this->status,
            'resultado' => $this->resultado,
            'vencedor_inscricao_id' => $this->vencedorInscricaoId(),
            'motivo_cancelamento' => $this->motivo_cancelamento,
            'motivo_cancelamento_outro' => $this->motivo_cancelamento_outro,
            'diferenca_cartel' => $this->diferenca_cartel,
            'modalidade' => $this->modalidade?->only(['id', 'nome']),
            'categoria_peso' => $this->categoriaPeso?->only(['id', 'nome']),
            'atleta_a' => $this->dadosDoAtleta($this->inscricaoA),
            'atleta_b' => $this->dadosDoAtleta($this->inscricaoB),
        ];
    }

    private function vencedorInscricaoId(): ?int
    {
        return match ($this->resultado) {
            ResultadoLuta::AtletaA => $this->inscricao_a_id,
            ResultadoLuta::AtletaB => $this->inscricao_b_id,
            default => null,
        };
    }

    private function dadosDoAtleta(?Inscricao $inscricao): ?array
    {
        $atleta = $inscricao?->atleta;

        if (! $atleta) {
            return null;
        }

        $cartel = CartelDoPerfil::doAtleta($atleta);

        return [
            'inscricao_id' => $inscricao->id,
            'id' => $atleta->id,
            'nome' => $atleta->name,
            'cartel' => $cartel['vitorias'] + $cartel['derrotas'] + $cartel['empates'],
            'vitorias' => $cartel['vitorias'],
            'derrotas' => $cartel['derrotas'],
            'empates' => $cartel['empates'],
        ];
    }
}
