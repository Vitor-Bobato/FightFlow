<?php

namespace Tests\Feature\Evento;

use App\Models\Evento;
use App\Models\Modalidade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EventoPolicyTest extends TestCase
{
    use RefreshDatabase;

    private function tokenHeader(User $user): array
    {
        $token = $user->createToken('auth_token')->plainTextToken;

        return ['Authorization' => "Bearer {$token}"];
    }

    public static function tiposNaoOrganizadorProvider(): array
    {
        return [
            'competidor' => ['competidor'],
            'competidor_responsavel' => ['competidorResponsavel'],
            'responsavel' => ['responsavel'],
        ];
    }

    #[DataProvider('tiposNaoOrganizadorProvider')]
    public function test_apenas_organizador_pode_criar_evento(string $estadoFactory): void
    {
        $user = User::factory()->{$estadoFactory}()->create();
        $modalidade = Modalidade::create(['nome' => 'Muay Thai']);

        $response = $this->withHeaders($this->tokenHeader($user))
            ->postJson('/api/eventos', [
                'nome' => 'Evento Teste',
                'local' => 'Arena Teste',
                'data_inicio' => now()->addWeeks(4)->format('Y-m-d'),
                'inscricoes_inicio' => now()->addWeek()->toDateTimeString(),
                'inscricoes_fim' => now()->addWeeks(2)->toDateTimeString(),
                'modalidade_ids' => [$modalidade->id],
                'telefone_evento' => '(42) 99999-0000',
            ]);

        $response->assertForbidden();
    }

    public function test_organizador_nao_edita_evento_de_outro_organizador(): void
    {
        $dono = User::factory()->organizador()->create();
        $outroOrganizador = User::factory()->organizador()->create();
        $evento = Evento::factory()->for($dono, 'organizador')->create();

        $response = $this->withHeaders($this->tokenHeader($outroOrganizador))
            ->putJson("/api/eventos/{$evento->id}", ['nome' => 'Tentativa de Invasão']);

        $response->assertForbidden();
    }

    public function test_organizador_nao_exclui_evento_de_outro_organizador(): void
    {
        $dono = User::factory()->organizador()->create();
        $outroOrganizador = User::factory()->organizador()->create();
        $evento = Evento::factory()->for($dono, 'organizador')->create();

        $response = $this->withHeaders($this->tokenHeader($outroOrganizador))
            ->deleteJson("/api/eventos/{$evento->id}");

        $response->assertForbidden();
        $this->assertDatabaseHas('eventos', ['id' => $evento->id]);
    }

    #[DataProvider('tiposNaoOrganizadorProvider')]
    public function test_tipo_nao_organizador_nao_edita_evento_alheio(string $estadoFactory): void
    {
        $dono = User::factory()->organizador()->create();
        $user = User::factory()->{$estadoFactory}()->create();
        $evento = Evento::factory()->for($dono, 'organizador')->create();

        $response = $this->withHeaders($this->tokenHeader($user))
            ->putJson("/api/eventos/{$evento->id}", ['nome' => 'Tentativa de Invasão']);

        $response->assertForbidden();
    }

    /**
     * Ver um evento especifico continua liberado para qualquer conta logada,
     * mas a listagem virou o painel do organizador e responde 403 para quem nao
     * organiza. Antes ela devolvia todos os eventos de todos os organizadores,
     * inclusive rascunhos, para qualquer conta.
     */
    #[DataProvider('tiposNaoOrganizadorProvider')]
    public function test_qualquer_tipo_de_conta_visualiza_evento_mas_nao_lista_o_painel(string $estadoFactory): void
    {
        $user = User::factory()->{$estadoFactory}()->create();
        $evento = Evento::factory()->create();

        $this->withHeaders($this->tokenHeader($user))
            ->getJson('/api/eventos')
            ->assertForbidden();

        $this->withHeaders($this->tokenHeader($user))
            ->getJson("/api/eventos/{$evento->id}")
            ->assertOk();
    }
}
