# Matchmaking (RF03)

Serviço isolado que faz só a matemática do pareamento de lutas de um evento.
Não tem banco, não tem HTTP, não guarda estado. Recebe a lista de inscrições e
devolve os pares sugeridos mais a lista de espera.

O Laravel o executa a partir do worker da fila, como um processo separado
(`python -m pareamento`), passando as inscrições em JSON pela entrada padrão e
lendo o resultado da saída padrão. Gravar as lutas e a lista de espera no banco
é trabalho do Laravel; aqui fica só o núcleo.

## Ambiente

```bash
cd matchmaking
python -m venv venv
venv\Scripts\activate          # Linux e macOS: source venv/bin/activate
pip install -r requirements.txt
```

Dependências: `pytest` (testes) e `networkx` (algoritmo de emparelhamento).

## Como funciona o pareamento

1. **Agrupamento.** As inscrições são separadas por modalidade e categoria de
   peso. Só quem compartilha as duas pode lutar. A categoria de peso já vem
   segregada por sexo do lado do Laravel, então isso também fica garantido.
   É isso que significa "peso combinado": não há número em quilos no núcleo, a
   categoria é a faixa.

2. **Emparelhamento por cartel.** Dentro de cada grupo, o motor monta um grafo
   onde cada aresta liga dois atletas cuja diferença de cartel (total de lutas)
   não passa do teto (`max_diferenca_cartel`, padrão 4). Roda um emparelhamento
   de cardinalidade máxima (`networkx.max_weight_matching`): fecha o maior
   número de lutas possível e, entre as soluções de mesmo tamanho, escolhe a de
   menor diferença de cartel somada.

3. **Lista de espera.** Quem não fecha par recebe um motivo:
   - `sozinho_na_categoria`: era o único na combinação modalidade + categoria.
   - `cartel_incompativel`: tinha gente no grupo, mas toda combinação passava do
     teto de cartel.
   - `sem_par_disponivel`: podia lutar com alguém dentro do teto, mas o grupo
     tinha número ímpar de compatíveis e sobrou.

Luta desigual de propósito (diferença grande de peso, cartel ou nível) é **luta
casada**, sempre montada à mão pelo organizador, nunca sugerida aqui.

## Uso

Como módulo:

```python
from pareamento.motor import parear
from pareamento.modelos import Atleta

resultado = parear([
    Atleta(inscricao_id=1, modalidade_id=1, categoria_peso_id=5, cartel=2),
    Atleta(inscricao_id=2, modalidade_id=1, categoria_peso_id=5, cartel=3),
])
resultado.lutas          # [Luta(inscricao_a=1, inscricao_b=2, ..., diferenca_cartel=1)]
resultado.lista_espera   # []
```

Pela linha de comando, que é o caminho usado pelo Laravel:

```bash
python -m pareamento < payload.json
python -m pareamento 6 < payload.json   # teto de cartel = 6
```

Entrada:

```json
{"inscricoes": [
  {"inscricao_id": 1, "modalidade_id": 1, "categoria_peso_id": 5, "cartel": 2},
  {"inscricao_id": 2, "modalidade_id": 1, "categoria_peso_id": 5, "cartel": 3}
]}
```

## Lista de espera entre rodadas

`pareamento.fila_espera.FilaEspera` guarda quem ficou sem par de uma rodada para
a próxima, com o instante de entrada, tenta re-parear quando a composição muda
(`tentar_parear`), expira todo mundo quando o prazo do evento chega (`expirar`,
que recebe o "agora" por parâmetro, sem relógio nem agendador) e emite um
relatório para o organizador (`relatorio`).

A integração com o Laravel não usa esta classe. Lá, a lista de espera devolvida
por `parear()` é gravada no PostgreSQL, e uma nova rodada acontece quando o
organizador refaz o chaveamento.

## Testes

```bash
pytest
```

## Estrutura

```
pareamento/
  modelos.py       dataclasses de entrada e saída, enum de motivo de espera
  motor.py         parear(): agrupamento + emparelhamento
  fila_espera.py   FilaEspera: espera entre rodadas
  __main__.py      CLI stdin/stdout
tests/
```
