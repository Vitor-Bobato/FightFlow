<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * RNF04, auditoria de 2026-10-05. A recuperação de senha tinha dois problemas:
 *
 * 1. A resposta dizia se o e-mail estava cadastrado ("Enviamos o link" contra
 *    "Não encontramos nenhum usuário"), o que permite varrer a base para
 *    descobrir quem tem conta. Pela LGPD isso é dado pessoal: confirma o vínculo
 *    de uma pessoa identificada com a plataforma.
 * 2. As duas rotas estavam sem `throttle`, enquanto register e login já tinham.
 *    Sem limite, dá para bombardear a caixa de entrada de alguém e para tentar
 *    o token de redefinição em força bruta.
 */
class RecuperacaoSenhaProtecaoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('');
        Notification::fake();
    }

    public function test_a_resposta_nao_revela_se_o_email_esta_cadastrado(): void
    {
        User::factory()->competidor()->create(['email' => 'existe@fightflow.test']);

        $cadastrado = $this->postJson('/api/forgot-password', ['email' => 'existe@fightflow.test']);
        $desconhecido = $this->postJson('/api/forgot-password', ['email' => 'naoexiste@fightflow.test']);

        $cadastrado->assertOk();
        $desconhecido->assertOk();

        $this->assertSame(
            $cadastrado->json('message'),
            $desconhecido->json('message'),
            'a resposta diferencia e-mail cadastrado de desconhecido, o que permite enumerar a base',
        );
    }

    public function test_o_link_continua_sendo_enviado_a_quem_tem_conta(): void
    {
        $user = User::factory()->competidor()->create(['email' => 'existe@fightflow.test']);

        $this->postJson('/api/forgot-password', ['email' => 'existe@fightflow.test'])->assertOk();

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_nenhum_e_mail_sai_para_endereco_sem_conta(): void
    {
        $this->postJson('/api/forgot-password', ['email' => 'naoexiste@fightflow.test'])->assertOk();

        Notification::assertNothingSent();
    }

    public function test_pedir_recuperacao_tem_limite_por_minuto(): void
    {
        User::factory()->competidor()->create(['email' => 'existe@fightflow.test']);

        $ultima = null;
        for ($i = 0; $i < 8; $i++) {
            $ultima = $this->postJson('/api/forgot-password', ['email' => 'existe@fightflow.test']);
        }

        $ultima->assertStatus(429);
    }

    public function test_redefinir_senha_tem_limite_por_minuto(): void
    {
        $ultima = null;
        for ($i = 0; $i < 8; $i++) {
            $ultima = $this->postJson('/api/reset-password', [
                'email' => 'existe@fightflow.test',
                'token' => 'token-invalido-'.$i,
                'password' => 'SenhaForte1',
                'password_confirmation' => 'SenhaForte1',
            ]);
        }

        $ultima->assertStatus(429);
    }
}
