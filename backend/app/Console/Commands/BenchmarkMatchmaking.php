<?php

namespace App\Console\Commands;

use App\Enums\Sexo;
use App\Enums\StatusChaveamento;
use App\Enums\StatusEvento;
use App\Enums\StatusInscricao;
use App\Enums\TipoConta;
use App\Jobs\GerarChaveamento;
use App\Models\CategoriaPeso;
use App\Models\Evento;
use App\Models\Inscricao;
use App\Models\Modalidade;
use App\Models\User;
use App\Support\CartelDoPerfil;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

/**
 * Benchmark do RNF03 ("matchmaking em menos de 5 segundos para 50 atletas"),
 * para o capítulo de Resultados do TCC.
 *
 * O `ChaveamentoPerformanceTest` já media o caminho de ponta a ponta com a fila
 * em `sync`, uma execução por volume. Aqui vão as duas coisas que faltavam:
 *
 * - **repetições**, com média, mínimo e máximo, porque uma execução é uma
 *   observação e não uma medida;
 * - **a fila de verdade**, com o Job indo para o Redis e um worker separado
 *   consumindo, que é o caminho de produção. O tempo medido aí é o que o
 *   organizador espera na tela, incluindo a ida à fila e a espera pelo worker.
 *
 * Cria a própria massa e **apaga tudo que criou no fim**, inclusive se falhar
 * no meio. Ainda assim roda contra o banco de desenvolvimento: se algo sair
 * errado, `php artisan migrate:fresh --seed` devolve a massa de demonstração.
 */
class BenchmarkMatchmaking extends Command
{
    protected $signature = 'matchmaking:benchmark
                            {--volumes=25,50,100,200 : Quantidades de atletas a medir, separadas por vírgula}
                            {--repeticoes=5 : Execuções por volume}
                            {--fila=sync : sync (processa no próprio processo) ou redis (exige worker rodando)}
                            {--espera=120 : Segundos de espera máxima por execução, no modo redis}';

    protected $description = 'Mede o tempo do chaveamento por volume de atletas (RNF03)';

    /** Teto do RNF03, em segundos. */
    private const TETO = 5.0;

    /** @var list<int> ids dos usuários criados, para a limpeza */
    private array $usuariosCriados = [];

    private ?Evento $evento = null;

    public function handle(): int
    {
        $volumes = $this->volumes();
        $repeticoes = max(1, (int) $this->option('repeticoes'));
        $fila = $this->option('fila');

        if (! in_array($fila, ['sync', 'redis'], true)) {
            $this->error('A opção --fila aceita apenas "sync" ou "redis".');

            return self::FAILURE;
        }

        if ($volumes === []) {
            $this->error('Informe ao menos um volume em --volumes.');

            return self::FAILURE;
        }

        if ($fila === 'redis' && ! $this->confirmarWorker()) {
            return self::FAILURE;
        }

        $this->line($this->cabecalho($volumes, $repeticoes, $fila));

        try {
            $this->prepararCenario();

            // A primeira execução paga import do networkx, opcache e pool de
            // conexão. Sem aquecer, esse custo cairia sobre a primeira medição
            // e distorceria a comparação entre volumes.
            $this->info('Aquecendo o caminho (4 atletas, descartado)...');
            $this->semear(4);
            $this->medirUma($fila);

            $resultados = [];

            foreach ($volumes as $volume) {
                $this->semear($volume);
                $tempos = [];

                for ($i = 1; $i <= $repeticoes; $i++) {
                    $this->output->write(sprintf("\r  %d atletas: execução %d de %d...  ", $volume, $i, $repeticoes));
                    $tempos[] = $this->medirUma($fila);
                }

                $this->output->write("\r".str_repeat(' ', 50)."\r");
                $resultados[] = $this->resumir($volume, $tempos);
            }

            $this->relatar($resultados, $fila, $repeticoes);

            return $this->vereditoRnf03($resultados);
        } finally {
            $this->limpar();
        }
    }

    /** @return list<int> */
    private function volumes(): array
    {
        return collect(explode(',', (string) $this->option('volumes')))
            ->map(fn ($v) => (int) trim($v))
            ->filter(fn ($v) => $v >= 2)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    private function confirmarWorker(): bool
    {
        $this->warn('O modo redis exige um worker consumindo a fila:');
        $this->line('    php artisan queue:work redis');

        return $this->confirm('O worker está rodando?', true);
    }

    private function cabecalho(array $volumes, int $repeticoes, string $fila): string
    {
        return sprintf(
            "\nBenchmark do RNF03 | fila: %s | volumes: %s | %d execução(ões) por volume\n",
            $fila,
            implode(', ', $volumes),
            $repeticoes,
        );
    }

    /** Organizador, catálogo e evento próprios, para não encostar na massa de demonstração. */
    private function prepararCenario(): void
    {
        $organizador = $this->criarUsuario('Organizador do Benchmark', TipoConta::Organizador, Sexo::Masculino);

        $this->evento = Evento::create([
            'organizador_id' => $organizador->id,
            'nome' => 'Benchmark RNF03 '.Str::random(6),
            'local' => 'Medição',
            'data_inicio' => now()->addDays(30)->toDateString(),
            'inscricoes_inicio' => now()->subDay(),
            'inscricoes_fim' => now()->addDays(10),
            'status' => StatusEvento::Rascunho,
            'telefone_evento' => '(00) 00000-0000',
        ]);

        $this->evento->modalidades()->attach(Modalidade::query()->take(2)->pluck('id'));
    }

    /**
     * Espalha os atletas por grupos de modalidade e categoria, aproximando um
     * evento amador real: a maioria com cartel baixo, que fecha par dentro do
     * grupo, e alguns com cartel alto, que sobram para a lista de espera por
     * diferença acima do teto. Mesma distribuição do teste de performance.
     */
    private function semear(int $total): void
    {
        $this->limparInscricoes();

        $grupos = $this->grupos();

        for ($i = 0; $i < $total; $i++) {
            [$modalidadeId, $categoria] = $grupos[$i % count($grupos)];

            $atleta = $this->criarUsuario(
                'Atleta Benchmark '.Str::random(8),
                TipoConta::Competidor,
                $categoria->sexo,
            );

            Inscricao::create([
                'evento_id' => $this->evento->id,
                'atleta_id' => $atleta->id,
                'inscrito_por_id' => $atleta->id,
                'modalidade_id' => $modalidadeId,
                'categoria_peso_id' => $categoria->id,
                'status' => StatusInscricao::Confirmada,
                'aceite_termo_aptidao' => true,
                'data_inscricao' => now(),
            ]);
        }
    }

    /** @return list<array{0:int,1:CategoriaPeso}> */
    private function grupos(): array
    {
        $modalidades = $this->evento->modalidades()->pluck('modalidades.id')->all();
        $categorias = CategoriaPeso::whereNull('evento_personalizado_id')->take(3)->get();

        $this->evento->categoriasPeso()->syncWithoutDetaching($categorias->pluck('id'));

        $grupos = [];
        foreach ($modalidades as $modalidadeId) {
            foreach ($categorias as $categoria) {
                $grupos[] = [$modalidadeId, $categoria];
            }
        }

        return $grupos;
    }

    private function criarUsuario(string $nome, TipoConta $tipo, Sexo $sexo): User
    {
        $user = User::create([
            'name' => $nome,
            'email' => Str::uuid().'@benchmark.local',
            'password' => 'SenhaForte1',
            'tipo_conta' => $tipo,
            'cpf' => str_pad((string) random_int(1, 99999999999), 11, '0', STR_PAD_LEFT),
            'data_nascimento' => now()->subYears(25)->toDateString(),
            'sexo' => $sexo,
        ]);

        $this->usuariosCriados[] = $user->id;

        return $user;
    }

    /** Uma execução: dispara e espera concluir, devolvendo o tempo em segundos. */
    private function medirUma(string $fila): float
    {
        $this->prepararParaRodar();

        $inicio = microtime(true);

        if ($fila === 'sync') {
            // Processa no próprio processo, como o teste de performance faz.
            GerarChaveamento::dispatchSync($this->evento);
        } else {
            // Caminho de produção: vai para o Redis e um worker separado
            // consome. O tempo inclui a ida à fila e a espera pelo worker, que
            // é o que o organizador espera na tela.
            Queue::connection('redis')->pushOn(
                'default',
                new GerarChaveamento($this->evento),
            );
            $this->esperarConcluir();
        }

        $duracao = microtime(true) - $inicio;

        $this->evento->refresh();

        if ($this->evento->chaveamento_status !== StatusChaveamento::Concluido) {
            throw new \RuntimeException(sprintf(
                'O chaveamento não concluiu (status: %s). %s',
                $this->evento->chaveamento_status->value,
                $this->evento->chaveamento_erro ?? '',
            ));
        }

        $this->conferirIntegridade();

        return $duracao;
    }

    private function prepararParaRodar(): void
    {
        $this->evento->lutas()->delete();
        $this->evento->atletasEmEspera()->delete();
        $this->evento->update([
            'chaveamento_status' => StatusChaveamento::Processando,
            'chaveamento_iniciado_em' => now(),
            'chaveamento_erro' => null,
        ]);

        // O cache do cartel dura o processo inteiro, e este comando roda muitas
        // vezes em sequência: sem limpar, uma rodada herdaria o cartel da outra.
        CartelDoPerfil::esquecer();
    }

    private function esperarConcluir(): void
    {
        $limite = microtime(true) + (float) $this->option('espera');

        while (microtime(true) < $limite) {
            usleep(20_000);

            $status = DB::table('eventos')->where('id', $this->evento->id)->value('chaveamento_status');

            if (in_array($status, [StatusChaveamento::Concluido->value, StatusChaveamento::Erro->value], true)) {
                return;
            }
        }

        throw new \RuntimeException('O worker não concluiu dentro de --espera. Ele está rodando?');
    }

    /**
     * Guarda contra "rápido porque não fez nada": todo atleta confirmado termina
     * em exatamente uma luta ou na lista de espera.
     */
    private function conferirIntegridade(): void
    {
        $confirmadas = $this->evento->inscricoes()->where('status', StatusInscricao::Confirmada)->count();
        $lutas = $this->evento->lutas()->count();
        $espera = $this->evento->atletasEmEspera()->count();

        if ($lutas * 2 + $espera !== $confirmadas) {
            throw new \RuntimeException(sprintf(
                'Resultado inconsistente: %d confirmadas, %d lutas e %d na espera.',
                $confirmadas, $lutas, $espera,
            ));
        }
    }

    /**
     * @param  list<float>  $tempos
     * @return array{volume:int,media:float,minimo:float,maximo:float,lutas:int,espera:int}
     */
    private function resumir(int $volume, array $tempos): array
    {
        return [
            'volume' => $volume,
            'media' => array_sum($tempos) / count($tempos),
            'minimo' => min($tempos),
            'maximo' => max($tempos),
            'lutas' => $this->evento->lutas()->count(),
            'espera' => $this->evento->atletasEmEspera()->count(),
        ];
    }

    private function relatar(array $resultados, string $fila, int $repeticoes): void
    {
        $this->newLine();
        $this->line(sprintf(
            'Fila: %s | %d execução(ões) por volume | teto do RNF03: %.1f s',
            $fila, $repeticoes, self::TETO,
        ));

        $this->table(
            ['atletas', 'média (s)', 'mín (s)', 'máx (s)', 'lutas', 'espera', 'ms/atleta'],
            array_map(fn ($r) => [
                $r['volume'],
                sprintf('%.3f', $r['media']),
                sprintf('%.3f', $r['minimo']),
                sprintf('%.3f', $r['maximo']),
                $r['lutas'],
                $r['espera'],
                sprintf('%.1f', $r['media'] * 1000 / $r['volume']),
            ], $resultados),
        );

        $this->line('A coluna ms/atleta mostra o custo por atleta: se ela subir com o volume,');
        $this->line('o crescimento não é linear.');
    }

    private function vereditoRnf03(array $resultados): int
    {
        $cinquenta = collect($resultados)->firstWhere('volume', 50);

        if ($cinquenta === null) {
            $this->newLine();
            $this->comment('RNF03 não avaliado: inclua 50 em --volumes para medir a meta.');

            return self::SUCCESS;
        }

        if ($cinquenta['maximo'] >= self::TETO) {
            $this->newLine();
            $this->error(sprintf(
                'RNF03 NÃO cumprido: a pior execução com 50 atletas levou %.3f s, acima do teto de %.1f s.',
                $cinquenta['maximo'], self::TETO,
            ));

            return self::FAILURE;
        }

        $this->newLine();
        $this->info(sprintf(
            'RNF03 cumprido: 50 atletas em %.3f s de média (pior caso %.3f s), contra o teto de %.1f s.',
            $cinquenta['media'], $cinquenta['maximo'], self::TETO,
        ));

        return self::SUCCESS;
    }

    private function limparInscricoes(): void
    {
        if ($this->evento === null) {
            return;
        }

        $this->evento->lutas()->delete();
        $this->evento->atletasEmEspera()->delete();
        $this->evento->inscricoes()->delete();
    }

    /**
     * Apaga tudo que o benchmark criou, e só isso: o evento pelo id, e os
     * usuários pelos ids guardados na criação. O cascade das chaves
     * estrangeiras leva inscrições, lutas e lista de espera junto.
     */
    private function limpar(): void
    {
        if ($this->evento !== null) {
            $this->evento->forceDelete();
            $this->evento = null;
        }

        if ($this->usuariosCriados !== []) {
            User::whereIn('id', $this->usuariosCriados)->forceDelete();
            $this->usuariosCriados = [];
        }
    }
}
