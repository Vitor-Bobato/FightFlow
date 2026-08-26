<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AtletaVinculadoController extends Controller
{
    /**
     * Atletas com vínculo ativo com o usuário autenticado como Responsável.
     * Usado no fluxo de inscrição feita pelo Responsável.
     */
    public function index(Request $request): JsonResponse
    {
        $atletas = $request->user()
            ->atletas()
            ->get(['users.id', 'users.name', 'users.sexo']);

        return response()->json($atletas);
    }
}
