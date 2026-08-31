<?php

namespace Tests\Fakes;

use App\Services\PareamentoRunner;

// Substitui o núcleo Python nos testes que não querem exercitar o shell-out.
class PareamentoRunnerFake extends PareamentoRunner
{
    public array $resultado = ['lutas' => [], 'lista_espera' => []];

    public ?array $payloadRecebido = null;

    public ?\Throwable $erro = null;

    public function executar(array $inscricoes): array
    {
        $this->payloadRecebido = $inscricoes;

        if ($this->erro) {
            throw $this->erro;
        }

        return $this->resultado;
    }
}
