<?php

namespace Tests\Feature\Inscricao;

use App\Enums\StatusEvento;
use App\Models\CategoriaPeso;
use App\Models\Evento;
use App\Models\Inscricao;
use App\Models\Modalidade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InscricaoCancelamentoTest extends TestCase
{
    use RefreshDatabase;

    private function tokenHeader(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('auth_token')->plainTextToken];
    }

    private function inscricao(array $overrides = []): Inscricao
    {
        $evento = Evento::factory()->create(array_merge([
            'status' => StatusEvento::Publicado,
            'inscricoes_inicio' => now()->subDay(),
            'inscricoes_fim' => now()->addWeek(),
            'taxa_inscricao' => null,
            'limite_vagas' => null,
        ], $overrides['evento'] ?? []));

        $modalidade = Modalidade::firstOrCreate(['nome' => 'Muay Thai']);
        $categoria = CategoriaPeso::create([
            'nome' => 'Peso Leve', 'sexo' => 'masculino', 'peso_minimo_kg' => 60, 'peso_maximo_kg' => 70,
        ]);
        $evento->modalidades()->attach($modalidade->id);
        $evento->categoriasPeso()->attach($categoria->id);

        $atleta = $overrides['atleta'] ?? User::factory()->competidor()->create(['sexo' => 'masculino']);

        return Inscricao::factory()->for($evento)->create(array_merge([
            'atleta_id' => $atleta->id,
            'inscrito_por_id' => $atleta->id,
            'modalidade_id' => $modalidade->id,
            'categoria_peso_id' => $categoria->id,
        ], $overrides['inscricao'] ?? []));
    }

    public function test_atleta_cancela_a_propria_inscricao_sem_motivo(): void
    {
        $inscricao = $this->inscricao();
        $atleta = $inscricao->atleta;

        $response = $this->withHeaders($this->tokenHeader($atleta))
            ->patchJson("/api/inscricoes/{$inscricao->id}/cancelar");

        $response->assertOk()->assertJsonPath('status', 'cancelada');
        $this->assertDatabaseHas('inscricoes', [
            'id' => $inscricao->id,
            'status' => 'cancelada',
            'cancelada_por_id' => $atleta->id,
            'motivo_cancelamento' => null,
        ]);
        $this->assertNotNull($inscricao->fresh()->cancelada_em);
    }

    public function test_responsavel_vinculado_cancela_inscricao_do_atleta(): void
    {
        $responsavel = User::factory()->responsavel()->create();
        $atleta = User::factory()->competidor()->create(['sexo' => 'masculino']);
        $responsavel->atletas()->attach($atleta->id);
        $inscricao = $this->inscricao(['atleta' => $atleta]);

        $response = $this->withHeaders($this->tokenHeader($responsavel))
            ->patchJson("/api/inscricoes/{$inscricao->id}/cancelar");

        $response->assertOk()->assertJsonPath('status', 'cancelada');
    }

    public function test_organizador_cancela_inscricao_confirmada_com_motivo(): void
    {
        $inscricao = $this->inscricao(['inscricao' => ['status' => 'confirmada']]);
        $organizador = $inscricao->evento->organizador;

        $response = $this->withHeaders($this->tokenHeader($organizador))
            ->patchJson("/api/inscricoes/{$inscricao->id}/cancelar", [
                'motivo_cancelamento' => 'Evento lotou.',
            ]);

        $response->assertOk()->assertJsonPath('status', 'cancelada');
        $this->assertDatabaseHas('inscricoes', [
            'id' => $inscricao->id,
            'cancelada_por_id' => $organizador->id,
            'motivo_cancelamento' => 'Evento lotou.',
        ]);
    }

    public function test_organizador_nao_cancela_sem_motivo(): void
    {
        $inscricao = $this->inscricao(['inscricao' => ['status' => 'confirmada']]);
        $organizador = $inscricao->evento->organizador;

        $response = $this->withHeaders($this->tokenHeader($organizador))
            ->patchJson("/api/inscricoes/{$inscricao->id}/cancelar");

        $response->assertUnprocessable()->assertJsonValidationErrors(['motivo_cancelamento']);
    }

    public function test_organizador_nao_cancela_inscricao_pendente(): void
    {
        $inscricao = $this->inscricao([
            'evento' => ['taxa_inscricao' => 80],
            'inscricao' => ['status' => 'pendente'],
        ]);
        $organizador = $inscricao->evento->organizador;

        $response = $this->withHeaders($this->tokenHeader($organizador))
            ->patchJson("/api/inscricoes/{$inscricao->id}/cancelar", [
                'motivo_cancelamento' => 'Nao pagou.',
            ]);

        $response->assertUnprocessable()->assertJsonValidationErrors(['status']);
    }

    public static function quemCancela(): array
    {
        return [
            'o próprio atleta' => ['atleta'],
            'o responsável vinculado' => ['responsavel'],
            'o organizador' => ['organizador'],
        ];
    }

    #[DataProvider('quemCancela')]
    public function test_ninguem_cancela_depois_que_o_evento_aconteceu(string $quem): void
    {
        $atleta = User::factory()->competidor()->create(['sexo' => 'masculino']);
        $responsavel = User::factory()->responsavel()->create();
        $responsavel->atletas()->attach($atleta->id);
        $inscricao = $this->inscricao([
            'atleta' => $atleta,
            'evento' => ['data_inicio' => now()->subDay()->toDateString()],
        ]);
        $usuario = [
            'atleta' => $atleta,
            'responsavel' => $responsavel,
            'organizador' => $inscricao->evento->organizador,
        ][$quem];

        $this->withHeaders($this->tokenHeader($usuario))
            ->patchJson("/api/inscricoes/{$inscricao->id}/cancelar", ['motivo_cancelamento' => 'Teste.'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'status' => 'Este evento já aconteceu, então a inscrição não pode mais ser cancelada.',
            ]);

        $this->assertSame('confirmada', $inscricao->fresh()->status->value);
    }

    public function test_no_dia_do_evento_ainda_cancela(): void
    {
        $inscricao = $this->inscricao(['evento' => ['data_inicio' => now()->toDateString()]]);

        $this->withHeaders($this->tokenHeader($inscricao->atleta))
            ->patchJson("/api/inscricoes/{$inscricao->id}/cancelar")
            ->assertOk()
            ->assertJsonPath('status', 'cancelada');
    }

    public function test_estranho_nao_cancela_inscricao_alheia(): void
    {
        $inscricao = $this->inscricao();
        $estranho = User::factory()->competidor()->create(['sexo' => 'masculino']);

        $response = $this->withHeaders($this->tokenHeader($estranho))
            ->patchJson("/api/inscricoes/{$inscricao->id}/cancelar");

        $response->assertForbidden();
    }

    public function test_organizador_confirma_pagamento_de_inscricao_pendente(): void
    {
        $inscricao = $this->inscricao([
            'evento' => ['taxa_inscricao' => 80],
            'inscricao' => ['status' => 'pendente'],
        ]);
        $organizador = $inscricao->evento->organizador;

        $response = $this->withHeaders($this->tokenHeader($organizador))
            ->patchJson("/api/inscricoes/{$inscricao->id}/pagamento");

        $response->assertOk()->assertJsonPath('status', 'confirmada');
        $this->assertNotNull($inscricao->fresh()->pagamento_confirmado_em);
    }

    public function test_so_o_organizador_confirma_pagamento(): void
    {
        $inscricao = $this->inscricao([
            'evento' => ['taxa_inscricao' => 80],
            'inscricao' => ['status' => 'pendente'],
        ]);
        $atleta = $inscricao->atleta;

        $response = $this->withHeaders($this->tokenHeader($atleta))
            ->patchJson("/api/inscricoes/{$inscricao->id}/pagamento");

        $response->assertForbidden();
    }

    public function test_confirmacao_de_pagamento_bloqueada_quando_vagas_esgotadas(): void
    {
        $evento = Evento::factory()->create([
            'status' => StatusEvento::Publicado,
            'inscricoes_inicio' => now()->subDay(),
            'inscricoes_fim' => now()->addWeek(),
            'taxa_inscricao' => 80,
            'limite_vagas' => 1,
        ]);
        $modalidade = Modalidade::firstOrCreate(['nome' => 'Muay Thai']);
        $categoria = CategoriaPeso::create([
            'nome' => 'Peso Leve', 'sexo' => 'masculino', 'peso_minimo_kg' => 60, 'peso_maximo_kg' => 70,
        ]);
        $evento->modalidades()->attach($modalidade->id);
        $evento->categoriasPeso()->attach($categoria->id);

        Inscricao::factory()->for($evento)->create([
            'atleta_id' => User::factory()->competidor()->create(['sexo' => 'masculino'])->id,
            'inscrito_por_id' => User::factory()->competidor()->create(['sexo' => 'masculino'])->id,
            'modalidade_id' => $modalidade->id,
            'categoria_peso_id' => $categoria->id,
            'status' => 'confirmada',
        ]);

        $pendente = Inscricao::factory()->for($evento)->pendente()->create([
            'atleta_id' => User::factory()->competidor()->create(['sexo' => 'masculino'])->id,
            'inscrito_por_id' => User::factory()->competidor()->create(['sexo' => 'masculino'])->id,
            'modalidade_id' => $modalidade->id,
            'categoria_peso_id' => $categoria->id,
        ]);

        $response = $this->withHeaders($this->tokenHeader($evento->organizador))
            ->patchJson("/api/inscricoes/{$pendente->id}/pagamento");

        $response->assertUnprocessable()->assertJsonValidationErrors(['evento']);
    }
}
