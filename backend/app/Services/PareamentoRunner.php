<?php

namespace App\Services;

use App\Exceptions\MatchmakingException;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

// Ponte com o núcleo Python (matchmaking/). Executa `python -m pareamento` por
// shell-out, passando o payload em JSON no stdin e lendo o resultado do stdout.
class PareamentoRunner
{
    /**
     * @param  list<array{inscricao_id:int,modalidade_id:int,categoria_peso_id:int,cartel:int}>  $inscricoes
     * @return array{lutas:list<array<string,int>>,lista_espera:list<array<string,mixed>>}
     */
    public function executar(array $inscricoes): array
    {
        $payload = json_encode(['inscricoes' => array_values($inscricoes)], JSON_THROW_ON_ERROR);

        $processo = new Process(
            [config('matchmaking.python_bin'), '-m', 'pareamento', (string) config('matchmaking.max_diferenca_cartel')],
            config('matchmaking.working_dir'),
            null,
            $payload,
            config('matchmaking.timeout'),
        );

        try {
            $processo->run();
        } catch (ProcessTimedOutException $e) {
            throw new MatchmakingException('O matchmaking demorou além do tempo limite.', 0, $e);
        }

        if (! $processo->isSuccessful()) {
            throw new MatchmakingException(
                'O núcleo de matchmaking falhou: '.trim($processo->getErrorOutput() ?: $processo->getOutput()),
                0,
                new ProcessFailedException($processo),
            );
        }

        try {
            $resultado = json_decode($processo->getOutput(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new MatchmakingException('Retorno do matchmaking não é um JSON válido.', 0, $e);
        }

        if (! isset($resultado['lutas'], $resultado['lista_espera'])) {
            throw new MatchmakingException('Retorno do matchmaking com formato inesperado.');
        }

        return $resultado;
    }
}
