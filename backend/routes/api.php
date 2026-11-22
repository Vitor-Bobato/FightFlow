<?php

use App\Http\Controllers\AtletaVinculadoController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoriaPesoController;
use App\Http\Controllers\ChaveamentoController;
use App\Http\Controllers\EventoController;
use App\Http\Controllers\EventoPublicoController;
use App\Http\Controllers\InscricaoController;
use App\Http\Controllers\LutaController;
use App\Http\Controllers\MeusDadosController;
use App\Http\Controllers\ModalidadeController;
use App\Http\Controllers\PerfilAtletaController;
use Illuminate\Support\Facades\Route;

Route::get('/test', function () {
    return response()->json(['status' => 'ok', 'message' => 'FightFlow backend rodando']);
});

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
// Mesmo cuidado do login: sem limite, dá para bombardear a caixa de entrada de
// alguém pedindo link de recuperação, e para tentar o token de redefinição em
// força bruta.
Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:6,1');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:6,1');
Route::get('/eventos-publicos', [EventoPublicoController::class, 'index']);
Route::get('/eventos-publicos/{evento}', [EventoPublicoController::class, 'mostrar']);
Route::get('/modalidades', [ModalidadeController::class, 'index']);
Route::get('/atletas/{atleta}', [PerfilAtletaController::class, 'mostrar']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/meus-dados', [MeusDadosController::class, 'mostrar']);
    // A troca de e-mail confere a senha atual, então o salvar tem o mesmo
    // limite do login contra tentativa em força bruta.
    Route::put('/meus-dados', [MeusDadosController::class, 'atualizar'])->middleware('throttle:6,1');
    Route::apiResource('eventos', EventoController::class);
    Route::get('/categorias-peso', [CategoriaPesoController::class, 'index']);

    Route::get('/atletas-vinculados', [AtletaVinculadoController::class, 'index']);
    Route::post('/eventos/{evento}/inscricoes', [InscricaoController::class, 'store']);
    Route::get('/eventos/{evento}/inscricoes', [InscricaoController::class, 'verInscricoesDoEvento']);
    Route::get('/minhas-inscricoes', [InscricaoController::class, 'minhas']);
    Route::patch('/inscricoes/{inscricao}/cancelar', [InscricaoController::class, 'cancelar']);
    Route::patch('/inscricoes/{inscricao}/pagamento', [InscricaoController::class, 'confirmarPagamento']);

    Route::post('/eventos/{evento}/chaveamento', [ChaveamentoController::class, 'disparar']);
    Route::get('/eventos/{evento}/chaveamento', [ChaveamentoController::class, 'mostrar']);
    Route::patch('/eventos/{evento}/chaveamento/publicacao', [ChaveamentoController::class, 'publicacao']);
    Route::patch('/eventos/{evento}/chaveamento/trava', [ChaveamentoController::class, 'trava']);
    Route::patch('/eventos/{evento}/inscricoes/reabertura', [ChaveamentoController::class, 'reabrirInscricoes']);
    Route::post('/eventos/{evento}/lutas-casadas', [ChaveamentoController::class, 'criarLutaCasada']);

    Route::patch('/lutas/{luta}/confirmacao', [LutaController::class, 'confirmar']);
    Route::patch('/lutas/{luta}/resultado', [LutaController::class, 'registrarResultado']);
    Route::patch('/lutas/{luta}', [LutaController::class, 'editar']);
    Route::delete('/lutas/{luta}', [LutaController::class, 'removerCasada']);
});
