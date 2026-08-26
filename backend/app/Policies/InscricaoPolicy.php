<?php

namespace App\Policies;

use App\Models\Inscricao;
use App\Models\User;

class InscricaoPolicy
{
    public function cancelar(User $user, Inscricao $inscricao): bool
    {
        if ($user->id === $inscricao->atleta_id) {
            return true;
        }

        if ($user->id === $inscricao->evento->organizador_id) {
            return true;
        }

        return $user->atletas()->whereKey($inscricao->atleta_id)->exists();
    }

    public function confirmarPagamento(User $user, Inscricao $inscricao): bool
    {
        return $user->id === $inscricao->evento->organizador_id;
    }
}
