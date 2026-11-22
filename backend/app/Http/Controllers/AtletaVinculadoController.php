<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\CartelDoPerfil;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AtletaVinculadoController extends Controller
{
    /**
     * Atletas com vínculo ativo com o usuário autenticado como Responsável,
     * cada um com o cartel. Usado na inscrição feita pelo Responsável e na
     * seção "Meus atletas" de Minhas inscrições.
     */
    public function index(Request $request): JsonResponse
    {
        $atletas = $request->user()
            ->atletas()
            ->orderBy('users.name')
            ->get(['users.id', 'users.name', 'users.sexo']);

        $carteis = CartelDoPerfil::paraAtletas($atletas->pluck('id')->all());

        return response()->json($atletas->map(fn (User $atleta) => [
            'id' => $atleta->id,
            'name' => $atleta->name,
            'sexo' => $atleta->sexo,
            'cartel' => $carteis[$atleta->id],
        ]));
    }
}
