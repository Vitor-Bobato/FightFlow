<?php

namespace App\Policies;

use App\Enums\TipoConta;
use App\Models\Evento;
use App\Models\User;

class EventoPolicy
{
    /**
     * `GET /api/eventos` e o painel do organizador, nao um catalogo: devolve so
     * os eventos de quem pediu. Quem nao organiza nao tem o que ver ali, e o
     * mural publico (`/api/eventos-publicos`) e o caminho de quem so consulta.
     */
    public function viewAny(User $user): bool
    {
        return $user->tipo_conta === TipoConta::Organizador;
    }

    public function view(User $user, Evento $evento): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->tipo_conta === TipoConta::Organizador;
    }

    public function update(User $user, Evento $evento): bool
    {
        return $user->id === $evento->organizador_id;
    }

    public function delete(User $user, Evento $evento): bool
    {
        return $user->id === $evento->organizador_id;
    }

    public function verInscricoes(User $user, Evento $evento): bool
    {
        return $user->id === $evento->organizador_id;
    }

    public function gerarChaveamento(User $user, Evento $evento): bool
    {
        return $user->id === $evento->organizador_id;
    }
}
