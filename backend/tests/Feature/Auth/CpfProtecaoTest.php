<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Support\Cpf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CpfProtecaoTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $extra = []): array
    {
        return array_merge([
            'name' => 'Usuario Teste',
            'email' => 'cpf@fightflow.com',
            'password' => 'SenhaForte123!',
            'password_confirmation' => 'SenhaForte123!',
            'tipo_conta' => 'competidor',
            'cpf' => '39053344705',
            'data_nascimento' => '2000-01-01',
            'sexo' => 'masculino',
        ], $extra);
    }

    public function test_cpf_e_gravado_criptografado_no_banco(): void
    {
        $this->postJson('/api/register', $this->payload())->assertCreated();

        $bruto = DB::table('users')->where('email', 'cpf@fightflow.com')->first();

        $this->assertNotSame('39053344705', $bruto->cpf);
        $this->assertSame('39053344705', Crypt::decryptString($bruto->cpf));
        $this->assertSame(Cpf::hash('39053344705'), $bruto->cpf_hash);
    }

    public function test_cpf_nao_aparece_nas_respostas_de_registro_e_login(): void
    {
        $registro = $this->postJson('/api/register', $this->payload());
        $registro->assertCreated()
            ->assertJsonMissingPath('user.cpf')
            ->assertJsonMissingPath('user.cpf_hash');

        $login = $this->postJson('/api/login', [
            'email' => 'cpf@fightflow.com',
            'password' => 'SenhaForte123!',
        ]);
        $login->assertOk()
            ->assertJsonMissingPath('user.cpf')
            ->assertJsonMissingPath('user.cpf_hash');
    }

    public function test_cpf_formatado_e_normalizado_para_digitos(): void
    {
        $this->postJson('/api/register', $this->payload(['cpf' => '390.533.447-05']))
            ->assertCreated();

        $bruto = DB::table('users')->where('email', 'cpf@fightflow.com')->first();
        $this->assertSame('39053344705', Crypt::decryptString($bruto->cpf));
    }

    public function test_cpf_duplicado_e_recusado_mesmo_com_formatacao_diferente(): void
    {
        User::factory()->create(['cpf' => '39053344705']);

        $this->postJson('/api/register', $this->payload(['cpf' => '390.533.447-05']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cpf']);
    }

    public function test_model_devolve_o_cpf_em_claro_para_uso_legitimo(): void
    {
        $user = User::factory()->create(['cpf' => '39053344705']);

        $this->assertSame('39053344705', $user->fresh()->cpf);
    }
}
