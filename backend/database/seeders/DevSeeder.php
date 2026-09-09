<?php

namespace Database\Seeders;

use App\Enums\OrigemLuta;
use App\Enums\ResultadoLuta;
use App\Enums\Sexo;
use App\Enums\StatusChaveamento;
use App\Enums\StatusEvento;
use App\Enums\StatusInscricao;
use App\Enums\StatusLuta;
use App\Models\AtletaEmEspera;
use App\Models\CategoriaPeso;
use App\Models\Evento;
use App\Models\Inscricao;
use App\Models\Luta;
use App\Models\Modalidade;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Massa de demonstração: várias contas, vários eventos e vários lutadores,
 * cobrindo os estados que aparecem nas telas do DESIGN.md.
 * Espelhado em docs/CONTAS-DEV.md. Roda depois dos seeders de catálogo.
 * Senha de todas as contas: password
 */
class DevSeeder extends Seeder
{
    /** @var array<string,int> id de categoria de peso por "Nome|sexo" */
    private array $cat = [];

    /** @var array<string,int> id de modalidade por nome */
    private array $mod = [];

    public function run(): void
    {
        foreach (CategoriaPeso::whereNull('evento_personalizado_id')->get() as $c) {
            $this->cat["{$c->nome}|{$c->sexo->value}"] = $c->id;
        }
        foreach (Modalidade::all() as $m) {
            $this->mod[$m->nome] = $m->id;
        }

        $organizador = $this->conta('organizador', 'Organizador Demo', 'organizador@fightflow.test', '11111111111', '1985-03-10', Sexo::Masculino);
        $organizador2 = $this->conta('organizador', 'Equipe Fênix Promoções', 'organizador2@fightflow.test', '99999999999', '1979-06-18', Sexo::Masculino);

        $competidor = $this->conta('competidor', 'Competidor Demo', 'competidor@fightflow.test', '22222222222', '1998-07-22', Sexo::Masculino, [4, 2]);
        $capitao = $this->conta('competidorResponsavel', 'Capitao Demo', 'capitao@fightflow.test', '33333333333', '1995-11-05', Sexo::Feminino, [2, 1]);
        $responsavel = $this->conta('responsavel', 'Responsavel Demo', 'responsavel@fightflow.test', '44444444444', '1980-01-30', Sexo::Masculino);
        $atleta1 = $this->conta('competidor', 'Atleta Vinculado 1', 'atleta1@fightflow.test', '55555555555', '2002-05-14', Sexo::Masculino, [1, 1]);
        $atleta2 = $this->conta('competidor', 'Atleta Vinculado 2', 'atleta2@fightflow.test', '66666666666', '2004-09-01', Sexo::Feminino, [0, 0]);
        $veterano = $this->conta('competidor', 'Veterano Demo', 'veterano@fightflow.test', '77777777777', '1988-02-11', Sexo::Masculino, [27, 5, 2]);
        $novato = $this->conta('competidor', 'Novato Demo', 'novato@fightflow.test', '88888888888', '2003-12-03', Sexo::Masculino, [0, 0]);

        $responsavel->atletas()->attach([$atleta1->id, $atleta2->id]);

        // ================================================================
        // EVENTOS
        // ================================================================

        // E1 — fluxo completo: chaveamento concluído, rico em estados de luta.
        $e1 = $this->evento($organizador, [
            'nome' => 'Copa FightFlow de Muay Thai',
            'descricao' => 'Evento amador gratuito. Serve para ver o fluxo de inscrição e o chaveamento por inteiro.',
            'local' => 'Ginásio Municipal, Guarapuava PR',
            'data_inicio' => now()->addDays(30)->toDateString(),
            'inscricoes_inicio' => now()->subDays(10),
            'inscricoes_fim' => now()->addDays(20),
            'status' => StatusEvento::Publicado,
            'telefone_evento' => '(42) 99999-0001',
            'email_evento' => 'contato@copafightflow.com.br',
        ], ['Muay Thai', 'Boxe'], [
            ['Peso Leve', 'masculino'], ['Peso Médio', 'masculino'],
            ['Peso Pena', 'feminino'], ['Peso Leve', 'feminino'],
        ]);

        // E2 — evento pago, poucas vagas, com inscrições pendentes de pagamento.
        $e2 = $this->evento($organizador, [
            'nome' => 'Desafio K1 Guarapuava',
            'descricao' => 'Evento pago com limite de vagas. Testa a confirmação de pagamento e o bloqueio quando as vagas confirmadas esgotam.',
            'local' => 'Arena Campo Real, Guarapuava PR',
            'data_inicio' => now()->addDays(45)->toDateString(),
            'inscricoes_inicio' => now()->subDays(5),
            'inscricoes_fim' => now()->addDays(25),
            'limite_vagas' => 4,
            'taxa_inscricao' => 80.00,
            'status' => StatusEvento::Publicado,
            'telefone_evento' => '(42) 99999-0001',
        ], ['K1'], [
            ['Peso Leve', 'masculino'], ['Peso Pesado', 'masculino'], ['Peso Galo', 'feminino'],
        ]);

        // E3 — rascunho: não aparece no mural público.
        $e3 = $this->evento($organizador, [
            'nome' => 'Torneio de Boxe Amador',
            'descricao' => 'Ainda montando as categorias e a data. Rascunho não fica visível no mural.',
            'local' => 'Clube Recreativo, Guarapuava PR',
            'data_inicio' => now()->addDays(60)->toDateString(),
            'inscricoes_inicio' => now()->addDays(10),
            'inscricoes_fim' => now()->addDays(50),
            'status' => StatusEvento::Rascunho,
            'telefone_evento' => '(42) 99999-0001',
        ], ['Boxe'], [['Peso Meio-Médio', 'masculino'], ['Peso Médio', 'masculino']]);

        // E4 — segundo organizador, evento pago com boa massa de inscrições.
        $e4 = $this->evento($organizador2, [
            'nome' => 'Muay Thai Fight Night',
            'descricao' => 'Card noturno com transmissão. Organização da Equipe Fênix.',
            'local' => 'Teatro Guairacá, Guarapuava PR',
            'data_inicio' => now()->addDays(20)->toDateString(),
            'inscricoes_inicio' => now()->subDays(8),
            'inscricoes_fim' => now()->addDays(10),
            'limite_vagas' => 20,
            'taxa_inscricao' => 50.00,
            'status' => StatusEvento::Publicado,
            'telefone_evento' => '(42) 98888-0002',
            'redes_sociais_evento' => 'https://instagram.com/equipefenix',
        ], ['Muay Thai'], [['Peso Médio', 'masculino'], ['Peso Leve', 'feminino']]);

        // E5 — publicado, mas com a janela de inscrições já fechada.
        $e5 = $this->evento($organizador2, [
            'nome' => 'Copa Regional de K1',
            'descricao' => 'Inscrições encerradas. O evento ainda vai acontecer, mas o card já está fechado.',
            'local' => 'Ginásio do SESI, Guarapuava PR',
            'data_inicio' => now()->addDays(15)->toDateString(),
            'inscricoes_inicio' => now()->subDays(40),
            'inscricoes_fim' => now()->subDays(2),
            'status' => StatusEvento::Publicado,
            'telefone_evento' => '(42) 98888-0002',
        ], ['K1'], [['Peso Galo', 'masculino'], ['Peso Pena', 'masculino']]);

        // E6 — cancelado: as inscrições confirmadas viram canceladas pelo organizador.
        $e6 = $this->evento($organizador, [
            'nome' => 'Circuito Paranaense — Etapa 2',
            'descricao' => 'Etapa cancelada pela organização.',
            'local' => 'Guarapuava PR',
            'data_inicio' => now()->addDays(25)->toDateString(),
            'inscricoes_inicio' => now()->subDays(20),
            'inscricoes_fim' => now()->addDays(5),
            'limite_vagas' => 30,
            'taxa_inscricao' => 60.00,
            'status' => StatusEvento::Cancelado,
            'telefone_evento' => '(42) 99999-0001',
        ], ['Muay Thai', 'Boxe'], [['Peso Leve', 'masculino'], ['Peso Pena', 'feminino']]);

        // E7 — evento já ocorrido: chaveamento concluído com todos os resultados.
        $e7 = $this->evento($organizador, [
            'nome' => 'Copa Verão de Muay Thai',
            'descricao' => 'Edição passada, encerrada. Todas as lutas já têm resultado registrado.',
            'local' => 'Praça Cívica, Guarapuava PR',
            'data_inicio' => now()->subDays(10)->toDateString(),
            'inscricoes_inicio' => now()->subDays(40),
            'inscricoes_fim' => now()->subDays(12),
            'status' => StatusEvento::Publicado,
            'telefone_evento' => '(42) 99999-0001',
        ], ['Muay Thai'], [
            ['Peso Galo', 'masculino'], ['Peso Pena', 'masculino'], ['Peso Palha', 'feminino'],
        ]);

        // E8 — evento pago premium do segundo organizador, poucas inscrições.
        $e8 = $this->evento($organizador2, [
            'nome' => 'Noite dos Campeões',
            'descricao' => 'Convidados e ex-campeões regionais. Vagas limitadas.',
            'local' => 'Arena Campo Real, Guarapuava PR',
            'data_inicio' => now()->addDays(40)->toDateString(),
            'inscricoes_inicio' => now()->subDays(3),
            'inscricoes_fim' => now()->addDays(30),
            'limite_vagas' => 8,
            'taxa_inscricao' => 120.00,
            'status' => StatusEvento::Publicado,
            'telefone_evento' => '(42) 98888-0002',
        ], ['Muay Thai', 'K1'], [['Peso Meio-Médio', 'masculino'], ['Peso Leve', 'feminino']]);

        // ================================================================
        // E1 — inscrições + chaveamento concluído
        // ================================================================
        $mt = $this->mod['Muay Thai'];
        $boxe = $this->mod['Boxe'];
        $leveM = $this->cat['Peso Leve|masculino'];
        $medioM = $this->cat['Peso Médio|masculino'];
        $penaF = $this->cat['Peso Pena|feminino'];
        $leveF = $this->cat['Peso Leve|feminino'];

        // Peso Leve masculino: 7 ativos (6 pareáveis + 1 fora de faixa de cartel).
        $i = [];
        $i['comp'] = $this->inscrever($e1, $competidor, $mt, $leveM, StatusInscricao::Confirmada, ['inscrito_por_id' => $competidor->id]);
        $i['atl1'] = $this->inscrever($e1, $atleta1, $mt, $leveM, StatusInscricao::Confirmada, ['inscrito_por_id' => $responsavel->id]);
        $i['bruno'] = $this->inscrever($e1, $this->atleta('Bruno Alves', Sexo::Masculino, [0, 0]), $mt, $leveM, StatusInscricao::Confirmada);
        $i['diego'] = $this->inscrever($e1, $this->atleta('Diego Costa', Sexo::Masculino, [1, 0]), $mt, $leveM, StatusInscricao::Confirmada);
        $i['edu'] = $this->inscrever($e1, $this->atleta('Eduardo Lima', Sexo::Masculino, [2, 1]), $mt, $leveM, StatusInscricao::Confirmada);
        $i['fabio'] = $this->inscrever($e1, $this->atleta('Fábio Rocha', Sexo::Masculino, [3, 2]), $mt, $leveM, StatusInscricao::Confirmada);
        $i['gustavo'] = $this->inscrever($e1, $this->atleta('Gustavo Dias', Sexo::Masculino, [12, 8]), $mt, $leveM, StatusInscricao::Confirmada);

        // Peso Leve masculino: uma inscrição cancelada pelo próprio atleta.
        $this->inscrever($e1, $this->atleta('Otávio Pires', Sexo::Masculino, [3, 3]), $mt, $leveM, StatusInscricao::Cancelada, [
            'cancelada_em' => now()->subDays(4),
            'cancelada_por_id' => null,
            'motivo_cancelamento' => 'Contusão no joelho, vou ficar de fora desta edição.',
        ]);

        // Peso Pena feminino: 3 ativas + a Capitao cancelada pelo organizador.
        $i['atl2'] = $this->inscrever($e1, $atleta2, $mt, $penaF, StatusInscricao::Confirmada, ['inscrito_por_id' => $responsavel->id]);
        $i['helena'] = $this->inscrever($e1, $this->atleta('Helena Souza', Sexo::Feminino, [1, 0]), $mt, $penaF, StatusInscricao::Confirmada);
        $i['juliana'] = $this->inscrever($e1, $this->atleta('Juliana Reis', Sexo::Feminino, [2, 2]), $mt, $penaF, StatusInscricao::Confirmada);
        $this->inscrever($e1, $capitao, $mt, $penaF, StatusInscricao::Cancelada, [
            'inscrito_por_id' => $capitao->id,
            'cancelada_em' => now()->subDays(3),
            'cancelada_por_id' => $organizador->id,
            'motivo_cancelamento' => 'A categoria Peso Pena feminino não terá lutas suficientes nesta edição. Entre em contato para remanejar você para outra categoria.',
        ]);

        // Peso Médio masculino: 1 atleta, vai sozinho para a espera.
        $i['ricardo'] = $this->inscrever($e1, $this->atleta('Ricardo Nunes', Sexo::Masculino, [5, 3]), $mt, $medioM, StatusInscricao::Confirmada);

        // Peso Leve feminino: 2 atletas, uma luta.
        $i['marina'] = $this->inscrever($e1, $this->atleta('Marina Alves', Sexo::Feminino, [3, 2]), $mt, $leveF, StatusInscricao::Confirmada);
        $i['bia'] = $this->inscrever($e1, $this->atleta('Beatriz Rocha', Sexo::Feminino, [4, 1]), $mt, $leveF, StatusInscricao::Confirmada);

        // Lutas do algoritmo.
        $this->luta($e1, $i['bruno'], $i['diego'], $mt, $leveM, OrigemLuta::Algoritmo, StatusLuta::Confirmada, [
            'diferenca_cartel' => 1, 'resultado' => ResultadoLuta::AtletaA,
        ]);
        $this->luta($e1, $i['atl1'], $i['edu'], $mt, $leveM, OrigemLuta::Algoritmo, StatusLuta::Confirmada, [
            'diferenca_cartel' => 1,
        ]);
        $this->luta($e1, $i['comp'], $i['fabio'], $mt, $leveM, OrigemLuta::Algoritmo, StatusLuta::Pendente, [
            'diferenca_cartel' => 1,
        ]);
        $this->luta($e1, $i['atl2'], $i['helena'], $mt, $penaF, OrigemLuta::Algoritmo, StatusLuta::Cancelada, [
            'diferenca_cartel' => 1,
            'motivo_cancelamento' => \App\Enums\MotivoCancelamentoLuta::Lesao,
        ]);
        $this->luta($e1, $i['marina'], $i['bia'], $mt, $leveF, OrigemLuta::Algoritmo, StatusLuta::Confirmada, [
            'diferenca_cartel' => 0, 'resultado' => ResultadoLuta::Empate,
        ]);

        // Lutas casadas: montadas à mão, reusando atletas já pareados.
        $this->luta($e1, $i['comp'], $i['ricardo'], $mt, null, OrigemLuta::Casada, StatusLuta::Pendente);
        $this->luta($e1, $i['helena'], $i['marina'], $boxe, null, OrigemLuta::Casada, StatusLuta::Confirmada, [
            'resultado' => ResultadoLuta::AtletaB,
        ]);

        // Lista de espera (a tabela é reconstruída a cada disparo do algoritmo).
        $this->espera($e1, $i['gustavo'], \App\Enums\MotivoEspera::CartelIncompativel);
        $this->espera($e1, $i['juliana'], \App\Enums\MotivoEspera::SemParDisponivel);
        $this->espera($e1, $i['ricardo'], \App\Enums\MotivoEspera::SozinhoNaCategoria);

        $e1->update([
            'chaveamento_status' => StatusChaveamento::Concluido,
            'chaveamento_gerado_em' => now()->subDay(),
        ]);

        // ================================================================
        // E2 — evento pago: 3 confirmadas (pagas) + 2 pendentes
        // ================================================================
        $k1 = $this->mod['K1'];
        $this->inscrever($e2, $this->atleta('Kauê Silva', Sexo::Masculino, [4, 2]), $k1, $this->cat['Peso Leve|masculino'], StatusInscricao::Confirmada, ['valor_taxa' => 80, 'pagamento_confirmado_em' => now()->subDays(2)]);
        $this->inscrever($e2, $this->atleta('Ryan Costa', Sexo::Masculino, [6, 1]), $k1, $this->cat['Peso Pesado|masculino'], StatusInscricao::Confirmada, ['valor_taxa' => 80, 'pagamento_confirmado_em' => now()->subDay()]);
        $this->inscrever($e2, $this->atleta('Nina Prado', Sexo::Feminino, [2, 2]), $k1, $this->cat['Peso Galo|feminino'], StatusInscricao::Confirmada, ['valor_taxa' => 80, 'pagamento_confirmado_em' => now()]);
        $this->inscrever($e2, $this->atleta('Igor Melo', Sexo::Masculino, [1, 0]), $k1, $this->cat['Peso Leve|masculino'], StatusInscricao::Pendente, ['valor_taxa' => 80]);
        $this->inscrever($e2, $this->atleta('Paula Dias', Sexo::Feminino, [3, 1]), $k1, $this->cat['Peso Galo|feminino'], StatusInscricao::Pendente, ['valor_taxa' => 80]);

        // ================================================================
        // E4 — segundo organizador, boa massa; competidor@ cancelou por conta
        // ================================================================
        $medioE4 = $this->cat['Peso Médio|masculino'];
        $leveFE4 = $this->cat['Peso Leve|feminino'];
        foreach ([['Thiago Moura', [5, 3]], ['Lucas Prado', [4, 4]], ['Pedro Nunes', [2, 1]], ['André Rocha', [7, 2]], ['Caio Lima', [1, 1]]] as [$nome, $vd]) {
            $this->inscrever($e4, $this->atleta($nome, Sexo::Masculino, $vd), $mt, $medioE4, StatusInscricao::Confirmada, ['valor_taxa' => 50, 'pagamento_confirmado_em' => now()->subDays(2)]);
        }
        foreach ([['Larissa Souza', [3, 2]], ['Camila Reis', [5, 1]], ['Fernanda Dias', [0, 0]]] as [$nome, $vd]) {
            $this->inscrever($e4, $this->atleta($nome, Sexo::Feminino, $vd), $mt, $leveFE4, StatusInscricao::Confirmada, ['valor_taxa' => 50, 'pagamento_confirmado_em' => now()->subDay()]);
        }
        foreach ([['Rafael Gomes', [2, 3]], ['Bruno Teixeira', [1, 2]], ['Marcos Vinícius', [4, 0]]] as [$nome, $vd]) {
            $this->inscrever($e4, $this->atleta($nome, Sexo::Masculino, $vd), $mt, $medioE4, StatusInscricao::Pendente, ['valor_taxa' => 50]);
        }
        $this->inscrever($e4, $atleta1, $mt, $medioE4, StatusInscricao::Confirmada, ['inscrito_por_id' => $responsavel->id, 'valor_taxa' => 50, 'pagamento_confirmado_em' => now()]);
        $this->inscrever($e4, $competidor, $mt, $medioE4, StatusInscricao::Cancelada, [
            'inscrito_por_id' => $competidor->id,
            'cancelada_em' => now()->subDays(2),
            'cancelada_por_id' => null,
            'motivo_cancelamento' => 'Conflito de agenda com outro evento no mesmo fim de semana.',
        ]);
        $this->inscrever($e4, $this->atleta('Vitor Hugo', Sexo::Masculino, [3, 3]), $mt, $medioE4, StatusInscricao::Cancelada, [
            'cancelada_em' => now()->subDay(),
            'cancelada_por_id' => $organizador2->id,
            'motivo_cancelamento' => 'Categoria Peso Médio já fechada. Procure a organização para a lista de reservas.',
        ]);

        // ================================================================
        // E5 — inscrições encerradas: 6 confirmadas feitas antes da janela fechar
        // ================================================================
        foreach ([
            ['Alan Ribeiro', 'Peso Galo|masculino', [2, 2]],
            ['Douglas Farias', 'Peso Galo|masculino', [3, 1]],
            ['Emerson Luz', 'Peso Galo|masculino', [1, 4]],
            ['Wesley Pinto', 'Peso Pena|masculino', [5, 2]],
            ['Bruno Sales', 'Peso Pena|masculino', [4, 3]],
            ['Nathan Alves', 'Peso Pena|masculino', [0, 1]],
        ] as [$nome, $catKey, $vd]) {
            $this->inscrever($e5, $this->atleta($nome, Sexo::Masculino, $vd), $k1, $this->cat[$catKey], StatusInscricao::Confirmada, ['data_inscricao' => now()->subDays(20)]);
        }

        // ================================================================
        // E6 — cancelado: 5 inscrições, todas canceladas pelo organizador
        // ================================================================
        $motivoE6 = 'Evento cancelado pela organização por falta de patrocínio. A taxa paga será devolvida.';
        $this->inscrever($e6, $competidor, $mt, $this->cat['Peso Leve|masculino'], StatusInscricao::Cancelada, [
            'inscrito_por_id' => $competidor->id,
            'valor_taxa' => 60,
            'cancelada_em' => now()->subDays(2),
            'cancelada_por_id' => $organizador->id,
            'motivo_cancelamento' => $motivoE6,
        ]);
        foreach ([
            ['Sérgio Baptista', Sexo::Masculino, 'Peso Leve|masculino', [6, 6]],
            ['Cléber Antunes', Sexo::Masculino, 'Peso Leve|masculino', [2, 0]],
            ['Priscila Matos', Sexo::Feminino, 'Peso Pena|feminino', [3, 3]],
            ['Tainá Rocha', Sexo::Feminino, 'Peso Pena|feminino', [1, 1]],
        ] as [$nome, $sexo, $catKey, $vd]) {
            $this->inscrever($e6, $this->atleta($nome, $sexo, $vd), $mt, $this->cat[$catKey], StatusInscricao::Cancelada, [
                'valor_taxa' => 60,
                'cancelada_em' => now()->subDays(2),
                'cancelada_por_id' => $organizador->id,
                'motivo_cancelamento' => $motivoE6,
            ]);
        }

        // ================================================================
        // E7 — evento passado, chaveamento concluído, tudo com resultado
        // ================================================================
        $galoM = $this->cat['Peso Galo|masculino'];
        $penaM = $this->cat['Peso Pena|masculino'];
        $palhaF = $this->cat['Peso Palha|feminino'];
        $data7 = now()->subDays(38);

        $a = $this->inscrever($e7, $this->atleta('Anderson Prado', Sexo::Masculino, [8, 2]), $mt, $galoM, StatusInscricao::Confirmada, ['data_inscricao' => $data7]);
        $b = $this->inscrever($e7, $this->atleta('Vinícius Belo', Sexo::Masculino, [7, 3]), $mt, $galoM, StatusInscricao::Confirmada, ['data_inscricao' => $data7]);
        $c = $this->inscrever($e7, $this->atleta('José Andrade', Sexo::Masculino, [10, 1]), $mt, $galoM, StatusInscricao::Confirmada, ['data_inscricao' => $data7]);
        $d = $this->inscrever($e7, $this->atleta('Renan Bastos', Sexo::Masculino, [9, 2]), $mt, $galoM, StatusInscricao::Confirmada, ['data_inscricao' => $data7]);
        $e = $this->inscrever($e7, $this->atleta('Amanda Lira', Sexo::Feminino, [5, 0]), $mt, $palhaF, StatusInscricao::Confirmada, ['data_inscricao' => $data7]);
        $f = $this->inscrever($e7, $this->atleta('Poliana Bento', Sexo::Feminino, [3, 3]), $mt, $palhaF, StatusInscricao::Confirmada, ['data_inscricao' => $data7]);
        $g = $this->inscrever($e7, $this->atleta('Carlos Oliva', Sexo::Masculino, [6, 4]), $mt, $penaM, StatusInscricao::Confirmada, ['data_inscricao' => $data7]);
        $h = $this->inscrever($e7, $this->atleta('Diego Ferraz', Sexo::Masculino, [5, 4]), $mt, $penaM, StatusInscricao::Confirmada, ['data_inscricao' => $data7]);
        $j = $this->inscrever($e7, $this->atleta('Gilberto Nunes', Sexo::Masculino, [1, 9]), $mt, $penaM, StatusInscricao::Confirmada, ['data_inscricao' => $data7]);

        $this->luta($e7, $a, $b, $mt, $galoM, OrigemLuta::Algoritmo, StatusLuta::Confirmada, ['diferenca_cartel' => 0, 'resultado' => ResultadoLuta::AtletaA]);
        $this->luta($e7, $c, $d, $mt, $galoM, OrigemLuta::Algoritmo, StatusLuta::Confirmada, ['diferenca_cartel' => 0, 'resultado' => ResultadoLuta::AtletaB]);
        $this->luta($e7, $e, $f, $mt, $palhaF, OrigemLuta::Algoritmo, StatusLuta::Confirmada, ['diferenca_cartel' => 1, 'resultado' => ResultadoLuta::Empate]);
        $this->luta($e7, $g, $h, $mt, $penaM, OrigemLuta::Algoritmo, StatusLuta::Confirmada, ['diferenca_cartel' => 0, 'resultado' => ResultadoLuta::AtletaA]);
        $this->espera($e7, $j, \App\Enums\MotivoEspera::CartelIncompativel);

        $e7->update([
            'chaveamento_status' => StatusChaveamento::Concluido,
            'chaveamento_gerado_em' => now()->subDays(25),
        ]);

        // ================================================================
        // E8 — pago premium, poucas inscrições
        // ================================================================
        $mmE8 = $this->cat['Peso Meio-Médio|masculino'];
        $this->inscrever($e8, $veterano, $mt, $mmE8, StatusInscricao::Confirmada, ['inscrito_por_id' => $veterano->id, 'valor_taxa' => 120, 'pagamento_confirmado_em' => now()]);
        $this->inscrever($e8, $this->atleta('Rodrigo Sena', Sexo::Masculino, [15, 6]), $k1, $mmE8, StatusInscricao::Confirmada, ['valor_taxa' => 120, 'pagamento_confirmado_em' => now()]);
        $this->inscrever($e8, $this->atleta('Henrique Vale', Sexo::Masculino, [11, 4]), $mt, $mmE8, StatusInscricao::Pendente, ['valor_taxa' => 120]);
    }

    // ------------------------------------------------------------------

    private function conta(string $estado, string $nome, string $email, string $cpf, string $nascimento, Sexo $sexo, ?array $vd = null): User
    {
        $extra = [];
        if ($vd !== null) {
            [$v, $d, $e] = [$vd[0], $vd[1], $vd[2] ?? 0];
            $extra = ['cartel' => $v + $d + $e, 'vitorias' => $v, 'derrotas' => $d, 'empates' => $e];
        }

        return User::factory()->{$estado}()->create([
            'name' => $nome,
            'email' => $email,
            'cpf' => $cpf,
            'telefone' => '4299999'.substr($cpf, 0, 4),
            'data_nascimento' => $nascimento,
            'sexo' => $sexo,
            ...$extra,
        ]);
    }

    private function atleta(string $nome, Sexo $sexo, array $vd): User
    {
        [$v, $d] = $vd;

        return User::factory()->competidor()->create([
            'name' => $nome,
            'sexo' => $sexo,
            'cartel' => $v + $d,
            'vitorias' => $v,
            'derrotas' => $d,
        ]);
    }

    private function evento(User $organizador, array $attrs, array $modalidades, array $categorias): Evento
    {
        $evento = Evento::create([
            'organizador_id' => $organizador->id,
            'limite_vagas' => null,
            'taxa_inscricao' => null,
            ...$attrs,
        ]);
        $evento->modalidades()->attach(array_map(fn ($n) => $this->mod[$n], $modalidades));
        $evento->categoriasPeso()->attach(array_map(fn ($c) => $this->cat["{$c[0]}|{$c[1]}"], $categorias));

        return $evento;
    }

    private function inscrever(Evento $evento, User $atleta, int $modalidade, int $categoria, StatusInscricao $status, array $extras = []): Inscricao
    {
        return Inscricao::create([
            'evento_id' => $evento->id,
            'atleta_id' => $atleta->id,
            'inscrito_por_id' => $extras['inscrito_por_id'] ?? $atleta->id,
            'modalidade_id' => $modalidade,
            'categoria_peso_id' => $categoria,
            'status' => $status,
            'aceite_termo_aptidao' => true,
            'data_inscricao' => $extras['data_inscricao'] ?? now()->subDays(random_int(1, 8)),
            'valor_taxa' => $extras['valor_taxa'] ?? null,
            'pagamento_confirmado_em' => $extras['pagamento_confirmado_em'] ?? null,
            'cancelada_em' => $extras['cancelada_em'] ?? null,
            'cancelada_por_id' => $extras['cancelada_por_id'] ?? null,
            'motivo_cancelamento' => $extras['motivo_cancelamento'] ?? null,
        ]);
    }

    private function luta(Evento $evento, Inscricao $a, Inscricao $b, int $modalidade, ?int $categoria, OrigemLuta $origem, StatusLuta $status, array $extras = []): Luta
    {
        return Luta::create([
            'evento_id' => $evento->id,
            'inscricao_a_id' => $a->id,
            'inscricao_b_id' => $b->id,
            'modalidade_id' => $modalidade,
            'categoria_peso_id' => $categoria,
            'diferenca_cartel' => $extras['diferenca_cartel'] ?? null,
            'origem' => $origem,
            'status' => $status,
            'resultado' => $extras['resultado'] ?? null,
            'motivo_cancelamento' => $extras['motivo_cancelamento'] ?? null,
            'motivo_cancelamento_outro' => $extras['motivo_cancelamento_outro'] ?? null,
        ]);
    }

    private function espera(Evento $evento, Inscricao $inscricao, \App\Enums\MotivoEspera $motivo): AtletaEmEspera
    {
        return AtletaEmEspera::create([
            'evento_id' => $evento->id,
            'inscricao_id' => $inscricao->id,
            'motivo' => $motivo,
            'entrou_em' => now()->subDay(),
        ]);
    }
}
