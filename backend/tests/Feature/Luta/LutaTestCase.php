<?php

namespace Tests\Feature\Luta;

use App\Enums\OrigemLuta;
use App\Enums\StatusEvento;
use App\Enums\StatusInscricao;
use App\Enums\StatusLuta;
use App\Models\CategoriaPeso;
use App\Models\Evento;
use App\Models\Inscricao;
use App\Models\Luta;
use App\Models\Modalidade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class LutaTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $organizador;

    protected Evento $evento;

    protected Modalidade $muayThai;

    protected CategoriaPeso $leveM;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organizador = User::factory()->organizador()->create();
        $this->muayThai = Modalidade::firstOrCreate(['nome' => 'Muay Thai']);
        $this->leveM = CategoriaPeso::create(['nome' => 'Peso Leve M', 'sexo' => 'masculino', 'peso_minimo_kg' => 60, 'peso_maximo_kg' => 70]);

        $this->evento = Evento::factory()->create([
            'organizador_id' => $this->organizador->id,
            'status' => StatusEvento::Publicado,
            'taxa_inscricao' => null,
        ]);
        $this->evento->modalidades()->sync([$this->muayThai->id]);
        $this->evento->categoriasPeso()->sync([$this->leveM->id]);
    }

    protected function auth(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('t')->plainTextToken];
    }

    // Move o evento para ontem: o resultado só pode ser registrado a partir do
    // dia seguinte ao evento.
    protected function eventoJaOcorreu(): void
    {
        $this->evento->update(['data_inicio' => now()->subDay()->toDateString()]);
    }

    protected function inscrever(): Inscricao
    {
        $atleta = User::factory()->competidor()->create(['sexo' => 'masculino']);

        return Inscricao::factory()->create([
            'evento_id' => $this->evento->id,
            'atleta_id' => $atleta->id,
            'inscrito_por_id' => $atleta->id,
            'modalidade_id' => $this->muayThai->id,
            'categoria_peso_id' => $this->leveM->id,
            'status' => StatusInscricao::Confirmada,
        ]);
    }

    protected function criarLuta(StatusLuta $status = StatusLuta::Pendente): Luta
    {
        return $this->evento->lutas()->create([
            'inscricao_a_id' => $this->inscrever()->id,
            'inscricao_b_id' => $this->inscrever()->id,
            'modalidade_id' => $this->muayThai->id,
            'categoria_peso_id' => $this->leveM->id,
            'diferenca_cartel' => 0,
            'origem' => OrigemLuta::Algoritmo,
            'status' => $status,
        ]);
    }
}
