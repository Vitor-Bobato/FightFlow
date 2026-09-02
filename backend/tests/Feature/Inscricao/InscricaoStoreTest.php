<?php

namespace Tests\Feature\Inscricao;

use App\Enums\StatusEvento;
use App\Models\CategoriaPeso;
use App\Models\Evento;
use App\Models\Inscricao;
use App\Models\Modalidade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InscricaoStoreTest extends TestCase
{
    use RefreshDatabase;

    private Modalidade $modalidade;

    private CategoriaPeso $catMasculino;

    private CategoriaPeso $catFeminino;

    private function tokenHeader(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('auth_token')->plainTextToken];
    }

    private function evento(array $overrides = []): Evento
    {
        $evento = Evento::factory()->create(array_merge([
            'status' => StatusEvento::Publicado,
            'inscricoes_inicio' => now()->subDay(),
            'inscricoes_fim' => now()->addWeek(),
            'data_inicio' => now()->addWeeks(3)->toDateString(),
            'taxa_inscricao' => null,
            'limite_vagas' => null,
        ], $overrides));

        $this->modalidade = Modalidade::firstOrCreate(['nome' => 'Muay Thai']);
        $this->catMasculino = CategoriaPeso::create([
            'nome' => 'Peso Leve', 'sexo' => 'masculino', 'peso_minimo_kg' => 60, 'peso_maximo_kg' => 70,
        ]);
        $this->catFeminino = CategoriaPeso::create([
            'nome' => 'Peso Leve F', 'sexo' => 'feminino', 'peso_minimo_kg' => 55, 'peso_maximo_kg' => 62,
        ]);

        $evento->modalidades()->attach($this->modalidade->id);
        $evento->categoriasPeso()->attach([$this->catMasculino->id, $this->catFeminino->id]);

        return $evento;
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'modalidade_id' => $this->modalidade->id,
            'categoria_peso_id' => $this->catMasculino->id,
            'aceite_termo_aptidao' => true,
        ], $overrides);
    }

    public function test_competidor_se_inscreve_em_evento_gratuito_e_nasce_confirmada(): void
    {
        $evento = $this->evento();
        $atleta = User::factory()->competidor()->create(['sexo' => 'masculino']);

        $response = $this->withHeaders($this->tokenHeader($atleta))
            ->postJson("/api/eventos/{$evento->id}/inscricoes", $this->payload());

        $response->assertCreated()->assertJsonPath('status', 'confirmada');

        $this->assertDatabaseHas('inscricoes', [
            'evento_id' => $evento->id,
            'atleta_id' => $atleta->id,
            'inscrito_por_id' => $atleta->id,
            'status' => 'confirmada',
            'aceite_termo_aptidao' => true,
        ]);
    }

    public function test_evento_pago_nasce_pendente_com_valor_da_taxa(): void
    {
        $evento = $this->evento(['taxa_inscricao' => 80]);
        $atleta = User::factory()->competidor()->create(['sexo' => 'masculino']);

        $response = $this->withHeaders($this->tokenHeader($atleta))
            ->postJson("/api/eventos/{$evento->id}/inscricoes", $this->payload());

        $response->assertCreated()->assertJsonPath('status', 'pendente');
        $this->assertDatabaseHas('inscricoes', [
            'evento_id' => $evento->id,
            'atleta_id' => $atleta->id,
            'status' => 'pendente',
            'valor_taxa' => 80.00,
        ]);
    }

    public function test_rejeita_inscricao_sem_aceite_do_termo(): void
    {
        $evento = $this->evento();
        $atleta = User::factory()->competidor()->create(['sexo' => 'masculino']);

        $response = $this->withHeaders($this->tokenHeader($atleta))
            ->postJson("/api/eventos/{$evento->id}/inscricoes", $this->payload(['aceite_termo_aptidao' => false]));

        $response->assertUnprocessable()->assertJsonValidationErrors(['aceite_termo_aptidao']);
    }

    public function test_rejeita_inscricao_com_janela_de_inscricoes_fechada(): void
    {
        $evento = $this->evento([
            'inscricoes_inicio' => now()->subWeeks(3),
            'inscricoes_fim' => now()->subWeek(),
        ]);
        $atleta = User::factory()->competidor()->create(['sexo' => 'masculino']);

        $response = $this->withHeaders($this->tokenHeader($atleta))
            ->postJson("/api/eventos/{$evento->id}/inscricoes", $this->payload());

        $response->assertUnprocessable()->assertJsonValidationErrors(['evento']);
    }

    public function test_rejeita_categoria_de_sexo_diferente_do_atleta(): void
    {
        $evento = $this->evento();
        $atleta = User::factory()->competidor()->create(['sexo' => 'masculino']);

        $response = $this->withHeaders($this->tokenHeader($atleta))
            ->postJson("/api/eventos/{$evento->id}/inscricoes", $this->payload([
                'categoria_peso_id' => $this->catFeminino->id,
            ]));

        $response->assertUnprocessable()->assertJsonValidationErrors(['categoria_peso_id']);
    }

    public function test_rejeita_modalidade_que_o_evento_nao_oferece(): void
    {
        $evento = $this->evento();
        $outraModalidade = Modalidade::firstOrCreate(['nome' => 'Boxe']);
        $atleta = User::factory()->competidor()->create(['sexo' => 'masculino']);

        $response = $this->withHeaders($this->tokenHeader($atleta))
            ->postJson("/api/eventos/{$evento->id}/inscricoes", $this->payload([
                'modalidade_id' => $outraModalidade->id,
            ]));

        $response->assertUnprocessable()->assertJsonValidationErrors(['modalidade_id']);
    }

    public function test_rejeita_segunda_inscricao_ativa_no_mesmo_evento(): void
    {
        $evento = $this->evento();
        $atleta = User::factory()->competidor()->create(['sexo' => 'masculino']);
        $this->withHeaders($this->tokenHeader($atleta))
            ->postJson("/api/eventos/{$evento->id}/inscricoes", $this->payload())
            ->assertCreated();

        $response = $this->withHeaders($this->tokenHeader($atleta))
            ->postJson("/api/eventos/{$evento->id}/inscricoes", $this->payload());

        $response->assertUnprocessable()->assertJsonValidationErrors(['atleta_id']);
    }

    public function test_permite_reinscrever_depois_de_cancelar(): void
    {
        $evento = $this->evento();
        $atleta = User::factory()->competidor()->create(['sexo' => 'masculino']);
        $inscricao = Inscricao::factory()->for($evento)->create([
            'atleta_id' => $atleta->id,
            'inscrito_por_id' => $atleta->id,
            'modalidade_id' => $this->modalidade->id,
            'categoria_peso_id' => $this->catMasculino->id,
        ]);
        $this->withHeaders($this->tokenHeader($atleta))
            ->patchJson("/api/inscricoes/{$inscricao->id}/cancelar")
            ->assertOk();

        $response = $this->withHeaders($this->tokenHeader($atleta))
            ->postJson("/api/eventos/{$evento->id}/inscricoes", $this->payload());

        $response->assertCreated();
        $this->assertDatabaseCount('inscricoes', 2);
    }

    public function test_responsavel_inscreve_atleta_vinculado(): void
    {
        $evento = $this->evento();
        $responsavel = User::factory()->responsavel()->create();
        $atleta = User::factory()->competidor()->create(['sexo' => 'masculino']);
        $responsavel->atletas()->attach($atleta->id);

        $response = $this->withHeaders($this->tokenHeader($responsavel))
            ->postJson("/api/eventos/{$evento->id}/inscricoes", $this->payload(['atleta_id' => $atleta->id]));

        $response->assertCreated();
        $this->assertDatabaseHas('inscricoes', [
            'atleta_id' => $atleta->id,
            'inscrito_por_id' => $responsavel->id,
        ]);
    }

    public function test_responsavel_nao_inscreve_atleta_sem_vinculo(): void
    {
        $evento = $this->evento();
        $responsavel = User::factory()->responsavel()->create();
        $atleta = User::factory()->competidor()->create(['sexo' => 'masculino']);

        $response = $this->withHeaders($this->tokenHeader($responsavel))
            ->postJson("/api/eventos/{$evento->id}/inscricoes", $this->payload(['atleta_id' => $atleta->id]));

        $response->assertForbidden();
    }

    public function test_organizador_nao_pode_se_inscrever(): void
    {
        $evento = $this->evento();
        $organizador = User::factory()->organizador()->create(['sexo' => 'masculino']);

        $response = $this->withHeaders($this->tokenHeader($organizador))
            ->postJson("/api/eventos/{$evento->id}/inscricoes", $this->payload());

        $response->assertForbidden();
    }

    public function test_atletas_vinculados_lista_so_os_com_vinculo_ativo(): void
    {
        $responsavel = User::factory()->responsavel()->create();
        $ativo = User::factory()->competidor()->create(['sexo' => 'masculino']);
        $removido = User::factory()->competidor()->create(['sexo' => 'feminino']);
        $responsavel->atletas()->attach([$ativo->id, $removido->id]);
        $responsavel->atletas()->updateExistingPivot($removido->id, ['deleted_at' => now()]);

        $response = $this->withHeaders($this->tokenHeader($responsavel))->getJson('/api/atletas-vinculados');

        $response->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $ativo->id)
            ->assertJsonPath('0.sexo', 'masculino');
    }

    public function test_responsavel_nao_inscreve_atleta_com_vinculo_removido(): void
    {
        $evento = $this->evento();
        $responsavel = User::factory()->responsavel()->create();
        $atleta = User::factory()->competidor()->create(['sexo' => 'masculino']);
        $responsavel->atletas()->attach($atleta->id);
        $responsavel->atletas()->updateExistingPivot($atleta->id, ['deleted_at' => now()]);

        $response = $this->withHeaders($this->tokenHeader($responsavel))
            ->postJson("/api/eventos/{$evento->id}/inscricoes", $this->payload(['atleta_id' => $atleta->id]));

        $response->assertForbidden();
    }

    public function test_minhas_inscricoes_lista_as_do_atleta_e_dos_vinculados(): void
    {
        $evento = $this->evento();
        $responsavel = User::factory()->responsavel()->create();
        $atleta = User::factory()->competidor()->create(['sexo' => 'masculino']);
        $responsavel->atletas()->attach($atleta->id);
        $outroAtleta = User::factory()->competidor()->create(['sexo' => 'masculino']);

        Inscricao::factory()->for($evento)->create([
            'atleta_id' => $atleta->id, 'inscrito_por_id' => $responsavel->id,
            'modalidade_id' => $this->modalidade->id, 'categoria_peso_id' => $this->catMasculino->id,
        ]);
        Inscricao::factory()->for($evento)->create([
            'atleta_id' => $outroAtleta->id, 'inscrito_por_id' => $outroAtleta->id,
            'modalidade_id' => $this->modalidade->id, 'categoria_peso_id' => $this->catMasculino->id,
        ]);

        $response = $this->withHeaders($this->tokenHeader($responsavel))->getJson('/api/minhas-inscricoes');

        $response->assertOk()->assertJsonCount(1)->assertJsonPath('0.atleta_id', $atleta->id);
    }

    public function test_organizador_ve_inscricoes_do_proprio_evento(): void
    {
        $evento = $this->evento();
        $organizador = $evento->organizador;
        $atleta = User::factory()->competidor()->create(['sexo' => 'masculino']);
        Inscricao::factory()->for($evento)->create([
            'atleta_id' => $atleta->id, 'inscrito_por_id' => $atleta->id,
            'modalidade_id' => $this->modalidade->id, 'categoria_peso_id' => $this->catMasculino->id,
        ]);

        $response = $this->withHeaders($this->tokenHeader($organizador))
            ->getJson("/api/eventos/{$evento->id}/inscricoes");

        $response->assertOk()
            ->assertJsonCount(1)
            // o sexo do atleta é exposto para a tela de luta casada agrupar por sexo (RF03)
            ->assertJsonPath('0.atleta.sexo', 'masculino');
    }

    public function test_outro_organizador_nao_ve_inscricoes_do_evento(): void
    {
        $evento = $this->evento();
        $intruso = User::factory()->organizador()->create();

        $response = $this->withHeaders($this->tokenHeader($intruso))
            ->getJson("/api/eventos/{$evento->id}/inscricoes");

        $response->assertForbidden();
    }
}
