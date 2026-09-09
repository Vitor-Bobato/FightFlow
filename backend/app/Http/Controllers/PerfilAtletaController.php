<?php

namespace App\Http\Controllers;

use App\Enums\TipoConta;
use App\Http\Resources\PerfilAtletaResource;
use App\Models\User;
use App\Support\CartelDoPerfil;

class PerfilAtletaController extends Controller
{
    /**
     * Perfil público do atleta (RF08). Sem autenticação.
     * Só quem compete (competidor ou competidor_responsavel) tem perfil.
     */
    public function mostrar(User $atleta): PerfilAtletaResource
    {
        abort_unless(
            in_array($atleta->tipo_conta, [TipoConta::Competidor, TipoConta::CompetidorResponsavel], true),
            404,
        );

        $lutas = CartelDoPerfil::lutas($atleta);

        return new PerfilAtletaResource([
            'atleta' => $atleta,
            'cartel' => CartelDoPerfil::contar($lutas, $atleta),
            'lutas' => $lutas,
        ]);
    }
}
