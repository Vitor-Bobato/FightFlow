<?php

namespace Tests\Feature\Jornada;

use App\Enums\StatusChaveamento;
use App\Enums\StatusInscricao;
use App\Enums\StatusLuta;
use App\Models\CategoriaPeso;
use App\Models\Evento;
use App\Models\Modalidade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Sprint 9 — jornada de ponta a ponta, atravessando requisitos.
 *
 * A suíte cobre cada requisito isolado. O que nenhum teste cobria até aqui é a
 * **costura**: o dado que nasce no cadastro (RF01) virar inscrição (RF07), a
 * inscrição virar luta pelo algoritmo real (RF03), a luta ser confirmada e
 * receber resultado (RF05), e o resultado chegar ao cartel do perfil público
 * (RF08) e ao card do evento público (RF06). É nessa travessia que um erro
 * passa despercebido, porque cada peça isolada continua passando.
 *
 * **Tudo pelo HTTP, como um usuário faria.** As factories entram só no que não
 * está sob teste (catálogo de modalidade e categoria).
 *
 * **Por que `actingAs` e não cabeçalho com token:** a jornada alterna de usuário
 * o tempo todo, e o guard do Sanctum cacheia o usuário resolvido na primeira
 * chamada HTTP sem revalidar o token nas seguintes (GOTCHAS, armadilha 11).
 * `actingAs` define o usuário explicitamente e por isso atravessa esse cache.
 */
class JornadaDoAtletaTest extends TestCase
{
    use RefreshDatabase;

    private Modalidade $muayThai;

    private CategoriaPeso $leveM;

    protected function setUp(): void
    {
        parent::setUp();

        $this->muayThai = Modalidade::firstOrCreate(['nome' => 'Muay Thai']);
        $this->leveM = CategoriaPeso::create([
            'nome' => 'Peso Leve', 'sexo' => 'masculino',
            'peso_minimo_kg' => 60, 'peso_maximo_kg' => 70,
        ]);
    }

    /** Cadastro pelo endpoint público, como o atleta faz na tela. */
    private function cadastrar(string $nome, string $email, string $cpf): User
    {
        $this->postJson('/api/register', [
            'name' => $nome,
            'email' => $email,
            'password' => 'SenhaForte1',
            'password_confirmation' => 'SenhaForte1',
            'tipo_conta' => 'competidor',
            'cpf' => $cpf,
            'data_nascimento' => now()->subYears(25)->toDateString(),
            'sexo' => 'masculino',
        ])->assertCreated();

        return User::where('email', $email)->firstOrFail();
    }

    private function inscrever(User $atleta, Evento $evento): int
    {
        $response = $this->actingAs($atleta, 'sanctum')
            ->postJson("/api/eventos/{$evento->id}/inscricoes", [
                'modalidade_id' => $this->muayThai->id,
                'categoria_peso_id' => $this->leveM->id,
                'aceite_termo_aptidao' => true,
            ])
            ->assertCreated();

        return $response->json('id');
    }

    /**
     * A jornada inteira, num evento pago: do cadastro de dois atletas até o
     * cartel de cada um aparecer no perfil público, depois de o evento acontecer.
     *
     * Usa o núcleo Python de verdade, não um dublê: é o pareamento real que
     * decide quem luta com quem.
     */
    public function test_do_cadastro_ao_cartel_no_perfil_publico(): void
    {
        // --- RF01: duas contas nascem pelo cadastro público ---
        $joao = $this->cadastrar('Joao da Silva', 'joao@fightflow.test', '52998224725');
        $pedro = $this->cadastrar('Pedro Souza', 'pedro@fightflow.test', '39053344705');

        $this->assertSame('competidor', $joao->tipo_conta->value);
        // O CPF não volta no cadastro e fica cifrado no banco (RNF04).
        $this->assertNotSame('52998224725', $joao->getRawOriginal('cpf'));

        // --- RF02: o organizador cria o evento, pago, pela API ---
        $organizador = User::factory()->organizador()->create();

        $eventoId = $this->actingAs($organizador, 'sanctum')
            ->postJson('/api/eventos', [
                'nome' => 'Copa da Jornada',
                'local' => 'Ginásio Municipal',
                'data_inicio' => now()->addDays(20)->toDateString(),
                'inscricoes_inicio' => now()->subDay()->toDateTimeString(),
                'inscricoes_fim' => now()->addDays(10)->toDateTimeString(),
                'taxa_inscricao' => 50,
                'status' => 'publicado',
                'telefone_evento' => '(42) 99999-0000',
                'modalidade_ids' => [$this->muayThai->id],
                'categoria_peso_ids' => [$this->leveM->id],
            ])
            ->assertCreated()
            ->json('id');

        $evento = Evento::findOrFail($eventoId);

        // --- RF06: o evento aparece no mural público, sem login ---
        $this->getJson('/api/eventos-publicos')
            ->assertOk()
            ->assertJsonFragment(['nome' => 'Copa da Jornada']);

        // --- RF07: os dois se inscrevem. Evento pago, então nasce pendente ---
        $inscJoao = $this->inscrever($joao, $evento);
        $inscPedro = $this->inscrever($pedro, $evento);

        $this->assertDatabaseHas('inscricoes', [
            'id' => $inscJoao, 'status' => StatusInscricao::Pendente->value,
        ]);

        // --- RF07: o organizador confirma os dois pagamentos ---
        foreach ([$inscJoao, $inscPedro] as $inscricao) {
            $this->actingAs($organizador, 'sanctum')
                ->patchJson("/api/inscricoes/{$inscricao}/pagamento")
                ->assertOk();
        }

        // --- RF03: o chaveamento roda com o núcleo Python de verdade ---
        $this->actingAs($organizador, 'sanctum')
            ->postJson("/api/eventos/{$evento->id}/chaveamento")
            ->assertStatus(202);

        $evento->refresh();
        $this->assertSame(StatusChaveamento::Concluido, $evento->chaveamento_status);
        $this->assertSame(1, $evento->lutas()->count(), 'o algoritmo deveria ter fechado uma luta com os dois');

        $luta = $evento->lutas()->firstOrFail();
        $this->assertEqualsCanonicalizing(
            [$inscJoao, $inscPedro],
            [$luta->inscricao_a_id, $luta->inscricao_b_id],
            'a luta precisa ser entre as duas inscrições confirmadas da jornada',
        );

        // --- RF05: o organizador confirma a luta ---
        $this->actingAs($organizador, 'sanctum')
            ->patchJson("/api/lutas/{$luta->id}/confirmacao", ['status' => 'confirmada'])
            ->assertOk();

        // --- RF03 (extensão): divulgar põe o card no ar ---
        $this->actingAs($organizador, 'sanctum')
            ->patchJson("/api/eventos/{$evento->id}/chaveamento/publicacao", ['publicado' => true])
            ->assertOk();

        // Antes de o evento acontecer, o público vê a luta sem resultado.
        $publico = $this->getJson("/api/eventos-publicos/{$evento->id}")->assertOk();
        $this->assertCount(1, $publico->json('data.chaveamento.lutas'));
        $this->assertNull($publico->json('data.chaveamento.lutas.0.resultado'));

        // E o cartel dos dois ainda é zero: luta sem resultado não conta.
        $this->getJson("/api/atletas/{$joao->id}")
            ->assertOk()
            ->assertJsonPath('data.cartel.vitorias', 0)
            ->assertJsonPath('data.cartel.derrotas', 0);

        // --- O evento acontece ---
        $evento->update(['data_inicio' => now()->subDay()->toDateString()]);

        // --- RF05: o resultado entra, agora que o evento passou ---
        $this->actingAs($organizador, 'sanctum')
            ->patchJson("/api/lutas/{$luta->id}/resultado", ['resultado' => 'atleta_a'])
            ->assertOk();

        // --- RF08: o cartel aparece no perfil público, derivado da luta ---
        $vencedorId = $luta->inscricaoA->atleta_id;
        $perdedorId = $luta->inscricaoB->atleta_id;

        $this->getJson("/api/atletas/{$vencedorId}")
            ->assertOk()
            ->assertJsonPath('data.cartel.vitorias', 1)
            ->assertJsonPath('data.cartel.derrotas', 0);

        $this->getJson("/api/atletas/{$perdedorId}")
            ->assertOk()
            ->assertJsonPath('data.cartel.vitorias', 0)
            ->assertJsonPath('data.cartel.derrotas', 1);

        // --- RF06: e o resultado chega ao card público do evento ---
        $this->getJson("/api/eventos-publicos/{$evento->id}")
            ->assertOk()
            ->assertJsonPath('data.chaveamento.lutas.0.resultado', 'atleta_a');
    }

    /**
     * A outra ponta da mesma costura: quem cancela a inscrição sai do
     * chaveamento, e quem fica sem par vai para a lista de espera com motivo.
     */
    public function test_inscricao_cancelada_nao_entra_no_chaveamento(): void
    {
        $organizador = User::factory()->organizador()->create();
        $evento = Evento::factory()->for($organizador, 'organizador')->create([
            'status' => 'publicado',
            'taxa_inscricao' => null,
            'inscricoes_inicio' => now()->subDay(),
            'inscricoes_fim' => now()->addDays(10),
            'data_inicio' => now()->addDays(20)->toDateString(),
        ]);
        $evento->modalidades()->sync([$this->muayThai->id]);
        $evento->categoriasPeso()->sync([$this->leveM->id]);

        $joao = $this->cadastrar('Joao da Silva', 'joao@fightflow.test', '52998224725');
        $pedro = $this->cadastrar('Pedro Souza', 'pedro@fightflow.test', '39053344705');
        $carlos = $this->cadastrar('Carlos Lima', 'carlos@fightflow.test', '33949376976');

        // Evento gratuito: as três nascem confirmadas.
        $this->inscrever($joao, $evento);
        $this->inscrever($pedro, $evento);
        $inscCarlos = $this->inscrever($carlos, $evento);

        // O Carlos desiste, pelo próprio caminho dele.
        $this->actingAs($carlos, 'sanctum')
            ->patchJson("/api/inscricoes/{$inscCarlos}/cancelar", [])
            ->assertOk();

        $this->actingAs($organizador, 'sanctum')
            ->postJson("/api/eventos/{$evento->id}/chaveamento")
            ->assertStatus(202);

        $evento->refresh();

        // Sobraram duas confirmadas: uma luta, ninguém na espera, e a inscrição
        // cancelada não aparece em lugar nenhum do chaveamento.
        $this->assertSame(1, $evento->lutas()->count());
        $this->assertSame(0, $evento->atletasEmEspera()->count());

        $envolvidas = $evento->lutas()->firstOrFail()->only(['inscricao_a_id', 'inscricao_b_id']);
        $this->assertNotContains($inscCarlos, $envolvidas);
    }

    /**
     * Costura entre o cancelamento de luta (RF05) e o cartel (RF08): luta
     * cancelada não conta para ninguém, mesmo depois de o evento acontecer.
     */
    public function test_luta_cancelada_nao_entra_no_cartel(): void
    {
        $organizador = User::factory()->organizador()->create();
        $evento = Evento::factory()->for($organizador, 'organizador')->create([
            'status' => 'publicado',
            'taxa_inscricao' => null,
            'inscricoes_inicio' => now()->subDay(),
            'inscricoes_fim' => now()->addDays(10),
            'data_inicio' => now()->addDays(20)->toDateString(),
        ]);
        $evento->modalidades()->sync([$this->muayThai->id]);
        $evento->categoriasPeso()->sync([$this->leveM->id]);

        $joao = $this->cadastrar('Joao da Silva', 'joao@fightflow.test', '52998224725');
        $pedro = $this->cadastrar('Pedro Souza', 'pedro@fightflow.test', '39053344705');
        $this->inscrever($joao, $evento);
        $this->inscrever($pedro, $evento);

        $this->actingAs($organizador, 'sanctum')
            ->postJson("/api/eventos/{$evento->id}/chaveamento")
            ->assertStatus(202);

        $luta = $evento->lutas()->firstOrFail();

        $this->actingAs($organizador, 'sanctum')
            ->patchJson("/api/lutas/{$luta->id}/confirmacao", [
                'status' => 'cancelada',
                'motivo_cancelamento' => 'lesao',
            ])
            ->assertOk();

        $evento->update(['data_inicio' => now()->subDay()->toDateString()]);

        $this->assertSame(StatusLuta::Cancelada, $luta->fresh()->status);

        // Nem vitória, nem derrota, nem empate: a luta não aconteceu.
        foreach ([$joao, $pedro] as $atleta) {
            $this->getJson("/api/atletas/{$atleta->id}")
                ->assertOk()
                ->assertJsonPath('data.cartel.vitorias', 0)
                ->assertJsonPath('data.cartel.derrotas', 0)
                ->assertJsonPath('data.cartel.empates', 0);
        }
    }
}
