<?php

namespace App\Http\Controllers;

use App\Http\Requests\AtualizarMeusDadosRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MeusDadosController extends Controller
{
    public function mostrar(Request $request): JsonResponse
    {
        return response()->json($this->dados($request->user()));
    }

    public function atualizar(AtualizarMeusDadosRequest $request): JsonResponse
    {
        $usuario = $request->user();
        $usuario->update($request->safe()->except('senha_atual'));

        return response()->json($this->dados($usuario->fresh()));
    }

    /**
     * Os dados da própria conta. O CPF fica fora de toda outra resposta da API
     * ($hidden no model) e sai só aqui, para o dono conferir e corrigir.
     */
    private function dados(User $usuario): array
    {
        return [
            'id' => $usuario->id,
            'name' => $usuario->name,
            'email' => $usuario->email,
            'telefone' => $usuario->telefone,
            'cpf' => $usuario->cpf,
            'data_nascimento' => $usuario->data_nascimento?->format('Y-m-d'),
            'sexo' => $usuario->sexo,
            'tipo_conta' => $usuario->tipo_conta,
            'identificacao_travada' => $usuario->identificacaoTravada(),
        ];
    }
}
