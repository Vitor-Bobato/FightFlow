<?php

namespace Tests\Feature\Evento;

use App\Enums\StatusEvento;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * `GET /api/eventos` e o painel do organizador: so os eventos de quem pediu,
 * numa das quatro vistas. Antes devolvia todos os eventos de todos os
 * organizadores, inclusive rascunhos, para qualquer conta logada.
 */
class PainelOrganizadorTest extends TestCase
{
    use RefreshDatabase;

    private function tokenHeader(User $user): array
    {
        $token = $user->createToken('auth_token')->plainTextToken;

        return ['Authorization' => "Bearer {$token}"];
    }

    private function eventos(User $organizador): array
    {
        return [
            'ativo' => Evento::factory()->for($organizador, 'organizador')->create([
                'status' => StatusEvento::Publicado,
                'data_inicio' => now()->addDays(10)->toDateString(),
            ]),
            'rascunho' => Evento::factory()->for($organizador, 'organizador')->create([
                'status' => StatusEvento::Rascunho,
                'data_inicio' => now()->addDays(20)->toDateString(),
            ]),
            'passado' => Evento::factory()->for($organizador, 'organizador')->create([
                'status' => StatusEvento::Publicado,
                'data_inicio' => now()->subDays(10)->toDateString(),
            ]),
            'cancelado' => Evento::factory()->for($organizador, 'organizador')->create([
                'status' => StatusEvento::Cancelado,
                'data_inicio' => now()->addDays(15)->toDateString(),
            ]),
        ];
    }

    public function test_painel_devolve_somente_os_eventos_do_organizador_logado(): void
    {
        $dono = User::factory()->organizador()->create();
        $outro = User::factory()->organizador()->create();

        $meu = Evento::factory()->for($dono, 'organizador')->create([
            'status' => StatusEvento::Publicado,
            'data_inicio' => now()->addDays(10)->toDateString(),
        ]);
        $alheio = Evento::factory()->for($outro, 'organizador')->create([
            'status' => StatusEvento::Publicado,
            'data_inicio' => now()->addDays(10)->toDateString(),
        ]);

        $response = $this->withHeaders($this->tokenHeader($dono))->getJson('/api/eventos');

        $response->assertOk();
        $this->assertSame([$meu->id], array_column($response->json(), 'id'));
        $this->assertNotContains($alheio->id, array_column($response->json(), 'id'));
    }

    public function test_rascunho_de_outro_organizador_nao_vaza(): void
    {
        $dono = User::factory()->organizador()->create();
        $outro = User::factory()->organizador()->create();

        Evento::factory()->for($outro, 'organizador')->create(['status' => StatusEvento::Rascunho]);

        foreach (['ativos', 'rascunhos', 'passados', 'cancelados'] as $vista) {
            $response = $this->withHeaders($this->tokenHeader($dono))
                ->getJson("/api/eventos?vista={$vista}");

            $response->assertOk();
            $this->assertSame([], $response->json(), "a vista {$vista} devolveu evento alheio");
        }
    }

    #[DataProvider('tiposNaoOrganizadorProvider')]
    public function test_quem_nao_organiza_nao_acessa_o_painel(string $estadoFactory): void
    {
        $user = User::factory()->{$estadoFactory}()->create();

        $this->withHeaders($this->tokenHeader($user))
            ->getJson('/api/eventos')
            ->assertForbidden();
    }

    public static function tiposNaoOrganizadorProvider(): array
    {
        return [
            'competidor' => ['competidor'],
            'competidor_responsavel' => ['competidorResponsavel'],
            'responsavel' => ['responsavel'],
        ];
    }

    public function test_vista_padrao_e_ativos(): void
    {
        $organizador = User::factory()->organizador()->create();
        $eventos = $this->eventos($organizador);

        $response = $this->withHeaders($this->tokenHeader($organizador))->getJson('/api/eventos');

        $response->assertOk();
        $this->assertSame([$eventos['ativo']->id], array_column($response->json(), 'id'));
    }

    public static function vistasProvider(): array
    {
        return [
            'ativos' => ['ativos', 'ativo'],
            'rascunhos' => ['rascunhos', 'rascunho'],
            'passados' => ['passados', 'passado'],
            'cancelados' => ['cancelados', 'cancelado'],
        ];
    }

    #[DataProvider('vistasProvider')]
    public function test_cada_vista_devolve_so_o_seu_conjunto(string $vista, string $esperado): void
    {
        $organizador = User::factory()->organizador()->create();
        $eventos = $this->eventos($organizador);

        $response = $this->withHeaders($this->tokenHeader($organizador))
            ->getJson("/api/eventos?vista={$vista}");

        $response->assertOk();
        $this->assertSame([$eventos[$esperado]->id], array_column($response->json(), 'id'));
    }

    public function test_as_quatro_vistas_cobrem_todos_os_eventos_sem_repetir(): void
    {
        $organizador = User::factory()->organizador()->create();
        $eventos = $this->eventos($organizador);

        $ids = [];
        foreach (['ativos', 'rascunhos', 'passados', 'cancelados'] as $vista) {
            $response = $this->withHeaders($this->tokenHeader($organizador))
                ->getJson("/api/eventos?vista={$vista}");

            $ids = array_merge($ids, array_column($response->json(), 'id'));
        }

        sort($ids);
        $todos = collect($eventos)->pluck('id')->sort()->values()->all();

        $this->assertSame($todos, $ids);
        $this->assertSame(count($ids), count(array_unique($ids)));
    }

    public function test_vista_desconhecida_e_recusada(): void
    {
        $organizador = User::factory()->organizador()->create();

        $this->withHeaders($this->tokenHeader($organizador))
            ->getJson('/api/eventos?vista=todos')
            ->assertStatus(422)
            ->assertJsonValidationErrors('vista');
    }

    public function test_ativos_vem_do_mais_proximo_e_passados_do_mais_recente(): void
    {
        $organizador = User::factory()->organizador()->create();

        $longe = Evento::factory()->for($organizador, 'organizador')->create([
            'status' => StatusEvento::Publicado, 'data_inicio' => now()->addDays(40)->toDateString(),
        ]);
        $perto = Evento::factory()->for($organizador, 'organizador')->create([
            'status' => StatusEvento::Publicado, 'data_inicio' => now()->addDays(3)->toDateString(),
        ]);
        $antigo = Evento::factory()->for($organizador, 'organizador')->create([
            'status' => StatusEvento::Publicado, 'data_inicio' => now()->subDays(90)->toDateString(),
        ]);
        $recente = Evento::factory()->for($organizador, 'organizador')->create([
            'status' => StatusEvento::Publicado, 'data_inicio' => now()->subDays(2)->toDateString(),
        ]);

        $ativos = $this->withHeaders($this->tokenHeader($organizador))->getJson('/api/eventos?vista=ativos');
        $this->assertSame([$perto->id, $longe->id], array_column($ativos->json(), 'id'));

        $passados = $this->withHeaders($this->tokenHeader($organizador))->getJson('/api/eventos?vista=passados');
        $this->assertSame([$recente->id, $antigo->id], array_column($passados->json(), 'id'));
    }

    public function test_evento_excluido_nao_aparece_em_nenhuma_vista(): void
    {
        $organizador = User::factory()->organizador()->create();
        $eventos = $this->eventos($organizador);

        $eventos['ativo']->delete();

        $response = $this->withHeaders($this->tokenHeader($organizador))->getJson('/api/eventos?vista=ativos');

        $response->assertOk();
        $this->assertSame([], $response->json());
    }
}
