"""Motor de pareamento do RF03: peso combinado (categoria) mais cartel.

Peso combinado é garantido pelo agrupamento: dois atletas só podem lutar se
compartilham modalidade e categoria de peso (a categoria já é segregada por
sexo do lado do Laravel). Dentro de cada grupo, o pareamento escolhe o conjunto
de pares que fecha o maior número de lutas e, entre esses, o de menor diferença
de cartel somada. Pares com diferença acima de ``max_diferenca_cartel`` são
proibidos, seguindo a regra de que luta desigual é luta casada e essa é sempre
manual, decidida pelo organizador.
"""

from collections import defaultdict
from itertools import combinations

import networkx as nx

from pareamento.modelos import (
    Atleta,
    AtletaEmEspera,
    Luta,
    MotivoEspera,
    ResultadoPareamento,
    para_espera,
)

# Diferença máxima de cartel (em número de lutas) tolerada num par.
MAX_DIFERENCA_CARTEL_PADRAO = 4


def parear(
    atletas: list[Atleta],
    max_diferenca_cartel: int = MAX_DIFERENCA_CARTEL_PADRAO,
) -> ResultadoPareamento:
    """Gera as lutas 1x1 de um evento a partir da lista de inscrições."""

    if max_diferenca_cartel < 0:
        raise ValueError("max_diferenca_cartel não pode ser negativo")

    _recusar_ids_duplicados(atletas)

    resultado = ResultadoPareamento()

    for grupo in _agrupar(atletas):
        if len(grupo) == 1:
            resultado.lista_espera.append(
                para_espera(grupo[0], MotivoEspera.SOZINHO_NA_CATEGORIA)
            )
            continue

        lutas, sem_par = _parear_grupo(grupo, max_diferenca_cartel)
        resultado.lutas.extend(lutas)
        resultado.lista_espera.extend(sem_par)

    resultado.lutas.sort(key=lambda luta: (luta.inscricao_a, luta.inscricao_b))
    resultado.lista_espera.sort(
        key=lambda a: (a.modalidade_id, a.categoria_peso_id, a.inscricao_id)
    )
    return resultado


def _recusar_ids_duplicados(atletas: list[Atleta]) -> None:
    vistos: set[int] = set()
    for atleta in atletas:
        if atleta.inscricao_id in vistos:
            raise ValueError(
                f"inscricao_id repetido no payload: {atleta.inscricao_id}"
            )
        vistos.add(atleta.inscricao_id)


def _agrupar(atletas: list[Atleta]) -> list[list[Atleta]]:
    """Agrupa por (modalidade, categoria de peso), com ordem determinística."""

    grupos: dict[tuple[int, int], list[Atleta]] = defaultdict(list)
    for atleta in atletas:
        grupos[(atleta.modalidade_id, atleta.categoria_peso_id)].append(atleta)

    return [grupos[chave] for chave in sorted(grupos)]


def _parear_grupo(
    grupo: list[Atleta], max_diferenca_cartel: int
) -> tuple[list[Luta], list[AtletaEmEspera]]:
    """Resolve um único grupo já homogêneo em modalidade e categoria."""

    grafo = nx.Graph()
    grafo.add_nodes_from(atleta.inscricao_id for atleta in grupo)
    por_id = {atleta.inscricao_id: atleta for atleta in grupo}

    for a, b in combinations(grupo, 2):
        diferenca = abs(a.cartel - b.cartel)
        if diferenca <= max_diferenca_cartel:
            # Peso da aresta cresce quanto menor a diferença, para o
            # emparelhamento preferir os pares mais equilibrados. Sempre > 0,
            # que é o exigido por max_weight_matching.
            grafo.add_edge(
                a.inscricao_id,
                b.inscricao_id,
                score=max_diferenca_cartel - diferenca + 1,
            )

    # maxcardinality: fecha o máximo de lutas possível e, só entre as soluções
    # de mesmo tamanho, escolhe a de maior peso (menor diferença de cartel).
    emparelhamento = nx.max_weight_matching(
        grafo, maxcardinality=True, weight="score"
    )

    lutas: list[Luta] = []
    pareados: set[int] = set()
    for id_a, id_b in emparelhamento:
        if id_a > id_b:
            id_a, id_b = id_b, id_a
        a, b = por_id[id_a], por_id[id_b]
        lutas.append(
            Luta(
                inscricao_a=id_a,
                inscricao_b=id_b,
                modalidade_id=a.modalidade_id,
                categoria_peso_id=a.categoria_peso_id,
                diferenca_cartel=abs(a.cartel - b.cartel),
            )
        )
        pareados.update((id_a, id_b))

    sem_par: list[AtletaEmEspera] = []
    for atleta in grupo:
        if atleta.inscricao_id in pareados:
            continue
        tinha_opcao = grafo.degree(atleta.inscricao_id) > 0
        motivo = (
            MotivoEspera.SEM_PAR_DISPONIVEL
            if tinha_opcao
            else MotivoEspera.CARTEL_INCOMPATIVEL
        )
        sem_par.append(para_espera(atleta, motivo))

    return lutas, sem_par
