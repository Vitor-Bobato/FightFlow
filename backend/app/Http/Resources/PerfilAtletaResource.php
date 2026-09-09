<?php

namespace App\Http\Resources;

use App\Enums\MotivoCancelamentoLuta;
use App\Enums\StatusLuta;
use App\Models\Luta;
use App\Models\User;
use App\Support\CartelDoPerfil;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Perfil público do atleta (RF08). Recebe do controller o array
 * ['atleta' => User, 'cartel' => array, 'lutas' => Collection<Luta>].
 * Só expõe nome e tipo de conta do atleta, nada de CPF/e-mail/telefone/nascimento.
 */
class PerfilAtletaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var User $atleta */
        $atleta = $this['atleta'];

        return [
            'id' => $atleta->id,
            'nome' => $atleta->name,
            'tipo_conta' => $atleta->tipo_conta,
            'cartel' => $this['cartel'],
            'eventos' => $this->porEvento($this['lutas'], $atleta),
        ];
    }

    /**
     * Agrupa as lutas por evento, mais recente primeiro (a coleção já vem ordenada).
     */
    private function porEvento($lutas, User $atleta): array
    {
        return $lutas
            ->groupBy(fn (Luta $luta) => $luta->evento->id)
            ->map(function ($lutasDoEvento) use ($atleta) {
                $evento = $lutasDoEvento->first()->evento;

                return [
                    'id' => $evento->id,
                    'nome' => $evento->nome,
                    'data_inicio' => $evento->data_inicio->format('Y-m-d'),
                    'lutas' => $lutasDoEvento->map(fn (Luta $luta) => $this->luta($luta, $atleta))->values(),
                ];
            })
            ->values()
            ->all();
    }

    private function luta(Luta $luta, User $atleta): array
    {
        $ladoA = $luta->inscricaoA?->atleta_id === $atleta->id;
        $oponente = $ladoA ? $luta->inscricaoB?->atleta : $luta->inscricaoA?->atleta;

        return [
            'luta_id' => $luta->id,
            'oponente' => $oponente?->name,
            'modalidade' => $luta->modalidade?->nome,
            'categoria_peso' => $luta->categoriaPeso?->nome,
            'origem' => $luta->origem,
            'status' => $luta->status,
            'resultado' => CartelDoPerfil::resultadoDoAtleta($luta, $atleta),
            'motivo_cancelamento' => $luta->status === StatusLuta::Cancelada ? $this->motivo($luta) : null,
        ];
    }

    private function motivo(Luta $luta): ?string
    {
        if ($luta->motivo_cancelamento === null) {
            return null;
        }

        return $luta->motivo_cancelamento === MotivoCancelamentoLuta::Outro
            ? $luta->motivo_cancelamento_outro
            : $luta->motivo_cancelamento->value;
    }
}
