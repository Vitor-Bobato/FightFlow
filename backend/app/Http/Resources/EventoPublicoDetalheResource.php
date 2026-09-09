<?php

namespace App\Http\Resources;

use App\Enums\StatusChaveamento;
use App\Enums\StatusLuta;
use App\Models\Luta;
use App\Models\User;
use App\Support\CartelDoPerfil;
use Illuminate\Http\Request;

/**
 * Detalhe público de um evento: o que o card do mural já traz, mais o
 * chaveamento quando concluído (só as lutas confirmadas e a lista de espera,
 * com os nomes dos atletas). Sem dado pessoal do organizador nem do atleta
 * além do nome, e o resultado da luta só aparece depois que o evento acontece
 * (RF05).
 */
class EventoPublicoDetalheResource extends EventoPublicoResource
{
    public function toArray(Request $request): array
    {
        $jaOcorreu = $this->jaOcorreu();
        $temChaveamento = $this->chaveamento_status === StatusChaveamento::Concluido
            && $this->relationLoaded('lutas');

        return [
            ...parent::toArray($request),
            'ja_ocorreu' => $jaOcorreu,
            'chaveamento_status' => $this->chaveamento_status,
            'chaveamento' => $temChaveamento ? [
                'gerado_em' => $this->chaveamento_gerado_em,
                // Pendente e cancelada ficam de fora: o público só vê o que o
                // organizador confirmou.
                'lutas' => $this->lutas
                    ->filter(fn (Luta $luta) => $luta->status === StatusLuta::Confirmada)
                    ->map(fn (Luta $luta) => $this->luta($luta, $jaOcorreu))
                    ->values(),
                'lista_espera' => $this->atletasEmEspera->map(fn ($item) => [
                    'atleta' => $this->atleta($item->inscricao?->atleta),
                    'motivo' => $item->motivo,
                    'modalidade' => $item->inscricao?->modalidade?->only(['id', 'nome']),
                    'categoria_peso' => $item->inscricao?->categoriaPeso?->only(['id', 'nome']),
                ])->values(),
            ] : null,
        ];
    }

    private function luta(Luta $luta, bool $jaOcorreu): array
    {
        return [
            'id' => $luta->id,
            'origem' => $luta->origem,
            'status' => $luta->status,
            // O resultado só é público depois que o evento acontece.
            'resultado' => $jaOcorreu ? $luta->resultado : null,
            'modalidade' => $luta->modalidade?->only(['id', 'nome']),
            'categoria_peso' => $luta->categoriaPeso?->only(['id', 'nome']),
            'atleta_a' => $this->atleta($luta->inscricaoA?->atleta),
            'atleta_b' => $this->atleta($luta->inscricaoB?->atleta),
        ];
    }

    private function atleta(?User $atleta): ?array
    {
        if (! $atleta) {
            return null;
        }

        $cartel = CartelDoPerfil::doAtleta($atleta);

        return [
            'id' => $atleta->id,
            'nome' => $atleta->name,
            'vitorias' => $cartel['vitorias'],
            'derrotas' => $cartel['derrotas'],
            'empates' => $cartel['empates'],
        ];
    }
}
