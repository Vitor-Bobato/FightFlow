<?php

namespace Database\Seeders;

use App\Enums\Sexo;
use App\Enums\StatusEvento;
use App\Models\CategoriaPeso;
use App\Models\Evento;
use App\Models\Modalidade;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Contas e eventos fixos para verificação manual em desenvolvimento.
 * Espelhado em docs/CONTAS-DEV.md. Roda depois dos seeders de catálogo.
 * Senha de todas as contas: password
 */
class DevSeeder extends Seeder
{
    public function run(): void
    {
        $organizador = User::factory()->organizador()->create([
            'name' => 'Organizador Demo',
            'email' => 'organizador@fightflow.test',
            'cpf' => '11111111111',
            'telefone' => '42999990001',
            'data_nascimento' => '1985-03-10',
            'sexo' => Sexo::Masculino,
        ]);

        User::factory()->competidor()->create([
            'name' => 'Competidor Demo',
            'email' => 'competidor@fightflow.test',
            'cpf' => '22222222222',
            'telefone' => '42999990002',
            'data_nascimento' => '1998-07-22',
            'sexo' => Sexo::Masculino,
        ]);

        User::factory()->competidorResponsavel()->create([
            'name' => 'Capitao Demo',
            'email' => 'capitao@fightflow.test',
            'cpf' => '33333333333',
            'telefone' => '42999990003',
            'data_nascimento' => '1995-11-05',
            'sexo' => Sexo::Feminino,
        ]);

        $responsavel = User::factory()->responsavel()->create([
            'name' => 'Responsavel Demo',
            'email' => 'responsavel@fightflow.test',
            'cpf' => '44444444444',
            'telefone' => '42999990004',
            'data_nascimento' => '1980-01-30',
            'sexo' => Sexo::Masculino,
        ]);

        $atleta1 = User::factory()->competidor()->create([
            'name' => 'Atleta Vinculado 1',
            'email' => 'atleta1@fightflow.test',
            'cpf' => '55555555555',
            'telefone' => '42999990005',
            'data_nascimento' => '2002-05-14',
            'sexo' => Sexo::Masculino,
        ]);

        $atleta2 = User::factory()->competidor()->create([
            'name' => 'Atleta Vinculado 2',
            'email' => 'atleta2@fightflow.test',
            'cpf' => '66666666666',
            'telefone' => '42999990006',
            'data_nascimento' => '2004-09-01',
            'sexo' => Sexo::Feminino,
        ]);

        $responsavel->atletas()->attach([$atleta1->id, $atleta2->id]);

        $categoria = fn (string $nome, Sexo $sexo) => CategoriaPeso::query()
            ->where('nome', $nome)
            ->where('sexo', $sexo->value)
            ->whereNull('evento_personalizado_id')
            ->value('id');

        $modalidade = fn (string $nome) => Modalidade::where('nome', $nome)->value('id');

        $gratuito = Evento::create([
            'organizador_id' => $organizador->id,
            'nome' => 'Copa FightFlow de Muay Thai',
            'descricao' => 'Evento amador gratuito para verificação do fluxo de inscrição.',
            'local' => 'Ginasio Municipal, Guarapuava PR',
            'data_inicio' => now()->addDays(30)->toDateString(),
            'inscricoes_inicio' => now()->subDays(2),
            'inscricoes_fim' => now()->addDays(20),
            'limite_vagas' => null,
            'taxa_inscricao' => null,
            'status' => StatusEvento::Publicado,
            'telefone_evento' => '42999990001',
        ]);
        $gratuito->modalidades()->attach([$modalidade('Muay Thai'), $modalidade('Boxe')]);
        $gratuito->categoriasPeso()->attach(array_filter([
            $categoria('Peso Leve', Sexo::Masculino),
            $categoria('Peso Médio', Sexo::Masculino),
            $categoria('Peso Pena', Sexo::Feminino),
            $categoria('Peso Leve', Sexo::Feminino),
        ]));

        $pago = Evento::create([
            'organizador_id' => $organizador->id,
            'nome' => 'Desafio K1 Guarapuava',
            'descricao' => 'Evento pago com limite de vagas, para testar confirmacao de pagamento.',
            'local' => 'Arena Campo Real, Guarapuava PR',
            'data_inicio' => now()->addDays(45)->toDateString(),
            'inscricoes_inicio' => now()->subDays(2),
            'inscricoes_fim' => now()->addDays(25),
            'limite_vagas' => 4,
            'taxa_inscricao' => 80.00,
            'status' => StatusEvento::Publicado,
            'telefone_evento' => '42999990001',
        ]);
        $pago->modalidades()->attach([$modalidade('K1')]);
        $pago->categoriasPeso()->attach(array_filter([
            $categoria('Peso Leve', Sexo::Masculino),
            $categoria('Peso Pesado', Sexo::Masculino),
            $categoria('Peso Galo', Sexo::Feminino),
        ]));
    }
}
