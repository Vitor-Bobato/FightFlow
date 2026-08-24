<?php

namespace App\Http\Controllers;

use App\Models\CategoriaPeso;
use Illuminate\Http\JsonResponse;

class CategoriaPesoController extends Controller
{
    public function index(): JsonResponse
    {
        $categorias = CategoriaPeso::whereNull('evento_personalizado_id')
            ->orderBy('sexo')
            ->orderBy('peso_maximo_kg')
            ->get();

        return response()->json($categorias);
    }
}
