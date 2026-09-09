<?php

namespace Tests\Feature\Chaveamento;

use App\Enums\OrigemLuta;
use App\Enums\ResultadoLuta;
use App\Enums\StatusEvento;
use App\Enums\StatusInscricao;
use App\Enums\StatusLuta;
use App\Models\CategoriaPeso;
use App\Models\Evento;
use App\Models\Inscricao;
use App\Models\Modalidade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class ChaveamentoTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $organizador;

    protected Evento $evento;

    protected Modalidade $muayThai;

    protected Modalidade $boxe;

    protected CategoriaPeso $leveM;

    protected CategoriaPeso $medioM;

    protected CategoriaPeso $leveF;

    // Evento já ocorrido onde o histórico de cartel dos atletas é fabricado.
    private ?Evento $eventoPassado = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organizador = User::factory()->organizador()->create();

        $this->muayThai = Modalidade::firstOrCreate(['nome' => 'Muay Thai']);
        $this->boxe = Modalidade::firstOrCreate(['nome' => 'Boxe']);

        $this->leveM = CategoriaPeso::create(['nome' => 'Peso Leve M', 'sexo' => 'masculino', 'peso_minimo_kg' => 60, 'peso_maximo_kg' => 70]);
        $this->medioM = CategoriaPeso::create(['nome' => 'Peso Médio M', 'sexo' => 'masculino', 'peso_minimo_kg' => 70, 'peso_maximo_kg' => 80]);
        $this->leveF = CategoriaPeso::create(['nome' => 'Peso Leve F', 'sexo' => 'feminino', 'peso_minimo_kg' => 52, 'peso_maximo_kg' => 60]);

        $this->evento = Evento::factory()->create([
            'organizador_id' => $this->organizador->id,
            'status' => StatusEvento::Publicado,
            'taxa_inscricao' => null,
        ]);
        $this->evento->modalidades()->sync([$this->muayThai->id, $this->boxe->id]);
        $this->evento->categoriasPeso()->sync([$this->leveM->id, $this->medioM->id, $this->leveF->id]);
    }

    protected function auth(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('t')->plainTextToken];
    }

    protected function inscrever(
        ?Modalidade $modalidade = null,
        ?CategoriaPeso $categoria = null,
        int $cartel = 0,
        int $derrotas = 0,
        string $sexo = 'masculino',
        StatusInscricao $status = StatusInscricao::Confirmada,
        ?string $nome = null,
    ): Inscricao {
        $atleta = User::factory()->competidor()->create([
            'name' => $nome ?? fake()->name(),
            'sexo' => $sexo,
        ]);

        // Não há mais cartel declarado (RF08, opção C): o número vem das lutas
        // do FightFlow. Quando o teste pede um cartel, fabricamos esse histórico.
        if ($cartel > 0 || $derrotas > 0) {
            $this->darHistorico($atleta, $cartel, $derrotas, $sexo);
        }

        return Inscricao::factory()->create([
            'evento_id' => $this->evento->id,
            'atleta_id' => $atleta->id,
            'inscrito_por_id' => $atleta->id,
            'modalidade_id' => ($modalidade ?? $this->muayThai)->id,
            'categoria_peso_id' => ($categoria ?? $this->leveM)->id,
            'status' => $status,
        ]);
    }

    /**
     * Dá ao atleta um histórico real no FightFlow: lutas confirmadas, com
     * resultado, num evento já ocorrido. É de onde o cartel é derivado.
     */
    protected function darHistorico(User $atleta, int $vitorias, int $derrotas = 0, string $sexo = 'masculino'): void
    {
        $categoria = $sexo === 'feminino' ? $this->leveF : $this->leveM;

        $evento = $this->eventoPassado ??= Evento::factory()->create([
            'organizador_id' => $this->organizador->id,
            'status' => StatusEvento::Publicado,
            'data_inicio' => now()->subMonth()->toDateString(),
        ]);

        $rival = User::factory()->competidor()->create(['sexo' => $sexo]);
        $inscricaoRival = $this->inscricaoNoPassado($rival, $categoria);
        $inscricaoAtleta = $this->inscricaoNoPassado($atleta, $categoria);

        $registrar = fn (ResultadoLuta $resultado) => $evento->lutas()->create([
            'inscricao_a_id' => $inscricaoAtleta->id,
            'inscricao_b_id' => $inscricaoRival->id,
            'modalidade_id' => $this->muayThai->id,
            'categoria_peso_id' => $categoria->id,
            'diferenca_cartel' => 0,
            'origem' => OrigemLuta::Algoritmo,
            'status' => StatusLuta::Confirmada,
            'resultado' => $resultado,
        ]);

        for ($i = 0; $i < $vitorias; $i++) {
            $registrar(ResultadoLuta::AtletaA);
        }
        for ($i = 0; $i < $derrotas; $i++) {
            $registrar(ResultadoLuta::AtletaB);
        }
    }

    private function inscricaoNoPassado(User $atleta, CategoriaPeso $categoria): Inscricao
    {
        return Inscricao::factory()->create([
            'evento_id' => $this->eventoPassado->id,
            'atleta_id' => $atleta->id,
            'inscrito_por_id' => $atleta->id,
            'modalidade_id' => $this->muayThai->id,
            'categoria_peso_id' => $categoria->id,
            'status' => StatusInscricao::Confirmada,
        ]);
    }
}
