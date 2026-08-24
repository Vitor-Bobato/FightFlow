<?php

namespace App\Http\Controllers;

use App\Models\Modalidade;
use Illuminate\Http\JsonResponse;

class ModalidadeController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Modalidade::orderBy('nome')->get());
    }
}
