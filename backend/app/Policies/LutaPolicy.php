<?php

namespace App\Policies;

use App\Models\Luta;
use App\Models\User;

class LutaPolicy
{
    // Confirmar ou negar a luta, registrar o resultado e remover luta casada são
    // todos ações do organizador dono do evento.
    public function gerenciar(User $user, Luta $luta): bool
    {
        return $user->id === $luta->evento->organizador_id;
    }
}
