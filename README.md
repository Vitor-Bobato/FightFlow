# FightFlow

Plataforma web para organizar eventos amadores de artes marciais, da inscrição dos atletas ao card de lutas, que é montado por um algoritmo de pareamento em grafo.

> English summary: FightFlow is a web platform for amateur martial arts events (Muay Thai, K1 and Boxing). Organizers publish events, athletes register online, and a Python matching algorithm pairs fights by modality, weight class and fight record. The pairing runs asynchronously behind a Laravel API, through a Redis queue, and the React frontend serves organizers, athletes, team managers and the public. Built as an undergraduate capstone project in Software Engineering at Centro Universitário Campo Real (Brazil), approved in November 2026.

## O problema

Em eventos amadores de artes marciais, as inscrições costumam chegar por mensagem e ser controladas em planilha, e o organizador casa as lutas à mão: separa os atletas por modalidade, sexo e categoria de peso e, dentro de cada grupo, tenta juntar pessoas com experiência parecida. Com dezenas de inscritos, esse trabalho é lento, sujeito a erro e difícil de explicar quando um atleta pergunta por que caiu contra alguém muito mais experiente.

## A solução

O FightFlow reúne o evento inteiro num só lugar, com uma área para cada perfil:

- Organizador: cria o evento com modalidades e categorias de peso, define o período de inscrição, confirma os pagamentos e gera o chaveamento com um clique. Depois ajusta o que for preciso (edita uma luta, monta uma luta casada, trava o chaveamento, reabre as inscrições), divulga o card de lutas e registra os resultados.
- Atleta: se inscreve nos eventos, acompanha as próprias inscrições e tem um perfil público com o cartel calculado a partir das lutas registradas.
- Responsável (técnico, família ou capitão de equipe): inscreve os atletas vinculados a ele. Uma mesma conta pode competir e inscrever outros.
- Visitante: navega pelo mural de eventos, vê o card de lutas divulgado e o perfil público de cada atleta.

O pareamento agrupa os inscritos por modalidade e categoria de peso, que já separa por sexo. Em cada grupo, monta um grafo ligando os atletas cuja diferença de cartel (o número de lutas já feitas) não passa de um limite, quatro por padrão, e escolhe o emparelhamento que fecha o maior número de lutas com a menor diferença somada. Quem fica sem par vai para uma lista de espera com o motivo registrado.

## Arquitetura

```mermaid
flowchart TD
    F["Frontend<br/>React + Vite"] -- "HTTP / JSON" --> A["API<br/>Laravel + Sanctum"]
    A -- "enfileira o pareamento" --> R[("Redis")]
    A -- "lê e grava" --> D[("PostgreSQL")]
    R --> W["Worker da fila"]
    W -- "JSON por stdin e stdout" --> P["Pareamento<br/>Python + networkx"]
    W -- "grava lutas e lista de espera" --> D
```

O pedido para gerar o chaveamento não espera o algoritmo. A API marca o evento como em processamento, coloca o trabalho na fila do Redis e responde na hora, enquanto a tela consulta o estado a cada dois segundos. Um worker da fila executa o serviço de pareamento em Python como um processo separado, entrega as inscrições em JSON pela entrada padrão e grava o resultado no PostgreSQL numa única transação. O serviço de pareamento fica isolado do backend: não tem banco, rede nem estado, e tem a própria suíte de testes.

## Destaques técnicos

- Pareamento como emparelhamento de peso máximo em grafo (`networkx.max_weight_matching`), com veto por diferença de cartel e um motivo explícito para cada atleta que fica na lista de espera.
- Desempenho medido com o worker real: 50 atletas pareados em 0,531 s, em média, contra a meta de 5 s.
- Um chaveamento parado em processamento, por exemplo com o worker fora do ar, é marcado como falho depois de dois minutos, e o organizador pode tentar de novo em vez de ficar diante de uma tela girando sem fim. Se o Redis estiver fora do ar, o pedido já volta com erro.
- CPF cifrado no banco (AES-256-CBC com HMAC, pelo Laravel) e localizado por um índice cego em HMAC-SHA256, que mantém a unicidade e a busca sem guardar o número em claro. O tratamento de dados pessoais passou por uma auditoria voltada à LGPD, e o cadastro, o login e a recuperação de senha têm limite de tentativas.
- 308 testes automatizados no backend (PHPUnit, contra PostgreSQL) e 28 no pareamento (pytest), incluindo jornadas completas pela API, do cadastro ao resultado da luta.
- Usabilidade avaliada pelas heurísticas de Nielsen, com 22 dos 27 problemas encontrados corrigidos.

## Stack

| Camada | Tecnologia |
|---|---|
| Frontend | React 19, Vite 8, React Router 7, CSS próprio com tema claro e escuro |
| API | Laravel 13 (PHP 8.4 ou superior), autenticação por token com Sanctum |
| Pareamento | Python 3.12, networkx |
| Banco de dados | PostgreSQL 16 |
| Fila | Redis 7 |
| Testes | PHPUnit, pytest |
| Ambiente local | Docker Compose para o PostgreSQL e o Redis |

## Como rodar localmente

Pré-requisitos: Docker, PHP 8.4 ou superior com a extensão `pdo_pgsql`, Composer, Node.js 22.12 ou superior e Python 3.12. Cada bloco de comandos parte da raiz do repositório.

Banco e Redis:

```bash
docker compose up -d
```

Serviço de pareamento:

```bash
cd matchmaking
python -m venv venv
venv\Scripts\activate            # Linux e macOS: source venv/bin/activate
pip install -r requirements.txt
```

API:

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

No Linux e no macOS, acrescente ao `.env` a variável `MATCHMAKING_PYTHON_BIN` com o caminho absoluto de `matchmaking/venv/bin/python`. O padrão aponta para o Python do venv no Windows.

O worker da fila roda em outro terminal. Sem ele, o chaveamento fica em processamento até ser marcado como falho.

```bash
cd backend
php artisan queue:work redis --sleep=0
```

Frontend:

```bash
cd frontend
npm install
npm run dev
```

A aplicação abre em http://localhost:5173, e a API responde em http://localhost:8000.

### Contas de demonstração

O `migrate --seed` cria uma massa fictícia com 79 usuários, 24 eventos e 129 lutas, com datas relativas ao dia em que roda. Todas as contas usam a senha `password`.

| Conta | Perfil |
|---|---|
| `organizador@fightflow.test` | Organizador, com eventos em fases diferentes |
| `competidor@fightflow.test` | Atleta com inscrições e cartel |
| `capitao@fightflow.test` | Atleta que também inscreve companheiros de equipe |
| `responsavel@fightflow.test` | Responsável que inscreve atletas sem competir |
| `novato@fightflow.test` | Atleta estreante, com o cartel zerado |

A recuperação de senha não envia e-mail no ambiente local: o link aparece em `backend/storage/logs/laravel.log`.

### Testes

A suíte do backend usa um banco próprio, criado uma única vez:

```bash
docker exec fightflow_postgres createdb -U fightflow fightflow_test
cd backend
php artisan test
```

O teste de desempenho do pareamento fica fora da suíte padrão e roda com `php artisan test --group performance`. Os testes do serviço de pareamento rodam com o venv ativo:

```bash
cd matchmaking
pytest
```

## Contexto acadêmico

Trabalho de Conclusão de Curso de Engenharia de Software no Centro Universitário Campo Real, em Guarapuava (PR), com orientação do Prof. Dionatan. O desenvolvimento foi de agosto a novembro de 2026, em sprints, e o trabalho foi aprovado pela banca em 23 de novembro de 2026. A versão apresentada está marcada com a tag [`v1.0-defesa`](https://github.com/Vitor-Bobato/FightFlow/tree/v1.0-defesa).

Além dos sete requisitos funcionais, os requisitos não funcionais foram verificados com um benchmark de desempenho, uma auditoria de segurança voltada à LGPD e uma avaliação heurística de usabilidade.

## Autor

Vitor Bobato · [LinkedIn](https://www.linkedin.com/in/vitor-bobato)

O código está publicado para consulta e avaliação, sem licença de uso: os direitos continuam reservados ao autor.
