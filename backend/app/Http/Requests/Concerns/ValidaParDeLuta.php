<?php

namespace App\Http\Requests\Concerns;

use App\Enums\StatusInscricao;
use App\Models\Evento;
use App\Models\Inscricao;
use Illuminate\Contracts\Validation\Validator;

/**
 * Validação compartilhada por quem monta um par de luta à mão: a luta casada
 * (RF03) e a edição de uma luta já estabelecida (RF05, 2026-10-05).
 *
 * As duas ignoram categoria de peso e cartel de propósito — é o organizador
 * decidindo —, mas as duas precisam das mesmas garantias mínimas: inscrições
 * reais, confirmadas, daquele evento, de atletas do mesmo sexo, e modalidade
 * que o evento oferece.
 */
trait ValidaParDeLuta
{
    protected function validarPar(Validator $validator, Evento $evento): void
    {
        $inscricoes = Inscricao::whereIn('id', [$this->input('inscricao_a_id'), $this->input('inscricao_b_id')])
            ->where('evento_id', $evento->id)
            ->where('status', StatusInscricao::Confirmada)
            ->with('atleta:id,sexo')
            ->get();

        if ($inscricoes->count() < 2) {
            $validator->errors()->add(
                'inscricoes',
                'As duas inscrições precisam existir, estar confirmadas e pertencer a este evento.',
            );

            return;
        }

        // O recorte por sexo fica, porque as categorias de peso são segregadas
        // por sexo e uma luta entre sexos não existe no escopo do sistema.
        if ($inscricoes->pluck('atleta.sexo')->unique()->count() > 1) {
            $validator->errors()->add('inscricoes', 'A luta precisa ser entre atletas do mesmo sexo.');
        }

        if (! $evento->modalidades()->whereKey($this->input('modalidade_id'))->exists()) {
            $validator->errors()->add('modalidade_id', 'Modalidade não oferecida por este evento.');
        }
    }
}
