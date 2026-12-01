<?php

namespace Database\Seeders;

use App\Enums\MotivoCancelamentoLuta;
use App\Enums\MotivoEspera;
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
 * Massa de demonstração para a apresentação do TCC.
 *
 * A ideia é um circuito regional amador de Guarapuava/PR com história coerente:
 * seis eventos que já aconteceram (cinco com resultados, lista de espera e lutas
 * canceladas por lesão, e um encerrado com o resultado ainda por publicar), e
 * vários eventos futuros em todos os estados que a interface mostra (aberto,
 * encerrado, rascunho, cancelado, pago com pendências).
 *
 * Não existe cartel declarado. O cartel de cada atleta é sempre derivado das
 * lutas confirmadas dos eventos já ocorridos, calculado na hora por
 * App\Support\CartelDoPerfil. Aqui só semeamos as lutas; os números do perfil
 * saem delas.
 *
 * Senha de todas as contas: password
 */
class DevSeeder extends Seeder
{
    /** @var array<string,int> */
    private array $cat = [];

    /** @var array<string,int> */
    private array $mod = [];

    public function run(): void
    {
        foreach (CategoriaPeso::whereNull('evento_personalizado_id')->get() as $c) {
            $this->cat["{$c->nome}|{$c->sexo->value}"] = $c->id;
        }
        foreach (Modalidade::all() as $m) {
            $this->mod[$m->nome] = $m->id;
        }

        $mt = $this->mod['Muay Thai'];
        $k1 = $this->mod['K1'];
        $boxe = $this->mod['Boxe'];

        $galoM = $this->cat['Peso Galo|masculino'];
        $penaM = $this->cat['Peso Pena|masculino'];
        $leveM = $this->cat['Peso Leve|masculino'];
        $medioM = $this->cat['Peso Médio|masculino'];
        $mmM = $this->cat['Peso Meio-Médio|masculino'];
        $pesadoM = $this->cat['Peso Pesado|masculino'];
        $penaF = $this->cat['Peso Pena|feminino'];
        $leveF = $this->cat['Peso Leve|feminino'];
        $galoF = $this->cat['Peso Galo|feminino'];
        $palhaF = $this->cat['Peso Palha|feminino'];

        // ================================================================
        // CONTAS FIXAS
        // ================================================================
        $organizador = $this->conta('organizador', 'Rafael Moreira', 'organizador@fightflow.test', '12345678143', '1985-03-10', Sexo::Masculino);
        $organizador2 = $this->conta('organizador', 'Equipe Fênix Promoções', 'organizador2@fightflow.test', '98765432100', '1979-06-18', Sexo::Masculino);

        $competidor = $this->conta('competidor', 'Mateus Carvalho', 'competidor@fightflow.test', '23456789254', '1998-07-22', Sexo::Masculino);
        $capitao = $this->conta('competidorResponsavel', 'Bianca Ferreira', 'capitao@fightflow.test', '34567890337', '1995-11-05', Sexo::Feminino);
        $responsavel = $this->conta('responsavel', 'Roberto Almeida', 'responsavel@fightflow.test', '45678901400', '1980-01-30', Sexo::Masculino);
        $atleta1 = $this->conta('competidor', 'Gabriel Almeida', 'atleta1@fightflow.test', '56789012575', '2002-05-14', Sexo::Masculino);
        $atleta2 = $this->conta('competidor', 'Sofia Almeida', 'atleta2@fightflow.test', '67890123620', '2004-09-01', Sexo::Feminino);
        $veterano = $this->conta('competidor', 'Sandro Medeiros', 'veterano@fightflow.test', '78901234777', '1988-02-11', Sexo::Masculino);
        $novato = $this->conta('competidor', 'Kevin Santana', 'novato@fightflow.test', '89012345804', '2003-12-03', Sexo::Masculino);

        $responsavel->atletas()->attach([$atleta1->id, $atleta2->id]);

        // ================================================================
        // ELENCO DE LUTADORES DO CIRCUITO
        // ================================================================
        // Peso Galo masculino — quarteto que se cruza em quase todo evento
        $anderson = $this->atleta('Anderson Prado', Sexo::Masculino);   // promessa em ascensão, quase invicto
        $vinicius = $this->atleta('Vinícius Belo', Sexo::Masculino);    // pegador, coleciona derrotas
        $jose = $this->atleta('José Andrade', Sexo::Masculino);         // veterano invicto da categoria
        $renan = $this->atleta('Renan Bastos', Sexo::Masculino);        // fase ruim, chegou a se machucar

        // Peso Palha feminino
        $amanda = $this->atleta('Amanda Lira', Sexo::Feminino);         // invicta
        $poliana = $this->atleta('Poliana Bento', Sexo::Feminino);
        $beatriz = $this->atleta('Beatriz Nunes', Sexo::Feminino);
        $larissaP = $this->atleta('Larissa Souza', Sexo::Feminino);

        // Peso Pena masculino
        $carlos = $this->atleta('Carlos Oliva', Sexo::Masculino);
        $diegoF = $this->atleta('Diego Ferraz', Sexo::Masculino);
        $gilberto = $this->atleta('Gilberto Nunes', Sexo::Masculino);   // ainda somando as primeiras lutas

        // Peso Meio-Médio masculino — a rivalidade da casa
        $marcelo = $this->atleta('Marcelo Katz', Sexo::Masculino);

        // Peso Leve masculino
        $fabio = $this->atleta('Fábio Rocha', Sexo::Masculino);         // veterano da categoria, invicto
        $igor = $this->atleta('Igor Melo', Sexo::Masculino);
        $diegoC = $this->atleta('Diego Costa', Sexo::Masculino);
        $eduardo = $this->atleta('Eduardo Lima', Sexo::Masculino);
        $otavio = $this->atleta('Otávio Pires', Sexo::Masculino);

        // Peso Galo feminino
        $nina = $this->atleta('Nina Prado', Sexo::Feminino);

        // A Bianca é capitã de equipe: compete e também inscreve dois companheiros
        $capitao->atletas()->attach([$carlos->id, $poliana->id]);

        // ================================================================
        // EVENTOS JÁ OCORRIDOS (do mais antigo ao mais recente)
        // ================================================================

        // E11 — a temporada retrasada, kickboxing
        $e11 = $this->eventoPassado($organizador2, 'Circuito Amador — Etapa de Inverno', 'Kickboxing (K1), primeira etapa da temporada retrasada.', 'Ginásio do SESI, Guarapuava PR', 190, ['K1'], [
            ['Peso Galo', 'masculino'], ['Peso Meio-Médio', 'masculino'],
            ['Peso Leve', 'masculino'], ['Peso Palha', 'feminino'], ['Peso Galo', 'feminino'],
        ]);
        $this->disputar($e11, $anderson, $vinicius, $k1, $galoM, ResultadoLuta::AtletaA);
        $this->disputar($e11, $jose, $renan, $k1, $galoM, ResultadoLuta::AtletaA);
        $this->disputar($e11, $marcelo, $veterano, $k1, $mmM, ResultadoLuta::AtletaA);
        $this->disputar($e11, $fabio, $igor, $k1, $leveM, ResultadoLuta::AtletaA);
        $this->disputar($e11, $competidor, $diegoC, $k1, $leveM, ResultadoLuta::AtletaA);
        $this->disputar($e11, $amanda, $poliana, $k1, $palhaF, ResultadoLuta::AtletaA);
        $this->disputar($e11, $beatriz, $larissaP, $k1, $palhaF, ResultadoLuta::AtletaA);
        $this->disputar($e11, $capitao, $nina, $k1, $galoF, ResultadoLuta::AtletaA);

        // E10 — segunda etapa da temporada retrasada, muay thai e boxe
        $e10 = $this->eventoPassado($organizador, 'Circuito Amador — Etapa de Primavera', 'Segunda etapa, muay thai e boxe.', 'Arena Campo Real, Guarapuava PR', 150, ['Muay Thai', 'Boxe'], [
            ['Peso Galo', 'masculino'], ['Peso Pena', 'masculino'], ['Peso Meio-Médio', 'masculino'],
            ['Peso Leve', 'masculino'], ['Peso Palha', 'feminino'], ['Peso Galo', 'feminino'],
        ]);
        $this->disputar($e10, $jose, $anderson, $mt, $galoM, ResultadoLuta::AtletaA);
        $this->disputar($e10, $vinicius, $renan, $mt, $galoM, ResultadoLuta::AtletaB);
        $this->disputar($e10, $veterano, $marcelo, $boxe, $mmM, ResultadoLuta::Empate);
        $this->disputar($e10, $carlos, $gilberto, $mt, $penaM, ResultadoLuta::AtletaA);
        $this->disputar($e10, $diegoF, $carlos, $mt, $penaM, ResultadoLuta::AtletaB);
        $this->disputar($e10, $fabio, $otavio, $mt, $leveM, ResultadoLuta::AtletaA);
        $this->disputar($e10, $eduardo, $diegoC, $mt, $leveM, ResultadoLuta::AtletaA);
        $this->disputar($e10, $amanda, $beatriz, $mt, $palhaF, ResultadoLuta::AtletaA);
        $this->disputar($e10, $poliana, $larissaP, $mt, $palhaF, ResultadoLuta::AtletaA);
        $this->disputar($e10, $capitao, $nina, $mt, $galoF, ResultadoLuta::AtletaB);

        // E9 — a temporada passada, kickboxing, organização da Equipe Fênix
        $e9 = $this->eventoPassado($organizador2, 'Desafio de Kickboxing de Abertura', 'Abertura da temporada passada, em kickboxing (K1).', 'Ginásio do SESI, Guarapuava PR', 98, ['K1'], [
            ['Peso Meio-Médio', 'masculino'], ['Peso Galo', 'masculino'],
            ['Peso Leve', 'masculino'], ['Peso Galo', 'feminino'],
        ]);
        $this->disputar($e9, $veterano, $marcelo, $k1, $mmM, ResultadoLuta::AtletaA);
        $this->disputar($e9, $anderson, $renan, $k1, $galoM, ResultadoLuta::AtletaA);
        $this->disputar($e9, $jose, $vinicius, $k1, $galoM, ResultadoLuta::AtletaA);
        $this->disputar($e9, $competidor, $igor, $k1, $leveM, ResultadoLuta::AtletaA);
        $this->disputar($e9, $fabio, $atleta1, $k1, $leveM, ResultadoLuta::AtletaA);
        $this->disputar($e9, $capitao, $nina, $k1, $galoF, ResultadoLuta::AtletaA);

        // E8 — Circuito Paranaense Etapa 2 (a etapa anterior à que foi cancelada)
        $e8 = $this->eventoPassado($organizador, 'Circuito Paranaense — Etapa 2', 'Segunda etapa do circuito estadual amador.', 'Arena Campo Real, Guarapuava PR', 63, ['Muay Thai', 'Boxe'], [
            ['Peso Galo', 'masculino'], ['Peso Palha', 'feminino'],
            ['Peso Meio-Médio', 'masculino'], ['Peso Leve', 'masculino'],
        ], pago: true);
        $this->disputar($e8, $vinicius, $jose, $mt, $galoM, ResultadoLuta::AtletaA);
        // Renan se machucou na pesagem e a luta com o Anderson foi cancelada
        $this->disputar($e8, $anderson, $renan, $mt, $galoM, null, StatusLuta::Cancelada, ['motivo' => MotivoCancelamentoLuta::Lesao]);
        $this->disputar($e8, $amanda, $beatriz, $mt, $palhaF, ResultadoLuta::AtletaA);
        $this->disputar($e8, $poliana, $larissaP, $mt, $palhaF, ResultadoLuta::AtletaA);
        $this->disputar($e8, $veterano, $marcelo, $boxe, $mmM, ResultadoLuta::Empate);
        $this->disputar($e8, $otavio, $this->atleta('Kauê Silva', Sexo::Masculino), $mt, $leveM, ResultadoLuta::AtletaA);

        // E7 — Copa Verão, a edição passada mais recente
        $e7 = $this->eventoPassado($organizador, 'Copa Verão de Muay Thai', 'Edição de verão, encerrada. Todas as lutas com resultado.', 'Praça Cívica, Guarapuava PR', 28, ['Muay Thai'], [
            ['Peso Galo', 'masculino'], ['Peso Palha', 'feminino'],
            ['Peso Pena', 'masculino'], ['Peso Leve', 'masculino'],
        ]);
        $this->disputar($e7, $anderson, $vinicius, $mt, $galoM, ResultadoLuta::AtletaA);
        $this->disputar($e7, $jose, $renan, $mt, $galoM, ResultadoLuta::AtletaA);
        $this->disputar($e7, $amanda, $poliana, $mt, $palhaF, ResultadoLuta::AtletaA);
        $this->disputar($e7, $beatriz, $larissaP, $mt, $palhaF, ResultadoLuta::Empate);
        $this->disputar($e7, $carlos, $diegoF, $mt, $penaM, ResultadoLuta::AtletaA);
        $this->disputar($e7, $fabio, $competidor, $mt, $leveM, ResultadoLuta::AtletaA);
        $this->disputar($e7, $diegoC, $eduardo, $mt, $leveM, ResultadoLuta::AtletaA);
        // Gilberto sobrou no grupo ímpar: Carlos e Diego tinham a diferença menor
        $this->esperaDe($e7, $gilberto, $mt, $penaM, MotivoEspera::SemParDisponivel);

        // ================================================================
        // EVENTO FUTURO COM CHAVEAMENTO GERADO — o carro-chefe da demo
        // ================================================================
        $bruno = $this->atleta('Bruno Alves', Sexo::Masculino);
        $gustavo = $this->atleta('Gustavo Dias', Sexo::Masculino);   // muito mais rodado que o grupo da categoria
        $ricardo = $this->atleta('Ricardo Nunes', Sexo::Masculino);
        $helena = $this->atleta('Helena Souza', Sexo::Feminino);
        $juliana = $this->atleta('Juliana Reis', Sexo::Feminino);
        $marina = $this->atleta('Marina Alves', Sexo::Feminino);
        $fernanda = $this->atleta('Fernanda Dias', Sexo::Feminino);

        // Gustavo carrega histórico de sobra para a categoria (mais três lutas
        // na série da Equipe Fênix, no fim): sobra na lista de espera
        $this->disputar($e11, $gustavo, $this->atleta('Renato Galvão', Sexo::Masculino), $k1, $leveM, ResultadoLuta::AtletaA);
        $this->disputar($e10, $gustavo, $this->atleta('Felipe Dorneles', Sexo::Masculino), $mt, $leveM, ResultadoLuta::AtletaA);
        $this->disputar($e9, $gustavo, $this->atleta('Caio Mendes', Sexo::Masculino), $k1, $leveM, ResultadoLuta::AtletaA);
        $this->disputar($e8, $gustavo, $this->atleta('Murilo Torres', Sexo::Masculino), $mt, $leveM, ResultadoLuta::AtletaA);
        $this->disputar($e7, $gustavo, $this->atleta('Henrique Lacerda', Sexo::Masculino), $mt, $leveM, ResultadoLuta::AtletaB);

        $e1 = $this->evento($organizador, [
            'nome' => 'Copa FightFlow de Muay Thai',
            'descricao' => 'Evento amador gratuito. Inscrições abertas e chaveamento gerado, aguardando a divulgação.',
            'local' => 'Ginásio Municipal, Guarapuava PR',
            'data_inicio' => now()->addDays(32)->toDateString(),
            'inscricoes_inicio' => now()->subDays(10),
            'inscricoes_fim' => now()->addDays(22),
            'status' => StatusEvento::Publicado,
            'telefone_evento' => '(42) 99999-0001',
            'email_evento' => 'contato@copafightflow.com.br',
            'chaveamento_status' => StatusChaveamento::Concluido,
            'chaveamento_gerado_em' => now()->subDays(1),
            // Gerado e ainda NÃO divulgado de propósito: é o evento para o
            // organizador revisar o card e publicar. Enquanto isto for nulo, o
            // evento público mostra "o chaveamento ainda não foi divulgado".
            'chaveamento_publicado_em' => null,
        ], ['Muay Thai', 'Boxe'], [
            ['Peso Leve', 'masculino'], ['Peso Pena', 'feminino'],
            ['Peso Médio', 'masculino'], ['Peso Leve', 'feminino'],
        ]);

        // Peso Leve M: três pares fecham pela proximidade de cartel; Gustavo sobra
        $iBruno = $this->inscricaoDe($e1, $bruno, $mt, $leveM);
        $iAtl1 = $this->inscricaoDe($e1, $atleta1, $mt, $leveM, ['inscrito_por_id' => $responsavel->id]);
        $iDiegoC = $this->inscricaoDe($e1, $diegoC, $mt, $leveM);
        $iEduardo = $this->inscricaoDe($e1, $eduardo, $mt, $leveM);
        $iComp = $this->inscricaoDe($e1, $competidor, $mt, $leveM, ['inscrito_por_id' => $competidor->id]);
        $iOtavio = $this->inscricaoDe($e1, $otavio, $mt, $leveM);
        $this->lutaEntre($e1, $iBruno, $iAtl1, $mt, $leveM, StatusLuta::Pendente);
        $this->lutaEntre($e1, $iDiegoC, $iEduardo, $mt, $leveM, StatusLuta::Confirmada);
        $this->lutaEntre($e1, $iComp, $iOtavio, $mt, $leveM, StatusLuta::Confirmada);
        $this->esperaDe($e1, $gustavo, $mt, $leveM, MotivoEspera::CartelIncompativel);

        // Peso Pena F: a Bianca teve a inscrição cancelada pelo organizador
        $iAtl2 = $this->inscricaoDe($e1, $atleta2, $mt, $penaF, ['inscrito_por_id' => $responsavel->id]);
        $iHelena = $this->inscricaoDe($e1, $helena, $mt, $penaF);
        $this->inscrever($e1, $capitao, $mt, $penaF, StatusInscricao::Cancelada, [
            'inscrito_por_id' => $capitao->id,
            'cancelada_em' => now()->subDays(3),
            'cancelada_por_id' => $organizador->id,
            'motivo_cancelamento' => 'A categoria Peso Pena feminino não terá lutas suficientes nesta edição. Entre em contato para remanejar você para outra categoria.',
        ]);
        // Uma das atletas se machucou no treino e a luta foi cancelada
        $this->lutaEntre($e1, $iAtl2, $iHelena, $mt, $penaF, StatusLuta::Cancelada, [
            'motivo_cancelamento' => MotivoCancelamentoLuta::Lesao,
        ]);
        $this->esperaDe($e1, $juliana, $mt, $penaF, MotivoEspera::SemParDisponivel);

        // Peso Médio M: um atleta só
        $this->esperaDe($e1, $ricardo, $mt, $medioM, MotivoEspera::SozinhoNaCategoria);

        // Peso Leve F: uma luta
        $iMarina = $this->inscricaoDe($e1, $marina, $mt, $leveF);
        $iFernanda = $this->inscricaoDe($e1, $fernanda, $mt, $leveF);
        $this->lutaEntre($e1, $iMarina, $iFernanda, $mt, $leveF, StatusLuta::Pendente);

        // Lutas casadas montadas pelo organizador (reusam atletas já pareados)
        $this->luta($e1, $iComp, $this->inscricaoDe($e1, $ricardo, $mt, $medioM), $mt, null, OrigemLuta::Casada, StatusLuta::Pendente);
        $this->luta($e1, $iHelena, $iMarina, $boxe, null, OrigemLuta::Casada, StatusLuta::Confirmada);

        // Inscrição cancelada pelo próprio atleta
        $this->inscrever($e1, $this->atleta('Leandro Dias', Sexo::Masculino), $mt, $leveM, StatusInscricao::Cancelada, [
            'cancelada_em' => now()->subDays(5),
            'motivo_cancelamento' => 'Contusão no joelho durante a preparação, vou ficar de fora desta edição.',
        ]);

        // ================================================================
        // OUTROS EVENTOS FUTUROS
        // ================================================================

        // E2 — pago, poucas vagas, com pendências de pagamento
        $e2 = $this->evento($organizador, [
            'nome' => 'Desafio K1 Guarapuava',
            'descricao' => 'Evento pago com limite de vagas. A inscrição nasce pendente e o organizador confirma o pagamento.',
            'local' => 'Arena Campo Real, Guarapuava PR',
            'data_inicio' => now()->addDays(46)->toDateString(),
            'inscricoes_inicio' => now()->subDays(6),
            'inscricoes_fim' => now()->addDays(28),
            'limite_vagas' => 6,
            'taxa_inscricao' => 80.00,
            'status' => StatusEvento::Publicado,
            'telefone_evento' => '(42) 99999-0001',
        ], ['K1'], [['Peso Leve', 'masculino'], ['Peso Pesado', 'masculino'], ['Peso Galo', 'feminino']]);
        $this->inscrever($e2, $this->atleta('Ryan Costa', Sexo::Masculino), $k1, $pesadoM, StatusInscricao::Confirmada, ['valor_taxa' => 80, 'pagamento_confirmado_em' => now()->subDay()]);
        $this->inscrever($e2, $nina, $k1, $galoF, StatusInscricao::Confirmada, ['valor_taxa' => 80, 'pagamento_confirmado_em' => now()]);
        $this->inscrever($e2, $this->atleta('Paulo Reis', Sexo::Masculino), $k1, $leveM, StatusInscricao::Confirmada, ['valor_taxa' => 80, 'pagamento_confirmado_em' => now()]);
        $this->inscrever($e2, $igor, $k1, $leveM, StatusInscricao::Pendente, ['valor_taxa' => 80]);
        $this->inscrever($e2, $this->atleta('Camila Reis', Sexo::Feminino), $k1, $galoF, StatusInscricao::Pendente, ['valor_taxa' => 80]);

        // E12 — publicado, com massa confirmada e SEM chaveamento gerado.
        // É o evento para demonstrar a geração do chaveamento pela primeira vez:
        // 10 confirmadas devem virar 4 lutas mais 2 na lista de espera (um grupo
        // ímpar no Peso Leve e um atleta sozinho no Peso Médio). As 2 pendentes
        // ficam de fora, que é a regra do algoritmo.
        $e12 = $this->evento($organizador, [
            'nome' => 'Copa Guarapuava de Muay Thai',
            'descricao' => 'Inscrições abertas e chaveamento ainda não gerado. Serve para gerar o pareamento do zero.',
            'local' => 'Ginásio Municipal, Guarapuava PR',
            'data_inicio' => now()->addDays(26)->toDateString(),
            'inscricoes_inicio' => now()->subDays(15),
            'inscricoes_fim' => now()->addDays(9),
            'status' => StatusEvento::Publicado,
            'telefone_evento' => '(42) 99999-0001',
            'email_evento' => 'contato@copaguarapuava.com.br',
        ], ['Muay Thai'], [
            ['Peso Leve', 'masculino'], ['Peso Pena', 'feminino'], ['Peso Médio', 'masculino'],
        ]);

        // Peso Leve masculino: cinco confirmados, número ímpar de propósito
        foreach ([$fabio, $igor, $diegoC, $eduardo, $otavio] as $atleta) {
            $this->inscrever($e12, $atleta, $mt, $leveM, StatusInscricao::Confirmada);
        }

        // Peso Pena feminino: quatro confirmadas, uma delas inscrita pelo responsável
        $this->inscrever($e12, $helena, $mt, $penaF, StatusInscricao::Confirmada);
        $this->inscrever($e12, $juliana, $mt, $penaF, StatusInscricao::Confirmada);
        $this->inscrever($e12, $amanda, $mt, $penaF, StatusInscricao::Confirmada);
        $this->inscrever($e12, $atleta2, $mt, $penaF, StatusInscricao::Confirmada, ['inscrito_por_id' => $responsavel->id]);

        // Peso Médio masculino: um atleta só, vai para a lista de espera
        $this->inscrever($e12, $ricardo, $mt, $medioM, StatusInscricao::Confirmada);

        // Pendentes: não entram no chaveamento enquanto não forem confirmadas
        $this->inscrever($e12, $novato, $mt, $leveM, StatusInscricao::Pendente, ['inscrito_por_id' => $novato->id]);
        $this->inscrever($e12, $capitao, $mt, $penaF, StatusInscricao::Pendente, ['inscrito_por_id' => $capitao->id]);

        // E3 — rascunho: não aparece no mural, ninguém se inscreve
        $this->evento($organizador, [
            'nome' => 'Torneio de Boxe Amador',
            'descricao' => 'Ainda montando categorias e data. Não fica visível no mural enquanto for rascunho.',
            'local' => 'Clube Recreativo, Guarapuava PR',
            'data_inicio' => now()->addDays(75)->toDateString(),
            'inscricoes_inicio' => now()->addDays(15),
            'inscricoes_fim' => now()->addDays(60),
            'status' => StatusEvento::Rascunho,
            'telefone_evento' => '(42) 99999-0001',
        ], ['Boxe'], [['Peso Meio-Médio', 'masculino'], ['Peso Médio', 'masculino']]);

        // E4 — segundo organizador, pago, boa massa
        $e4 = $this->evento($organizador2, [
            'nome' => 'Muay Thai Fight Night',
            'descricao' => 'Card noturno com transmissão. Organização da Equipe Fênix.',
            'local' => 'Teatro Guairacá, Guarapuava PR',
            'data_inicio' => now()->addDays(18)->toDateString(),
            'inscricoes_inicio' => now()->subDays(8),
            'inscricoes_fim' => now()->addDays(10),
            'limite_vagas' => 16,
            'taxa_inscricao' => 50.00,
            'status' => StatusEvento::Publicado,
            'telefone_evento' => '(42) 98888-0002',
            'redes_sociais_evento' => 'https://instagram.com/equipefenix',
        ], ['Muay Thai'], [['Peso Médio', 'masculino'], ['Peso Leve', 'feminino']]);
        foreach (['Thiago Moura', 'Lucas Prado', 'Pedro Nunes', 'André Rocha'] as $n) {
            $this->inscrever($e4, $this->atleta($n, Sexo::Masculino), $mt, $medioM, StatusInscricao::Confirmada, ['valor_taxa' => 50, 'pagamento_confirmado_em' => now()->subDays(2)]);
        }
        foreach (['Larissa Melo', 'Camila Dias', 'Fernanda Reis'] as $n) {
            $this->inscrever($e4, $this->atleta($n, Sexo::Feminino), $mt, $leveF, StatusInscricao::Confirmada, ['valor_taxa' => 50, 'pagamento_confirmado_em' => now()->subDay()]);
        }
        $this->inscrever($e4, $novato, $mt, $medioM, StatusInscricao::Confirmada, ['inscrito_por_id' => $novato->id, 'valor_taxa' => 50, 'pagamento_confirmado_em' => now()]);
        foreach (['Rafael Gomes', 'Bruno Teixeira', 'Marcos Souza'] as $n) {
            $this->inscrever($e4, $this->atleta($n, Sexo::Masculino), $mt, $medioM, StatusInscricao::Pendente, ['valor_taxa' => 50]);
        }
        $this->inscrever($e4, $competidor, $mt, $medioM, StatusInscricao::Cancelada, [
            'inscrito_por_id' => $competidor->id,
            'cancelada_em' => now()->subDays(2),
            'motivo_cancelamento' => 'Conflito de agenda com outro evento no mesmo fim de semana.',
        ]);
        $this->inscrever($e4, $this->atleta('Vitor Hugo', Sexo::Masculino), $mt, $medioM, StatusInscricao::Cancelada, [
            'cancelada_em' => now()->subDay(),
            'cancelada_por_id' => $organizador2->id,
            'motivo_cancelamento' => 'Categoria Peso Médio já fechada. Procure a organização para a lista de reservas.',
        ]);

        // E5 — inscrições encerradas, evento ainda vai acontecer
        $e5 = $this->evento($organizador2, [
            'nome' => 'Copa Regional de K1',
            'descricao' => 'Inscrições encerradas. O card já está fechado, o evento acontece nas próximas semanas.',
            'local' => 'Ginásio do SESC, Guarapuava PR',
            'data_inicio' => now()->addDays(12)->toDateString(),
            'inscricoes_inicio' => now()->subDays(40),
            'inscricoes_fim' => now()->subDays(2),
            'status' => StatusEvento::Publicado,
            'telefone_evento' => '(42) 98888-0002',
        ], ['K1'], [['Peso Meio-Médio', 'masculino'], ['Peso Galo', 'masculino']]);
        $this->inscrever($e5, $veterano, $k1, $mmM, StatusInscricao::Confirmada, ['inscrito_por_id' => $veterano->id, 'data_inscricao' => now()->subDays(20)]);
        foreach (['Alan Ribeiro', 'Douglas Farias', 'Emerson Luz'] as $n) {
            $this->inscrever($e5, $this->atleta($n, Sexo::Masculino), $k1, $galoM, StatusInscricao::Confirmada, ['data_inscricao' => now()->subDays(20)]);
        }
        foreach (['Wesley Pinto', 'Bruno Sales'] as $n) {
            $this->inscrever($e5, $this->atleta($n, Sexo::Masculino), $k1, $mmM, StatusInscricao::Confirmada, ['data_inscricao' => now()->subDays(20)]);
        }

        // E6 — cancelado: todas as inscrições viram canceladas pelo organizador
        $e6 = $this->evento($organizador, [
            'nome' => 'Circuito Paranaense — Etapa 3',
            'descricao' => 'Etapa cancelada pela organização.',
            'local' => 'Guarapuava PR',
            'data_inicio' => now()->addDays(22)->toDateString(),
            'inscricoes_inicio' => now()->subDays(20),
            'inscricoes_fim' => now()->addDays(5),
            'limite_vagas' => 30,
            'taxa_inscricao' => 60.00,
            'status' => StatusEvento::Cancelado,
            // Cancelado há poucos dias: é o caso comum da aba de cancelados,
            // com a contagem do expurgo ainda folgada.
            'cancelado_em' => now()->subDays(4),
            'telefone_evento' => '(42) 99999-0001',
        ], ['Muay Thai', 'Boxe'], [['Peso Leve', 'masculino'], ['Peso Pena', 'feminino']]);
        $motivoE6 = 'Evento cancelado pela organização por falta de patrocínio. A taxa paga será devolvida.';
        $this->inscrever($e6, $competidor, $mt, $leveM, StatusInscricao::Cancelada, [
            'inscrito_por_id' => $competidor->id, 'valor_taxa' => 60,
            'cancelada_em' => now()->subDays(2), 'cancelada_por_id' => $organizador->id, 'motivo_cancelamento' => $motivoE6,
        ]);
        foreach ([
            ['Sérgio Baptista', Sexo::Masculino, $leveM],
            ['Cléber Antunes', Sexo::Masculino, $leveM],
            ['Priscila Matos', Sexo::Feminino, $penaF],
            ['Tainá Rocha', Sexo::Feminino, $penaF],
        ] as [$n, $sexo, $c]) {
            $this->inscrever($e6, $this->atleta($n, $sexo), $mt, $c, StatusInscricao::Cancelada, [
                'valor_taxa' => 60, 'cancelada_em' => now()->subDays(2),
                'cancelada_por_id' => $organizador->id, 'motivo_cancelamento' => $motivoE6,
            ]);
        }

        // ================================================================
        // E13 — EVENTO JÁ OCORRIDO, RESULTADO AINDA NÃO PUBLICADO
        // ================================================================
        // O evento mais recente do circuito: aconteceu há 3 dias, o card está
        // fechado e as lutas confirmadas, mas nenhum resultado foi lançado. É o
        // cenário para o organizador publicar os resultados ao vivo e ver o
        // mural e os cartéis mudarem: enquanto `resultado` for nulo a luta não
        // conta no cartel, e o card público mostra a luta sem placar.
        $rodrigo = $this->atleta('Rodrigo Vasques', Sexo::Masculino);
        $michel = $this->atleta('Michel Fontes', Sexo::Masculino);
        $tiago = $this->atleta('Tiago Brandão', Sexo::Masculino);
        $sabrina = $this->atleta('Sabrina Klein', Sexo::Feminino);
        $elisa = $this->atleta('Elisa Moraes', Sexo::Feminino);
        $wagner = $this->atleta('Wagner Dutra', Sexo::Masculino);
        $alex = $this->atleta('Alex Pontes', Sexo::Masculino);
        $jonas = $this->atleta('Jonas Ferrari', Sexo::Masculino);

        $e13 = $this->eventoPassado($organizador, 'Noite dos Campeões — Guarapuava', 'Evento encerrado. O card foi todo disputado e a organização ainda não publicou os resultados.', 'Ginásio Municipal, Guarapuava PR', 3, ['Muay Thai', 'K1'], [
            ['Peso Meio-Médio', 'masculino'], ['Peso Leve', 'masculino'],
            ['Peso Pena', 'masculino'], ['Peso Galo', 'feminino'], ['Peso Pesado', 'masculino'],
        ]);

        // Confirmadas e sem resultado: são estas que o organizador publica
        $this->disputar($e13, $veterano, $marcelo, $k1, $mmM, null);          // 5º encontro da rivalidade
        $this->disputar($e13, $competidor, $igor, $mt, $leveM, null);
        $this->disputar($e13, $novato, $rodrigo, $mt, $leveM, null);          // a primeira luta do novato
        $this->disputar($e13, $capitao, $nina, $k1, $galoF, null);
        $this->disputar($e13, $carlos, $tiago, $mt, $penaM, null);
        $this->disputar($e13, $sabrina, $elisa, $k1, $galoF, null);

        // Pendente: o organizador precisa confirmar antes de poder lançar o resultado
        $this->disputar($e13, $atleta1, $michel, $mt, $leveM, null, StatusLuta::Pendente);

        // Cancelada na pesagem: não recebe resultado nenhum
        $this->disputar($e13, $wagner, $alex, $k1, $mmM, null, StatusLuta::Cancelada, ['motivo' => MotivoCancelamentoLuta::Lesao]);

        // Único peso pesado inscrito: ficou sem par
        $this->esperaDe($e13, $jonas, $k1, $pesadoM, MotivoEspera::SozinhoNaCategoria);

        // ================================================================
        // EVENTOS FUTUROS COBRINDO OS ESTADOS DO CARD DE LUTAS
        // ================================================================
        // Os eventos acima deixavam um buraco: nenhum evento futuro tinha o card
        // divulgado, então não dava para ver o selo "Card de lutas divulgado" no
        // mural de ativos, nem refazer um chaveamento que já está no ar. Também
        // não havia nenhum evento em erro. Os quatro abaixo fecham a matriz.

        $lucas = $this->atleta('Lucas Fontana', Sexo::Masculino);
        $paulo = $this->atleta('Paulo Serra', Sexo::Masculino);
        $rafaela = $this->atleta('Rafaela Cordeiro', Sexo::Feminino);
        $tatiane = $this->atleta('Tatiane Vargas', Sexo::Feminino);
        $joao = $this->atleta('João Bentes', Sexo::Masculino);
        $samuel = $this->atleta('Samuel Áreas', Sexo::Masculino);

        // E14 — CONCLUÍDO E DIVULGADO, evento ainda por acontecer.
        // É o card publicado: sai no mural de ativos com o selo verde, o público
        // vê as lutas confirmadas, e é aqui que se demonstra refazer um
        // chaveamento que já está no ar (refazer tira do ar).
        $e14 = $this->evento($organizador, [
            'nome' => 'Copa Campo Real de Muay Thai',
            'descricao' => 'Inscrições encerradas e card de lutas divulgado. O evento acontece nas próximas semanas.',
            'local' => 'Arena Campo Real, Guarapuava PR',
            'data_inicio' => now()->addDays(14)->toDateString(),
            'inscricoes_inicio' => now()->subDays(35),
            'inscricoes_fim' => now()->subDays(3),
            'status' => StatusEvento::Publicado,
            'telefone_evento' => '(42) 99999-0001',
            'email_evento' => 'contato@copacamporeal.com.br',
            'chaveamento_status' => StatusChaveamento::Concluido,
            'chaveamento_gerado_em' => now()->subDays(2),
            'chaveamento_publicado_em' => now()->subDays(2),
        ], ['Muay Thai', 'K1'], [
            ['Peso Leve', 'masculino'], ['Peso Meio-Médio', 'masculino'],
            ['Peso Pena', 'masculino'], ['Peso Galo', 'feminino'], ['Peso Palha', 'feminino'],
        ]);
        $this->disputar($e14, $competidor, $diegoC, $mt, $leveM, null);
        $this->disputar($e14, $veterano, $wagner, $k1, $mmM, null);
        $this->disputar($e14, $atleta1, $otavio, $mt, $leveM, null);
        $this->disputar($e14, $capitao, $nina, $k1, $galoF, null);
        $this->disputar($e14, $lucas, $paulo, $mt, $leveM, null);
        // Pendente e cancelada não saem no card público, só na tela do organizador
        $this->disputar($e14, $novato, $michel, $mt, $leveM, null, StatusLuta::Pendente);
        $this->disputar($e14, $amanda, $beatriz, $mt, $palhaF, null, StatusLuta::Cancelada, ['motivo' => MotivoCancelamentoLuta::Lesao]);
        // Casada: põe o contorno "Casada" num card que está no ar
        $this->luta(
            $e14,
            $this->inscricaoDe($e14, $rafaela, $k1, $galoF),
            $this->inscricaoDe($e14, $tatiane, $k1, $galoF),
            $k1,
            null,
            OrigemLuta::Casada,
            StatusLuta::Confirmada
        );
        $this->esperaDe($e14, $gilberto, $mt, $penaM, MotivoEspera::SozinhoNaCategoria);

        // E15 — CONCLUÍDO E DIVULGADO, do outro organizador.
        // Card publicado visto de fora: o organizador principal não vê este evento no
        // "Meus eventos" nem abre o chaveamento dele (Policy), mas qualquer
        // pessoa vê o card na página pública.
        $e15 = $this->evento($organizador2, [
            'nome' => 'Desafio Fênix de Boxe',
            'descricao' => 'Card divulgado pela Equipe Fênix. Inscrições encerradas.',
            'local' => 'Teatro Guairacá, Guarapuava PR',
            'data_inicio' => now()->addDays(20)->toDateString(),
            'inscricoes_inicio' => now()->subDays(30),
            'inscricoes_fim' => now()->subDays(5),
            'status' => StatusEvento::Publicado,
            'telefone_evento' => '(42) 98888-0002',
            'redes_sociais_evento' => 'https://instagram.com/equipefenix',
            'chaveamento_status' => StatusChaveamento::Concluido,
            'chaveamento_gerado_em' => now()->subDays(4),
            'chaveamento_publicado_em' => now()->subDays(4),
        ], ['Boxe'], [
            ['Peso Galo', 'feminino'], ['Peso Pena', 'feminino'], ['Peso Médio', 'masculino'],
        ]);
        $this->disputar($e15, $capitao, $sabrina, $boxe, $galoF, null);
        $this->disputar($e15, $atleta2, $juliana, $boxe, $penaF, null);
        $this->disputar($e15, $joao, $samuel, $boxe, $medioM, null);
        $this->esperaDe($e15, $ricardo, $boxe, $medioM, MotivoEspera::SemParDisponivel);

        // E16 — NÃO GERADO, com os três status de inscrição.
        // É o evento para ver a lista de inscritos antes de existir chaveamento:
        // confirmadas, pendentes de pagamento e canceladas na mesma tela. O
        // evento 8 só tem confirmadas e pendentes.
        $e16 = $this->evento($organizador, [
            'nome' => 'Copa das Araucárias',
            'descricao' => 'Inscrições abertas, chaveamento ainda não gerado. Tem inscrição confirmada, pendente de pagamento e cancelada.',
            'local' => 'Ginásio do SESC, Guarapuava PR',
            'data_inicio' => now()->addDays(34)->toDateString(),
            'inscricoes_inicio' => now()->subDays(12),
            'inscricoes_fim' => now()->addDays(16),
            'limite_vagas' => 20,
            'taxa_inscricao' => 45.00,
            'status' => StatusEvento::Publicado,
            'telefone_evento' => '(42) 99999-0001',
        ], ['Muay Thai'], [
            ['Peso Leve', 'masculino'], ['Peso Pena', 'feminino'], ['Peso Galo', 'masculino'],
        ]);
        foreach ([$fabio, $igor, $eduardo, $otavio, $diegoC] as $atleta) {
            $this->inscrever($e16, $atleta, $mt, $leveM, StatusInscricao::Confirmada, ['valor_taxa' => 45, 'pagamento_confirmado_em' => now()->subDays(2)]);
        }
        $this->inscrever($e16, $helena, $mt, $penaF, StatusInscricao::Confirmada, ['valor_taxa' => 45, 'pagamento_confirmado_em' => now()->subDay()]);
        $this->inscrever($e16, $rafaela, $mt, $penaF, StatusInscricao::Confirmada, ['valor_taxa' => 45, 'pagamento_confirmado_em' => now()->subDay()]);
        $this->inscrever($e16, $novato, $mt, $leveM, StatusInscricao::Pendente, ['inscrito_por_id' => $novato->id, 'valor_taxa' => 45]);
        $this->inscrever($e16, $rodrigo, $mt, $leveM, StatusInscricao::Pendente, ['valor_taxa' => 45]);
        $this->inscrever($e16, $anderson, $mt, $galoM, StatusInscricao::Pendente, ['valor_taxa' => 45]);
        $this->inscrever($e16, $competidor, $mt, $leveM, StatusInscricao::Cancelada, [
            'inscrito_por_id' => $competidor->id, 'valor_taxa' => 45,
            'cancelada_em' => now()->subDays(3),
            'motivo_cancelamento' => 'Vou disputar a Copa Campo Real no mesmo mês e prefiro não acumular as duas.',
        ]);
        $this->inscrever($e16, $vinicius, $mt, $galoM, StatusInscricao::Cancelada, [
            'valor_taxa' => 45, 'cancelada_em' => now()->subDays(2),
            'cancelada_por_id' => $organizador->id,
            'motivo_cancelamento' => 'Atestado de aptidão física fora da validade. Reenvie o documento para reabrirmos a inscrição.',
        ]);

        // E17 — chaveamento em ERRO.
        // Único evento nesse estado: a tela do organizador mostra a faixa
        // vermelha com a mensagem e o botão de tentar de novo. Para o público não
        // muda nada, o evento só aparece sem card.
        $e17 = $this->evento($organizador, [
            'nome' => 'Circuito Paranaense — Etapa 4',
            'descricao' => 'Quarta etapa do circuito estadual amador. Inscrições abertas.',
            'local' => 'Ginásio Municipal, Guarapuava PR',
            'data_inicio' => now()->addDays(45)->toDateString(),
            'inscricoes_inicio' => now()->subDays(9),
            'inscricoes_fim' => now()->addDays(24),
            'status' => StatusEvento::Publicado,
            'telefone_evento' => '(42) 99999-0001',
            'chaveamento_status' => StatusChaveamento::Erro,
            'chaveamento_erro' => Evento::ERRO_CHAVEAMENTO,
        ], ['Muay Thai', 'Boxe'], [
            ['Peso Leve', 'masculino'], ['Peso Meio-Médio', 'masculino'], ['Peso Palha', 'feminino'],
        ]);
        foreach ([$lucas, $paulo, $joao, $samuel] as $atleta) {
            $this->inscrever($e17, $atleta, $mt, $leveM, StatusInscricao::Confirmada);
        }
        $this->inscrever($e17, $poliana, $mt, $palhaF, StatusInscricao::Confirmada);
        $this->inscrever($e17, $larissaP, $mt, $palhaF, StatusInscricao::Confirmada);

        // E18 — CANCELADO perto de vencer o prazo do expurgo.
        // Serve para ver o aviso de prazo curto na aba de cancelados, com dois
        // dias restantes, ao lado do E12, que ainda tem semanas.
        $e18 = $this->evento($organizador, [
            'nome' => 'Copa Invicta de K1',
            'descricao' => 'Cancelada por indisponibilidade do ginásio.',
            'local' => 'Ginásio Municipal, Guarapuava PR',
            'data_inicio' => now()->addDays(12)->toDateString(),
            'inscricoes_inicio' => now()->subDays(40),
            'inscricoes_fim' => now()->subDays(10),
            'limite_vagas' => 20,
            'status' => StatusEvento::Cancelado,
            'cancelado_em' => now()->subDays(Evento::DIAS_PARA_EXPURGO - 2),
            'telefone_evento' => '(42) 99999-0001',
        ], ['K1'], [['Peso Leve', 'masculino']]);
        $motivoE18 = 'Evento cancelado: o ginásio ficou indisponível na data.';
        foreach ([$lucas, $paulo] as $atleta) {
            $this->inscrever($e18, $atleta, $k1, $leveM, StatusInscricao::Cancelada, [
                'cancelada_em' => now()->subDays(Evento::DIAS_PARA_EXPURGO - 2),
                'cancelada_por_id' => $organizador->id,
                'motivo_cancelamento' => $motivoE18,
            ]);
        }

        // E19 — CANCELADO com o prazo JÁ VENCIDO.
        // É o que o comando `eventos:expurgar-cancelados` apaga quando roda, o
        // que torna a demonstração do expurgo possível sem esperar 30 dias. Na
        // tela ele aparece como "prazo vencido", esperando o próximo expurgo.
        $e19 = $this->evento($organizador, [
            'nome' => 'Desafio Relâmpago de Boxe',
            'descricao' => 'Cancelado por falta de inscritos.',
            'local' => 'Arena Centro, Guarapuava PR',
            'data_inicio' => now()->subDays(5)->toDateString(),
            'inscricoes_inicio' => now()->subDays(60),
            'inscricoes_fim' => now()->subDays(40),
            'status' => StatusEvento::Cancelado,
            'cancelado_em' => now()->subDays(Evento::DIAS_PARA_EXPURGO + 4),
            'telefone_evento' => '(42) 99999-0001',
        ], ['Boxe'], [['Peso Médio', 'masculino']]);
        $this->inscrever($e19, $joao, $boxe, $medioM, StatusInscricao::Cancelada, [
            'cancelada_em' => now()->subDays(Evento::DIAS_PARA_EXPURGO + 4),
            'cancelada_por_id' => $organizador->id,
            'motivo_cancelamento' => 'Evento cancelado por falta de inscritos.',
        ]);

        // E20 — CONCLUÍDO, DIVULGADO e TRAVADO, com as inscrições já fechadas.
        // É o cenário que a trava existe para resolver: o card está no ar, os
        // atletas já sabem quem enfrentam, e refazer o pareamento deixou de ser
        // opção. Na tela do organizador não há "Refazer chaveamento"; há
        // "Destravar", "Editar" em cada luta e "Reabrir inscrições", porque a
        // janela está fechada. O E14 segue destravado de propósito, para a
        // demonstração de refazer um card que está no ar continuar possível.
        $e20 = $this->evento($organizador, [
            'nome' => 'Troféu Guairacá de Muay Thai',
            'descricao' => 'Card de lutas fechado. Inscrições encerradas.',
            'local' => 'Ginásio Guairacá, Guarapuava PR',
            'data_inicio' => now()->addDays(9)->toDateString(),
            'inscricoes_inicio' => now()->subDays(40),
            'inscricoes_fim' => now()->subDays(2),
            'status' => StatusEvento::Publicado,
            'telefone_evento' => '(42) 99999-0001',
            'chaveamento_status' => StatusChaveamento::Concluido,
            'chaveamento_gerado_em' => now()->subDays(4),
            'chaveamento_publicado_em' => now()->subDays(4),
            'chaveamento_travado_em' => now()->subDays(3),
        ], ['Muay Thai'], [
            ['Peso Leve', 'masculino'], ['Peso Meio-Médio', 'masculino'], ['Peso Galo', 'feminino'],
        ]);
        $this->disputar($e20, $competidor, $otavio, $mt, $leveM, null);
        $this->disputar($e20, $lucas, $samuel, $mt, $leveM, null);
        $this->disputar($e20, $veterano, $wagner, $mt, $mmM, null);
        // Uma pendente, que é a luta onde se demonstra o imprevisto: editar para
        // trocar o atleta, ou cancelar com motivo.
        $this->disputar($e20, $novato, $michel, $mt, $leveM, null, StatusLuta::Pendente);
        $this->disputar($e20, $capitao, $nina, $mt, $galoF, null);

        // ================================================================
        // TEMPORADA ANTERIOR — a série da Equipe Fênix
        // ================================================================
        // Quatro etapas antes do circuito, para que os atletas dos eventos
        // futuros cheguem com cartel. Ficam com o organizador 2 para não
        // mudar o painel do organizador principal, e são criadas por último
        // para não deslocar os ids dos eventos acima. Kevin Santana segue sem
        // luta nenhuma: é o estreante, e a primeira luta dele é a do E13.
        $this->atleta('Danilo Prestes', Sexo::Masculino);
        foreach ($this->temporadaFenix() as [$diasAtras, $nome, $modalidades, $lutas]) {
            $categorias = array_values(array_unique(array_column($lutas, 3)));
            $evento = $this->eventoPassado($organizador2, $nome, 'Etapa da série amadora da Equipe Fênix, na temporada anterior ao circuito.', 'Teatro Guairacá, Guarapuava PR', $diasAtras, $modalidades, array_map(fn ($c) => explode('|', $c), $categorias));
            foreach ($lutas as [$a, $b, $modalidade, $categoria, $resultado]) {
                $this->disputar($evento, $this->quem($a), $this->quem($b), $this->mod[$modalidade], $this->cat[$categoria], $resultado);
            }
        }

        $this->recalcularDiferencasDeCartel();
    }

    // ------------------------------------------------------------------

    private function conta(string $estado, string $nome, string $email, string $cpf, string $nascimento, Sexo $sexo): User
    {
        return User::factory()->{$estado}()->create([
            'name' => $nome,
            'email' => $email,
            'cpf' => $cpf,
            'telefone' => '4299999'.substr($cpf, 0, 4),
            'data_nascimento' => $nascimento,
            'sexo' => $sexo,
        ]);
    }

    private function atleta(string $nome, Sexo $sexo): User
    {
        return User::factory()->competidor()->create(['name' => $nome, 'sexo' => $sexo]);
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

    /** Evento já ocorrido, publicado e com chaveamento concluído, a `$diasAtras` da data de hoje. */
    private function eventoPassado(User $organizador, string $nome, string $descricao, string $local, int $diasAtras, array $modalidades, array $categorias, bool $pago = false): Evento
    {
        return $this->evento($organizador, [
            'nome' => $nome,
            'descricao' => $descricao,
            'local' => $local,
            'data_inicio' => now()->subDays($diasAtras)->toDateString(),
            'inscricoes_inicio' => now()->subDays($diasAtras + 27),
            'inscricoes_fim' => now()->subDays($diasAtras + 2),
            'limite_vagas' => $pago ? 24 : null,
            'taxa_inscricao' => $pago ? 60.00 : null,
            'status' => StatusEvento::Publicado,
            'telefone_evento' => '(42) 99999-0001',
            'chaveamento_status' => StatusChaveamento::Concluido,
            'chaveamento_gerado_em' => now()->subDays($diasAtras + 1),
            'chaveamento_publicado_em' => now()->subDays($diasAtras + 1),
        ], $modalidades, $categorias);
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
            'data_inscricao' => $extras['data_inscricao'] ?? $evento->inscricoes_inicio->copy()->addDays(random_int(1, 5)),
            'valor_taxa' => $extras['valor_taxa'] ?? null,
            'pagamento_confirmado_em' => $extras['pagamento_confirmado_em'] ?? null,
            'cancelada_em' => $extras['cancelada_em'] ?? null,
            'cancelada_por_id' => $extras['cancelada_por_id'] ?? null,
            'motivo_cancelamento' => $extras['motivo_cancelamento'] ?? null,
        ]);
    }

    /** Inscrição confirmada do atleta no evento, reusada se já existir (um atleta pode estar em mais de uma luta). */
    private function inscricaoDe(Evento $evento, User $atleta, int $modalidade, int $categoria, array $extras = []): Inscricao
    {
        return Inscricao::where('evento_id', $evento->id)->where('atleta_id', $atleta->id)->first()
            ?? $this->inscrever($evento, $atleta, $modalidade, $categoria, StatusInscricao::Confirmada, $extras);
    }

    /** Cria as duas inscrições e a luta do algoritmo entre os atletas, num evento passado. */
    private function disputar(Evento $evento, User $a, User $b, int $modalidade, ?int $categoria, ?ResultadoLuta $resultado, StatusLuta $status = StatusLuta::Confirmada, array $extras = []): Luta
    {
        $inscA = $this->inscricaoDe($evento, $a, $modalidade, $categoria);
        $inscB = $this->inscricaoDe($evento, $b, $modalidade, $categoria);

        return $this->lutaEntre($evento, $inscA, $inscB, $modalidade, $categoria, $status, [
            'resultado' => $status === StatusLuta::Confirmada ? $resultado : null,
            'motivo_cancelamento' => $extras['motivo'] ?? null,
        ]);
    }

    private function quem(string $nome): User
    {
        return User::where('name', $nome)->firstOrFail();
    }

    /**
     * Grava em cada luta do algoritmo a diferença entre os cartéis dos dois
     * atletas na data do evento. Conta só o que o CartelDoPerfil conta (luta
     * confirmada, com resultado, de evento publicado já ocorrido) e só de
     * eventos anteriores ao da luta: assim o número gravado bate com os
     * cartéis que a tela mostra ao lado dele nos eventos futuros, e nunca
     * passa do teto de veto numa luta que o algoritmo teria aceitado.
     */
    private function recalcularDiferencasDeCartel(): void
    {
        $contadas = Luta::with(['evento', 'inscricaoA', 'inscricaoB'])
            ->where('status', StatusLuta::Confirmada)
            ->whereNotNull('resultado')
            ->get()
            ->filter(fn (Luta $l) => $l->evento->jaOcorreu());

        $cartelEm = fn (int $atletaId, $data) => $contadas
            ->filter(fn (Luta $l) => $l->evento->data_inicio->lt($data)
                && in_array($atletaId, [$l->inscricaoA->atleta_id, $l->inscricaoB->atleta_id], true))
            ->count();

        $lutas = Luta::with(['evento', 'inscricaoA', 'inscricaoB'])->where('origem', OrigemLuta::Algoritmo)->get();
        foreach ($lutas as $luta) {
            $data = $luta->evento->data_inicio;
            $luta->update([
                'diferenca_cartel' => abs($cartelEm($luta->inscricaoA->atleta_id, $data) - $cartelEm($luta->inscricaoB->atleta_id, $data)),
            ]);
        }
    }

    /**
     * A série da Equipe Fênix na temporada anterior ao circuito. Cada item é
     * [dias atrás, nome, modalidades, lutas], e cada luta é
     * [atleta A, atleta B, modalidade, categoria, resultado].
     */
    private function temporadaFenix(): array
    {
        [$a, $b, $e] = [ResultadoLuta::AtletaA, ResultadoLuta::AtletaB, ResultadoLuta::Empate];
        [$leveM, $medioM, $mmM, $galoM, $pesadoM, $penaM] = ['Peso Leve|masculino', 'Peso Médio|masculino', 'Peso Meio-Médio|masculino', 'Peso Galo|masculino', 'Peso Pesado|masculino', 'Peso Pena|masculino'];
        [$penaF, $leveF, $galoF] = ['Peso Pena|feminino', 'Peso Leve|feminino', 'Peso Galo|feminino'];

        return [
            [420, 'Fênix Fight Series — Etapa 1', ['Muay Thai'], [
                ['Gustavo Dias', 'Henrique Lacerda', 'Muay Thai', $leveM, $a],
                ['Bruno Alves', 'Michel Fontes', 'Muay Thai', $leveM, $a],
                ['Lucas Fontana', 'Paulo Serra', 'Muay Thai', $leveM, $a],
                ['Murilo Torres', 'Kauê Silva', 'Muay Thai', $leveM, $b],
                ['João Bentes', 'Samuel Áreas', 'Muay Thai', $medioM, $b],
                ['Ricardo Nunes', 'Marcos Souza', 'Muay Thai', $medioM, $a],
                ['Rafael Gomes', 'Vitor Hugo', 'Muay Thai', $medioM, $b],
                ['Wagner Dutra', 'Alex Pontes', 'Muay Thai', $mmM, $a],
                ['Wesley Pinto', 'Bruno Sales', 'Muay Thai', $mmM, $b],
                ['Tiago Brandão', 'Danilo Prestes', 'Muay Thai', $penaM, $a],
                ['Helena Souza', 'Juliana Reis', 'Muay Thai', $penaF, $a],
                ['Sofia Almeida', 'Priscila Matos', 'Muay Thai', $penaF, $a],
                ['Marina Alves', 'Fernanda Dias', 'Muay Thai', $leveF, $a],
                ['Larissa Melo', 'Fernanda Reis', 'Muay Thai', $leveF, $b],
                ['Sabrina Klein', 'Elisa Moraes', 'Muay Thai', $galoF, $a],
                ['Rafaela Cordeiro', 'Tatiane Vargas', 'Muay Thai', $galoF, $b],
            ]],
            [360, 'Fênix Fight Series — Etapa 2', ['K1'], [
                ['Gustavo Dias', 'Murilo Torres', 'K1', $leveM, $a],
                ['Bruno Alves', 'Lucas Fontana', 'K1', $leveM, $a],
                ['Michel Fontes', 'Henrique Lacerda', 'K1', $leveM, $a],
                ['Leandro Dias', 'Sérgio Baptista', 'K1', $leveM, $a],
                ['João Bentes', 'Ricardo Nunes', 'K1', $medioM, $a],
                ['Samuel Áreas', 'Thiago Moura', 'K1', $medioM, $a],
                ['Wagner Dutra', 'Wesley Pinto', 'K1', $mmM, $a],
                ['Alex Pontes', 'Bruno Sales', 'K1', $mmM, $e],
                ['Douglas Farias', 'Emerson Luz', 'K1', $galoM, $b],
                ['Helena Souza', 'Sofia Almeida', 'K1', $penaF, $b],
                ['Juliana Reis', 'Tainá Rocha', 'K1', $penaF, $a],
                ['Marina Alves', 'Camila Dias', 'K1', $leveF, $a],
                ['Fernanda Dias', 'Fernanda Reis', 'K1', $leveF, $e],
                ['Sabrina Klein', 'Rafaela Cordeiro', 'K1', $galoF, $b],
                ['Elisa Moraes', 'Camila Reis', 'K1', $galoF, $a],
            ]],
            [300, 'Fênix Fight Series — Etapa 3', ['Muay Thai', 'Boxe'], [
                ['Gustavo Dias', 'Michel Fontes', 'Muay Thai', $leveM, $a],
                ['Gabriel Almeida', 'Caio Mendes', 'Muay Thai', $leveM, $a],
                ['Henrique Lacerda', 'Lucas Fontana', 'Muay Thai', $leveM, $b],
                ['Paulo Serra', 'Cléber Antunes', 'Muay Thai', $leveM, $a],
                ['Renato Galvão', 'Felipe Dorneles', 'Muay Thai', $leveM, $b],
                ['Rodrigo Vasques', 'Paulo Reis', 'Muay Thai', $leveM, $e],
                ['Samuel Áreas', 'Bruno Teixeira', 'Boxe', $medioM, $a],
                ['Lucas Prado', 'Pedro Nunes', 'Boxe', $medioM, $e],
                ['André Rocha', 'Marcos Souza', 'Boxe', $medioM, $b],
                ['Emerson Luz', 'Alan Ribeiro', 'Muay Thai', $galoM, $e],
                ['Ryan Costa', 'Jonas Ferrari', 'Boxe', $pesadoM, $a],
                ['Danilo Prestes', 'Tiago Brandão', 'Muay Thai', $penaM, $e],
                ['Camila Dias', 'Fernanda Reis', 'Muay Thai', $leveF, $a],
            ]],
            [250, 'Fênix Fight Series — Final', ['Muay Thai'], [
                ['Gabriel Almeida', 'Bruno Alves', 'Muay Thai', $leveM, $e],
                ['Rodrigo Vasques', 'Leandro Dias', 'Muay Thai', $leveM, $a],
                ['Paulo Reis', 'Sérgio Baptista', 'Muay Thai', $leveM, $a],
                ['Thiago Moura', 'Lucas Prado', 'Muay Thai', $medioM, $a],
                ['Pedro Nunes', 'André Rocha', 'Muay Thai', $medioM, $a],
                ['João Bentes', 'Vitor Hugo', 'Muay Thai', $medioM, $a],
                ['Wagner Dutra', 'Bruno Sales', 'Muay Thai', $mmM, $b],
                ['Alan Ribeiro', 'Douglas Farias', 'Muay Thai', $galoM, $a],
                ['Jonas Ferrari', 'Ryan Costa', 'Muay Thai', $pesadoM, $a],
                ['Helena Souza', 'Sofia Almeida', 'Muay Thai', $penaF, $a],
                ['Marina Alves', 'Larissa Melo', 'Muay Thai', $leveF, $b],
                ['Sabrina Klein', 'Tatiane Vargas', 'Muay Thai', $galoF, $a],
            ]],
        ];
    }

    private function lutaEntre(Evento $evento, Inscricao $a, Inscricao $b, int $modalidade, ?int $categoria, StatusLuta $status, array $extras = []): Luta
    {
        return $this->luta($evento, $a, $b, $modalidade, $categoria, OrigemLuta::Algoritmo, $status, $extras);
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

    private function esperaDe(Evento $evento, User $atleta, int $modalidade, int $categoria, MotivoEspera $motivo): AtletaEmEspera
    {
        $inscricao = $this->inscricaoDe($evento, $atleta, $modalidade, $categoria);

        return AtletaEmEspera::create([
            'evento_id' => $evento->id,
            'inscricao_id' => $inscricao->id,
            'motivo' => $motivo,
            'entrou_em' => $evento->chaveamento_gerado_em ?? now()->subDay(),
        ]);
    }
}
