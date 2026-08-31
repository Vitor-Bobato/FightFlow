<?php

namespace Tests\Feature\Chaveamento;

use App\Enums\StatusChaveamento;
use App\Models\AtletaEmEspera;
use App\Models\Inscricao;
use App\Models\Luta;
use App\Models\User;
use PHPUnit\Framework\Attributes\Group;

// Validação do RNF03: o chaveamento de 50 atletas fecha em menos de 5 segundos.
// Mede o fluxo real de ponta a ponta (POST -> Job síncrono -> shell-out
// `python -m pareamento` -> persistência em transação). Em produção o Job é
// enfileirado no Redis e um worker o consome; o enfileiramento em si custa
// abaixo de 1 ms e não faz parte do orçamento de 5 s, que é de processamento.
//
// Fora da suíte padrão por ser lento e depender da venv Python em matchmaking/.
// Rode com: php artisan test --group performance
#[Group('performance')]
class ChaveamentoPerformanceTest extends ChaveamentoTestCase
{
    // Teto do RNF03.
    private const LIMITE_SEGUNDOS = 5.0;

    // Volumes medidos. Só o de 50 é exigido pelo RNF03; os outros dão material
    // de benchmarking para o capítulo de Resultados do TCC.
    private const VOLUMES = [25, 50, 100];

    public function test_chaveamento_de_50_atletas_fecha_em_menos_de_cinco_segundos(): void
    {
        // Primeira execução carrega import do networkx, opcache e pool de
        // conexão. Sem aquecer, esse custo cairia todo sobre a primeira medição
        // e distorceria a comparação entre volumes.
        $this->aquecerPipeline();

        $medicoes = [];

        foreach (self::VOLUMES as $volume) {
            $this->limparRodadaAnterior();
            $this->semearInscricoes($volume);

            $inicio = microtime(true);
            $this->postJson("/api/eventos/{$this->evento->id}/chaveamento", [], $this->auth($this->organizador))
                ->assertStatus(202);
            $duracao = microtime(true) - $inicio;

            $this->evento->refresh();
            $this->assertSame(
                StatusChaveamento::Concluido,
                $this->evento->chaveamento_status,
                "Chaveamento de {$volume} atletas não concluiu.",
            );

            // Guarda contra "rápido porque não fez nada": todo atleta confirmado
            // termina em exatamente uma luta ou na lista de espera.
            $lutas = $this->evento->lutas()->count();
            $espera = $this->evento->atletasEmEspera()->count();
            $this->assertSame($volume, $lutas * 2 + $espera);

            $medicoes[] = ['volume' => $volume, 'duracao' => $duracao, 'lutas' => $lutas, 'espera' => $espera];
        }

        $this->relatar($medicoes);

        $tempo50 = collect($medicoes)->firstWhere('volume', 50)['duracao'];
        $this->assertLessThan(
            self::LIMITE_SEGUNDOS,
            $tempo50,
            sprintf('RNF03: 50 atletas levaram %.2f s, acima do teto de %.1f s.', $tempo50, self::LIMITE_SEGUNDOS),
        );
    }

    private function aquecerPipeline(): void
    {
        $this->limparRodadaAnterior();
        $this->semearInscricoes(4);
        $this->postJson("/api/eventos/{$this->evento->id}/chaveamento", [], $this->auth($this->organizador))
            ->assertStatus(202);
    }

    private function limparRodadaAnterior(): void
    {
        Luta::query()->delete();
        AtletaEmEspera::query()->delete();
        Inscricao::query()->delete();
        User::whereKeyNot($this->organizador->id)->delete();

        $this->evento->update([
            'chaveamento_status' => StatusChaveamento::NaoGerado,
            'chaveamento_gerado_em' => null,
            'chaveamento_erro' => null,
        ]);
    }

    private function semearInscricoes(int $total): void
    {
        // Espalha os atletas por 6 grupos (2 modalidades x 3 categorias),
        // aproximando um evento amador real. A maioria com cartel de 0 a 4,
        // que fecha par dentro do grupo; alguns com cartel alto, que sobram
        // para a lista de espera por diferença acima do teto.
        $grupos = [
            [$this->muayThai, $this->leveM, 'masculino'],
            [$this->muayThai, $this->medioM, 'masculino'],
            [$this->muayThai, $this->leveF, 'feminino'],
            [$this->boxe, $this->leveM, 'masculino'],
            [$this->boxe, $this->medioM, 'masculino'],
            [$this->boxe, $this->leveF, 'feminino'],
        ];

        for ($i = 0; $i < $total; $i++) {
            [$modalidade, $categoria, $sexo] = $grupos[$i % count($grupos)];
            $cartel = $i % 7 === 3 ? 30 : $i % 5;

            $this->inscrever(
                modalidade: $modalidade,
                categoria: $categoria,
                cartel: $cartel,
                sexo: $sexo,
            );
        }
    }

    /**
     * @param  list<array{volume:int,duracao:float,lutas:int,espera:int}>  $medicoes
     */
    private function relatar(array $medicoes): void
    {
        $linhas = [
            '',
            'RNF03 - chaveamento de ponta a ponta (fila sync + Python + persistencia)',
            str_repeat('-', 62),
            sprintf('%8s | %10s | %7s | %7s', 'atletas', 'tempo (s)', 'lutas', 'espera'),
        ];
        foreach ($medicoes as $m) {
            $linhas[] = sprintf('%8d | %10.2f | %7d | %7d', $m['volume'], $m['duracao'], $m['lutas'], $m['espera']);
        }
        $linhas[] = '';

        fwrite(STDERR, implode(PHP_EOL, $linhas).PHP_EOL);
    }
}
