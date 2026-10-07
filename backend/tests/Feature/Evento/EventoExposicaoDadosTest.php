<?php

namespace Tests\Feature\Evento;

use App\Enums\StatusEvento;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * RNF04, auditoria de 2026-10-05: o evento carrega o organizador, e o `$hidden`
 * do `User` cobre senha e CPF mas não e-mail, telefone e data de nascimento.
 * Como `EventoPolicy::view` é liberada para qualquer autenticado, isso entregava
 * o contato pessoal de qualquer organizador a qualquer conta logada.
 *
 * O evento tem campos de contato próprios (`telefone_evento`, `email_evento`),
 * que são públicos de propósito. O que não pode sair é o dado pessoal da conta.
 */
class EventoExposicaoDadosTest extends TestCase
{
    use RefreshDatabase;

    /** Campos pessoais da conta do organizador que não podem sair em resposta de evento. */
    private const CAMPOS_PESSOAIS = ['email', 'telefone', 'data_nascimento', 'cpf', 'cpf_hash', 'email_verified_at'];

    private function tokenHeader(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('auth_token')->plainTextToken];
    }

    private function organizadorCom(array $atributos = []): User
    {
        return User::factory()->organizador()->create([
            'email' => 'dono@fightflow.test',
            'telefone' => '42999990000',
            'data_nascimento' => '1985-03-10',
            ...$atributos,
        ]);
    }

    public static function tiposProvider(): array
    {
        return [
            'competidor' => ['competidor'],
            'competidor_responsavel' => ['competidorResponsavel'],
            'responsavel' => ['responsavel'],
            'outro organizador' => ['organizador'],
        ];
    }

    #[DataProvider('tiposProvider')]
    public function test_detalhe_do_evento_nao_entrega_o_contato_pessoal_do_organizador(string $estadoFactory): void
    {
        $dono = $this->organizadorCom();
        $evento = Evento::factory()->for($dono, 'organizador')->create([
            'status' => StatusEvento::Publicado,
            'telefone_evento' => '(42) 3333-0000',
        ]);

        $curioso = User::factory()->{$estadoFactory}()->create();

        $response = $this->withHeaders($this->tokenHeader($curioso))
            ->getJson("/api/eventos/{$evento->id}");

        $response->assertOk();

        $organizador = $response->json('organizador');
        $this->assertNotNull($organizador, 'o evento deve continuar dizendo quem organiza');
        $this->assertSame($dono->name, $organizador['name']);

        foreach (self::CAMPOS_PESSOAIS as $campo) {
            $this->assertArrayNotHasKey(
                $campo,
                $organizador,
                "o campo pessoal '{$campo}' do organizador vazou no detalhe do evento",
            );
        }

        // O contato do evento é outra coisa, e continua público de propósito.
        $response->assertJsonPath('telefone_evento', '(42) 3333-0000');
    }

    public function test_painel_do_organizador_tambem_nao_carrega_o_contato_pessoal(): void
    {
        $dono = $this->organizadorCom();
        Evento::factory()->for($dono, 'organizador')->create([
            'status' => StatusEvento::Publicado,
            'data_inicio' => now()->addDays(10)->toDateString(),
        ]);

        $response = $this->withHeaders($this->tokenHeader($dono))->getJson('/api/eventos');

        $response->assertOk();

        foreach (self::CAMPOS_PESSOAIS as $campo) {
            $this->assertArrayNotHasKey($campo, $response->json('0.organizador'));
        }
    }

    public function test_criar_e_editar_evento_tambem_nao_devolvem_o_contato_pessoal(): void
    {
        $dono = $this->organizadorCom();
        $evento = Evento::factory()->for($dono, 'organizador')->create(['status' => StatusEvento::Publicado]);

        $response = $this->withHeaders($this->tokenHeader($dono))
            ->putJson("/api/eventos/{$evento->id}", ['nome' => 'Nome novo']);

        $response->assertOk();

        foreach (self::CAMPOS_PESSOAIS as $campo) {
            $this->assertArrayNotHasKey($campo, $response->json('organizador'));
        }
    }
}
