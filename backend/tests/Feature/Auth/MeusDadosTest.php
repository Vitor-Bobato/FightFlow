<?php

namespace Tests\Feature\Auth;

use App\Enums\TipoConta;
use App\Models\Inscricao;
use App\Models\User;
use App\Support\Cpf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MeusDadosTest extends TestCase
{
    use RefreshDatabase;

    private const AVISO_TRAVADO = 'Depois da primeira inscrição, CPF, data de nascimento e sexo não mudam mais.';

    private function competidor(): User
    {
        return User::factory()->competidor()->create([
            'name' => 'Ana Julia',
            'email' => 'ana@fightflow.test',
            'cpf' => '39053344705',
            'telefone' => '42999998888',
            'data_nascimento' => '2000-01-01',
            'sexo' => 'feminino',
        ]);
    }

    private function nomeEContato(array $extra = []): array
    {
        return array_merge([
            'name' => 'Ana Julia',
            'email' => 'ana@fightflow.test',
            'telefone' => '42999998888',
        ], $extra);
    }

    private function dadosCompletos(array $extra = []): array
    {
        return $this->nomeEContato(array_merge([
            'cpf' => '39053344705',
            'data_nascimento' => '2000-01-01',
            'sexo' => 'feminino',
        ], $extra));
    }

    public function test_exige_login(): void
    {
        $this->getJson('/api/meus-dados')->assertUnauthorized();
        $this->putJson('/api/meus-dados', $this->dadosCompletos())->assertUnauthorized();
    }

    public function test_mostra_os_proprios_dados_com_o_cpf(): void
    {
        $ana = $this->competidor();

        $this->actingAs($ana)->getJson('/api/meus-dados')
            ->assertOk()
            ->assertJson([
                'name' => 'Ana Julia',
                'email' => 'ana@fightflow.test',
                'telefone' => '42999998888',
                'cpf' => '39053344705',
                'data_nascimento' => '2000-01-01',
                'sexo' => 'feminino',
                'tipo_conta' => 'competidor',
                'identificacao_travada' => false,
            ])
            ->assertJsonMissingPath('cpf_hash')
            ->assertJsonMissingPath('password');
    }

    public function test_identificacao_trava_com_a_primeira_inscricao_mesmo_cancelada(): void
    {
        $ana = $this->competidor();
        Inscricao::factory()->cancelada()->create(['atleta_id' => $ana->id]);

        $this->actingAs($ana)->getJson('/api/meus-dados')
            ->assertOk()
            ->assertJsonPath('identificacao_travada', true);
    }

    public function test_responsavel_que_inscreveu_um_atleta_continua_destravado(): void
    {
        $responsavel = User::factory()->responsavel()->create();
        Inscricao::factory()->create(['inscrito_por_id' => $responsavel->id]);

        $this->actingAs($responsavel)->getJson('/api/meus-dados')
            ->assertOk()
            ->assertJsonPath('identificacao_travada', false);
    }

    public function test_atualiza_nome_email_e_telefone(): void
    {
        $ana = $this->competidor();

        $this->actingAs($ana)->putJson('/api/meus-dados', $this->dadosCompletos([
            'name' => 'Ana Julia Prado',
            'email' => 'ana.prado@fightflow.test',
            'telefone' => '42988887777',
            'senha_atual' => 'password',
        ]))
            ->assertOk()
            ->assertJsonPath('name', 'Ana Julia Prado')
            ->assertJsonPath('email', 'ana.prado@fightflow.test');

        $ana->refresh();
        $this->assertSame('Ana Julia Prado', $ana->name);
        $this->assertSame('ana.prado@fightflow.test', $ana->email);
        $this->assertSame('42988887777', $ana->telefone);
    }

    public function test_trocar_o_email_pede_a_senha_atual(): void
    {
        $ana = $this->competidor();

        $this->actingAs($ana)->putJson('/api/meus-dados', $this->dadosCompletos(['email' => 'ana.prado@fightflow.test']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['senha_atual' => 'Para trocar o e-mail, digite a sua senha atual.']);

        $this->assertSame('ana@fightflow.test', $ana->fresh()->email);
    }

    public function test_senha_atual_errada_nao_troca_o_email(): void
    {
        $ana = $this->competidor();

        $this->actingAs($ana)->putJson('/api/meus-dados', $this->dadosCompletos([
            'email' => 'ana.prado@fightflow.test',
            'senha_atual' => 'SenhaErrada1',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['senha_atual' => 'A senha atual não confere.']);

        $this->assertSame('ana@fightflow.test', $ana->fresh()->email);
    }

    public function test_sem_trocar_o_email_a_senha_nao_e_pedida(): void
    {
        $ana = $this->competidor();

        $this->actingAs($ana)->putJson('/api/meus-dados', $this->dadosCompletos(['name' => 'Ana Julia Prado']))
            ->assertOk();
    }

    public function test_salvar_tem_limite_de_tentativas(): void
    {
        $ana = $this->competidor();

        for ($i = 0; $i < 6; $i++) {
            $this->actingAs($ana)->putJson('/api/meus-dados', $this->dadosCompletos())->assertOk();
        }

        $this->actingAs($ana)->putJson('/api/meus-dados', $this->dadosCompletos())->assertTooManyRequests();
    }

    public function test_telefone_pode_ser_apagado(): void
    {
        $ana = $this->competidor();

        $this->actingAs($ana)->putJson('/api/meus-dados', $this->dadosCompletos(['telefone' => null]))
            ->assertOk();

        $this->assertNull($ana->fresh()->telefone);
    }

    public function test_corrige_cpf_nascimento_e_sexo_antes_da_primeira_inscricao(): void
    {
        $ana = $this->competidor();

        $this->actingAs($ana)->putJson('/api/meus-dados', $this->dadosCompletos([
            'cpf' => '52998224725',
            'data_nascimento' => '1999-05-20',
            'sexo' => 'masculino',
        ]))->assertOk();

        $ana->refresh();
        $this->assertSame('52998224725', $ana->cpf);
        $this->assertSame('1999-05-20', $ana->data_nascimento->format('Y-m-d'));
        $this->assertSame('masculino', $ana->sexo->value);
        $this->assertSame(Cpf::hash('52998224725'), DB::table('users')->where('id', $ana->id)->value('cpf_hash'));
    }

    public function test_cpf_antigo_fica_livre_para_outro_cadastro_depois_da_correcao(): void
    {
        $ana = $this->competidor();
        $this->actingAs($ana)->putJson('/api/meus-dados', $this->dadosCompletos(['cpf' => '52998224725']))
            ->assertOk();

        $this->assertFalse(User::where('cpf_hash', Cpf::hash('39053344705'))->exists());
    }

    public function test_recusa_cpf_nascimento_e_sexo_depois_da_primeira_inscricao(): void
    {
        $ana = $this->competidor();
        Inscricao::factory()->create(['atleta_id' => $ana->id]);

        $this->actingAs($ana)->putJson('/api/meus-dados', $this->dadosCompletos([
            'cpf' => '52998224725',
            'data_nascimento' => '1999-05-20',
            'sexo' => 'masculino',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'cpf' => self::AVISO_TRAVADO,
                'data_nascimento' => self::AVISO_TRAVADO,
                'sexo' => self::AVISO_TRAVADO,
            ]);

        $ana->refresh();
        $this->assertSame('39053344705', $ana->cpf);
        $this->assertSame('feminino', $ana->sexo->value);
    }

    public function test_depois_da_inscricao_nome_e_contato_continuam_editaveis(): void
    {
        $ana = $this->competidor();
        Inscricao::factory()->create(['atleta_id' => $ana->id]);

        $this->actingAs($ana)->putJson('/api/meus-dados', $this->nomeEContato(['name' => 'Ana Julia Prado']))
            ->assertOk()
            ->assertJsonPath('identificacao_travada', true);

        $this->assertSame('Ana Julia Prado', $ana->fresh()->name);
    }

    public function test_manter_o_proprio_email_e_cpf_nao_conta_como_duplicado(): void
    {
        $ana = $this->competidor();

        $this->actingAs($ana)->putJson('/api/meus-dados', $this->dadosCompletos())
            ->assertOk();
    }

    public function test_recusa_email_e_cpf_de_outra_conta(): void
    {
        $ana = $this->competidor();
        User::factory()->create(['email' => 'outra@fightflow.test', 'cpf' => '52998224725']);

        $this->actingAs($ana)->putJson('/api/meus-dados', $this->dadosCompletos([
            'email' => 'outra@fightflow.test',
            'cpf' => '52998224725',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'email' => 'Este e-mail já está em outra conta.',
                'cpf' => 'Este CPF já está em outra conta.',
            ]);
    }

    public function test_aplica_as_mesmas_regras_do_cadastro(): void
    {
        $ana = $this->competidor();

        $this->actingAs($ana)->putJson('/api/meus-dados', $this->dadosCompletos([
            'name' => 'Ana 2',
            'cpf' => '39053344706',
            'telefone' => '4233334444',
            'data_nascimento' => now()->subYears(17)->toDateString(),
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'cpf', 'telefone', 'data_nascimento']);
    }

    public function test_tipo_de_conta_nao_muda(): void
    {
        $ana = $this->competidor();

        $this->actingAs($ana)->putJson('/api/meus-dados', $this->dadosCompletos(['tipo_conta' => 'organizador']))
            ->assertOk()
            ->assertJsonPath('tipo_conta', 'competidor');

        $this->assertSame(TipoConta::Competidor, $ana->fresh()->tipo_conta);
    }
}
