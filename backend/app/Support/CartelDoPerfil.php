<?php

namespace App\Support;

use App\Enums\ResultadoLuta;
use App\Enums\StatusLuta;
use App\Models\Luta;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Cartel do atleta (RF08). É a **única** fonte do cartel no FightFlow: não há
 * cartel declarado, o número é sempre derivado das lutas do próprio sistema.
 * Só contam lutas confirmadas, com resultado registrado, de eventos que já
 * aconteceram (`Evento::jaOcorreu()`). Calculado na hora, nunca gravado.
 * Ver docs/DECISOES.md, "Cartel só do FightFlow (RF08), 2026-09-09".
 */
class CartelDoPerfil
{
    /** @var array<int,array{vitorias:int,derrotas:int,empates:int}> cache por requisição */
    private static array $cache = [];

    /**
     * As lutas do atleta que entram no perfil: de eventos que já ocorreram,
     * confirmadas ou canceladas, mais recente primeiro. As pendentes ficam de
     * fora (registro incompleto).
     */
    public static function lutas(User $atleta): Collection
    {
        return Luta::query()
            ->whereIn('status', [StatusLuta::Confirmada, StatusLuta::Cancelada])
            ->whereHas('evento', fn ($query) => $query->jaOcorridos())
            ->where(fn ($query) => $query
                ->whereHas('inscricaoA', fn ($q) => $q->where('atleta_id', $atleta->id))
                ->orWhereHas('inscricaoB', fn ($q) => $q->where('atleta_id', $atleta->id)))
            ->with([
                'evento:id,nome,data_inicio',
                'modalidade:id,nome',
                'categoriaPeso:id,nome',
                'inscricaoA:id,atleta_id',
                'inscricaoA.atleta:id,name',
                'inscricaoB:id,atleta_id',
                'inscricaoB.atleta:id,name',
            ])
            ->get()
            ->sortByDesc(fn (Luta $luta) => $luta->evento->data_inicio)
            ->values();
    }

    /**
     * Resultado de uma luta do ponto de vista do atleta.
     *
     * @return 'vitoria'|'derrota'|'empate'|null
     */
    public static function resultadoDoAtleta(Luta $luta, User $atleta): ?string
    {
        return self::resultadoParaAtletaId($luta, $atleta->id);
    }

    private static function resultadoParaAtletaId(Luta $luta, int $atletaId): ?string
    {
        if ($luta->status !== StatusLuta::Confirmada || $luta->resultado === null) {
            return null;
        }

        if ($luta->resultado === ResultadoLuta::Empate) {
            return 'empate';
        }

        $ladoA = $luta->inscricaoA?->atleta_id === $atletaId;
        $venceuLadoA = $luta->resultado === ResultadoLuta::AtletaA;

        return $venceuLadoA === $ladoA ? 'vitoria' : 'derrota';
    }

    /**
     * @param  iterable<Luta>  $lutas
     * @return array{vitorias:int, derrotas:int, empates:int}
     */
    public static function contar(iterable $lutas, User $atleta): array
    {
        $cartel = ['vitorias' => 0, 'derrotas' => 0, 'empates' => 0];

        foreach ($lutas as $luta) {
            match (self::resultadoDoAtleta($luta, $atleta)) {
                'vitoria' => $cartel['vitorias']++,
                'derrota' => $cartel['derrotas']++,
                'empate' => $cartel['empates']++,
                default => null,
            };
        }

        return $cartel;
    }

    /**
     * Cartel de um atleta, com cache por requisição. Para uso avulso (placa do
     * card, etc.). Quando for calcular para vários de uma vez, use paraAtletas().
     *
     * @return array{vitorias:int, derrotas:int, empates:int}
     */
    public static function doAtleta(User $atleta): array
    {
        return self::$cache[$atleta->id] ??= self::contar(self::lutas($atleta), $atleta);
    }

    /** Total de lutas contabilizadas (V+D+E). É a métrica de experiência do matchmaking. */
    public static function total(User $atleta): int
    {
        $c = self::doAtleta($atleta);

        return $c['vitorias'] + $c['derrotas'] + $c['empates'];
    }

    /**
     * Cartel de vários atletas numa consulta só. Preenche o cache por requisição.
     *
     * @param  array<int>  $ids
     * @return array<int,array{vitorias:int,derrotas:int,empates:int}>
     */
    public static function paraAtletas(array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids)));
        $faltam = array_diff($ids, array_keys(self::$cache));

        if ($faltam !== []) {
            foreach ($faltam as $id) {
                self::$cache[$id] = ['vitorias' => 0, 'derrotas' => 0, 'empates' => 0];
            }

            $lutas = Luta::query()
                ->where('status', StatusLuta::Confirmada)
                ->whereNotNull('resultado')
                ->whereHas('evento', fn ($q) => $q->jaOcorridos())
                ->where(fn ($q) => $q
                    ->whereHas('inscricaoA', fn ($q) => $q->whereIn('atleta_id', $faltam))
                    ->orWhereHas('inscricaoB', fn ($q) => $q->whereIn('atleta_id', $faltam)))
                ->with(['inscricaoA:id,atleta_id', 'inscricaoB:id,atleta_id'])
                ->get();

            foreach ($lutas as $luta) {
                foreach ([$luta->inscricaoA?->atleta_id, $luta->inscricaoB?->atleta_id] as $aid) {
                    if ($aid === null || ! in_array($aid, $faltam, true)) {
                        continue;
                    }
                    $r = self::resultadoParaAtletaId($luta, $aid);
                    if ($r === 'vitoria') {
                        self::$cache[$aid]['vitorias']++;
                    } elseif ($r === 'derrota') {
                        self::$cache[$aid]['derrotas']++;
                    } elseif ($r === 'empate') {
                        self::$cache[$aid]['empates']++;
                    }
                }
            }
        }

        return array_intersect_key(self::$cache, array_flip($ids));
    }

    /** Limpa o cache. Útil entre asserções de teste que mudam resultados. */
    public static function esquecer(): void
    {
        self::$cache = [];
    }
}
