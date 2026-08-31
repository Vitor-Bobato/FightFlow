<?php

namespace Tests\Feature\Chaveamento;

use App\Enums\StatusEvento;
use App\Enums\StatusInscricao;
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
        string $sexo = 'masculino',
        StatusInscricao $status = StatusInscricao::Confirmada,
        ?string $nome = null,
    ): Inscricao {
        $atleta = User::factory()->competidor()->create([
            'name' => $nome ?? fake()->name(),
            'sexo' => $sexo,
            'cartel' => $cartel,
            'vitorias' => $cartel,
            'derrotas' => 0,
            'empates' => 0,
        ]);

        return Inscricao::factory()->create([
            'evento_id' => $this->evento->id,
            'atleta_id' => $atleta->id,
            'inscrito_por_id' => $atleta->id,
            'modalidade_id' => ($modalidade ?? $this->muayThai)->id,
            'categoria_peso_id' => ($categoria ?? $this->leveM)->id,
            'status' => $status,
        ]);
    }
}
