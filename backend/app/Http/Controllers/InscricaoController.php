<?php

namespace App\Http\Controllers;

use App\Enums\StatusInscricao;
use App\Http\Requests\CancelarInscricaoRequest;
use App\Http\Requests\StoreInscricaoRequest;
use App\Models\Evento;
use App\Models\Inscricao;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class InscricaoController extends Controller
{
    public function store(StoreInscricaoRequest $request, Evento $evento): JsonResponse
    {
        $atletaId = (int) $request->input('atleta_id', $request->user()->id);
        $gratuito = is_null($evento->taxa_inscricao) || (float) $evento->taxa_inscricao === 0.0;

        if ($gratuito && $this->vagasEsgotadas($evento)) {
            throw ValidationException::withMessages([
                'evento' => 'As vagas para este evento estão esgotadas.',
            ]);
        }

        $inscricao = Inscricao::create([
            'evento_id' => $evento->id,
            'atleta_id' => $atletaId,
            'inscrito_por_id' => $request->user()->id,
            'modalidade_id' => $request->input('modalidade_id'),
            'categoria_peso_id' => $request->input('categoria_peso_id'),
            'status' => $gratuito ? StatusInscricao::Confirmada : StatusInscricao::Pendente,
            'aceite_termo_aptidao' => true,
            'data_inscricao' => now(),
            'academia_declarada' => $request->input('academia_declarada'),
            'valor_taxa' => $evento->taxa_inscricao,
        ]);

        return response()->json(
            $inscricao->load(['evento', 'atleta:id,name', 'modalidade', 'categoriaPeso']),
            201,
        );
    }

    public function minhas(Request $request): JsonResponse
    {
        $user = $request->user();
        $atletaIds = $user->atletas()->pluck('users.id')->push($user->id);

        $inscricoes = Inscricao::where(function ($query) use ($atletaIds, $user) {
            $query->whereIn('atleta_id', $atletaIds)
                ->orWhere('inscrito_por_id', $user->id);
        })
            ->with(['evento', 'modalidade', 'categoriaPeso', 'atleta:id,name', 'canceladaPor:id,name'])
            ->orderByDesc('data_inscricao')
            ->get();

        return response()->json($inscricoes);
    }

    public function verInscricoesDoEvento(Evento $evento): JsonResponse
    {
        Gate::authorize('verInscricoes', $evento);

        $inscricoes = $evento->inscricoes()
            ->with(['atleta:id,name,sexo', 'modalidade', 'categoriaPeso', 'inscritoPor:id,name', 'canceladaPor:id,name'])
            ->orderByDesc('data_inscricao')
            ->get();

        return response()->json($inscricoes);
    }

    public function cancelar(CancelarInscricaoRequest $request, Inscricao $inscricao): JsonResponse
    {
        Gate::authorize('cancelar', $inscricao);

        if ($inscricao->status === StatusInscricao::Cancelada) {
            throw ValidationException::withMessages([
                'status' => 'Esta inscrição já está cancelada.',
            ]);
        }

        // Depois do evento a inscrição é registro do que aconteceu, para o atleta,
        // o responsável e o organizador. No dia do evento ainda dá para desistir.
        if ($inscricao->evento->jaOcorreu()) {
            throw ValidationException::withMessages([
                'status' => 'Este evento já aconteceu, então a inscrição não pode mais ser cancelada.',
            ]);
        }

        $user = $request->user();
        $cancelaComoOrganizador = $user->id === $inscricao->evento->organizador_id
            && $user->id !== $inscricao->atleta_id;

        if ($cancelaComoOrganizador && $inscricao->status !== StatusInscricao::Confirmada) {
            throw ValidationException::withMessages([
                'status' => 'O organizador só cancela inscrições confirmadas.',
            ]);
        }

        $inscricao->update([
            'status' => StatusInscricao::Cancelada,
            'cancelada_em' => now(),
            'cancelada_por_id' => $user->id,
            'motivo_cancelamento' => $request->input('motivo_cancelamento'),
        ]);

        return response()->json($inscricao->load(['evento', 'atleta:id,name', 'canceladaPor:id,name']));
    }

    public function confirmarPagamento(Inscricao $inscricao): JsonResponse
    {
        Gate::authorize('confirmarPagamento', $inscricao);

        if ($inscricao->status !== StatusInscricao::Pendente) {
            throw ValidationException::withMessages([
                'status' => 'Só inscrições pendentes podem ser confirmadas.',
            ]);
        }

        if ($this->vagasEsgotadas($inscricao->evento)) {
            throw ValidationException::withMessages([
                'evento' => 'As vagas confirmadas para este evento estão esgotadas.',
            ]);
        }

        $inscricao->update([
            'status' => StatusInscricao::Confirmada,
            'pagamento_confirmado_em' => now(),
        ]);

        return response()->json($inscricao->load(['evento', 'atleta:id,name']));
    }

    private function vagasEsgotadas(Evento $evento): bool
    {
        if (is_null($evento->limite_vagas)) {
            return false;
        }

        $confirmadas = $evento->inscricoes()
            ->where('status', StatusInscricao::Confirmada)
            ->count();

        return $confirmadas >= $evento->limite_vagas;
    }
}
