"""Testes do motor de pareamento: agrupamento, teto de cartel e otimalidade."""

import dataclasses

import pytest

from pareamento.modelos import (
    Atleta,
    AtletaEmEspera,
    Luta,
    MotivoEspera,
    ResultadoPareamento,
)
from pareamento.motor import parear


def test_lista_vazia_gera_resultado_vazio():
    resultado = parear([])

    assert resultado.lutas == []
    assert resultado.lista_espera == []


def test_estrutura_da_saida(faz_atleta):
    resultado = parear([faz_atleta(1, 2), faz_atleta(2, 2), faz_atleta(3, 30)])

    assert isinstance(resultado, ResultadoPareamento)
    assert all(isinstance(luta, Luta) for luta in resultado.lutas)
    assert all(isinstance(item, AtletaEmEspera) for item in resultado.lista_espera)
    assert {campo.name for campo in dataclasses.fields(resultado.lutas[0])} == {
        "inscricao_a",
        "inscricao_b",
        "modalidade_id",
        "categoria_peso_id",
        "diferenca_cartel",
    }


def test_par_simples_na_mesma_categoria(faz_atleta):
    resultado = parear([faz_atleta(1, 2), faz_atleta(2, 3)])

    assert len(resultado.lutas) == 1
    luta = resultado.lutas[0]
    assert (luta.inscricao_a, luta.inscricao_b) == (1, 2)
    assert luta.diferenca_cartel == 1
    assert luta.modalidade_id == 1
    assert luta.categoria_peso_id == 1
    assert resultado.lista_espera == []


def test_categorias_de_peso_diferentes_nunca_pareiam(faz_atleta):
    resultado = parear(
        [
            faz_atleta(1, 2, categoria_peso_id=1),
            faz_atleta(2, 2, categoria_peso_id=2),
        ]
    )

    assert resultado.lutas == []
    assert {item.inscricao_id for item in resultado.lista_espera} == {1, 2}
    assert all(
        item.motivo == MotivoEspera.SOZINHO_NA_CATEGORIA
        for item in resultado.lista_espera
    )


def test_modalidades_diferentes_nunca_pareiam(faz_atleta):
    resultado = parear(
        [
            faz_atleta(1, 2, modalidade_id=1),
            faz_atleta(2, 2, modalidade_id=2),
        ]
    )

    assert resultado.lutas == []
    assert all(
        item.motivo == MotivoEspera.SOZINHO_NA_CATEGORIA
        for item in resultado.lista_espera
    )


def test_diferenca_de_cartel_exatamente_no_teto_ainda_pareia(faz_atleta):
    resultado = parear([faz_atleta(1, 1), faz_atleta(2, 5)])  # diferença 4, teto 4

    assert len(resultado.lutas) == 1
    assert resultado.lutas[0].diferenca_cartel == 4


def test_diferenca_de_cartel_acima_do_teto_nao_pareia(faz_atleta):
    resultado = parear([faz_atleta(1, 1), faz_atleta(2, 6)])  # diferença 5, teto 4

    assert resultado.lutas == []
    assert {item.motivo for item in resultado.lista_espera} == {
        MotivoEspera.CARTEL_INCOMPATIVEL
    }


def test_teto_de_cartel_e_configuravel(faz_atleta):
    atletas = [faz_atleta(1, 1), faz_atleta(2, 6)]

    assert parear(atletas, max_diferenca_cartel=4).lutas == []
    assert len(parear(atletas, max_diferenca_cartel=5).lutas) == 1


def test_numero_impar_deixa_um_atleta_na_espera(faz_atleta):
    resultado = parear([faz_atleta(1, 1), faz_atleta(2, 2), faz_atleta(3, 3)])

    assert len(resultado.lutas) == 1
    assert len(resultado.lista_espera) == 1
    assert resultado.lista_espera[0].motivo == MotivoEspera.SEM_PAR_DISPONIVEL


def test_atleta_sozinho_na_categoria_vai_para_espera(faz_atleta):
    resultado = parear([faz_atleta(1, 3)])

    assert resultado.lutas == []
    assert resultado.lista_espera[0].motivo == MotivoEspera.SOZINHO_NA_CATEGORIA


def test_emparelhamento_otimo_fecha_luta_que_o_ingenuo_perderia(faz_atleta):
    # Cartéis 1, 6, 7, 12 com teto 4. Parear vizinhos ordenados daria
    # (1,6) e (7,12), diferença 5 nos dois, ambos vetados: zero lutas.
    # O ótimo enxerga o par (6,7), diferença 1, e fecha uma luta.
    resultado = parear(
        [faz_atleta(10, 1), faz_atleta(20, 6), faz_atleta(30, 7), faz_atleta(40, 12)]
    )

    assert len(resultado.lutas) == 1
    assert (resultado.lutas[0].inscricao_a, resultado.lutas[0].inscricao_b) == (20, 30)
    assert {item.inscricao_id for item in resultado.lista_espera} == {10, 40}
    assert {item.motivo for item in resultado.lista_espera} == {
        MotivoEspera.CARTEL_INCOMPATIVEL
    }


def test_prefere_o_conjunto_de_pares_mais_equilibrado(faz_atleta):
    # Cartéis 0, 1, 2, 3, todos dentro do teto entre si.
    # O ótimo por diferença é (0,1) e (2,3): soma 2, contra 4 das alternativas.
    resultado = parear(
        [faz_atleta(1, 0), faz_atleta(2, 1), faz_atleta(3, 2), faz_atleta(4, 3)]
    )

    assert len(resultado.lutas) == 2
    assert sorted(luta.diferenca_cartel for luta in resultado.lutas) == [1, 1]


def test_maximiza_numero_de_lutas_antes_de_buscar_equilibrio(faz_atleta):
    # Cartéis 0, 4, 4, 8 com teto 4. O par perfeito (4,4) deixaria 0 e 8 sem
    # par (diferença 8). Fechar duas lutas (0,4) e (4,8) vale mais.
    resultado = parear(
        [faz_atleta(1, 0), faz_atleta(2, 4), faz_atleta(3, 4), faz_atleta(4, 8)]
    )

    assert len(resultado.lutas) == 2
    assert resultado.lista_espera == []


def test_lista_variada_respeita_categoria_modalidade_e_cartel(faz_atleta):
    atletas = [
        faz_atleta(1, 2, categoria_peso_id=10),
        faz_atleta(2, 3, categoria_peso_id=10),
        faz_atleta(3, 10, categoria_peso_id=10),  # cartel longe dos outros dois
        faz_atleta(4, 1, categoria_peso_id=20),
        faz_atleta(5, 2, categoria_peso_id=20),
        faz_atleta(6, 5, modalidade_id=2, categoria_peso_id=10),  # sozinho
    ]

    resultado = parear(atletas)

    assert {(luta.inscricao_a, luta.inscricao_b) for luta in resultado.lutas} == {
        (1, 2),
        (4, 5),
    }
    for luta in resultado.lutas:
        a = next(x for x in atletas if x.inscricao_id == luta.inscricao_a)
        b = next(x for x in atletas if x.inscricao_id == luta.inscricao_b)
        assert a.modalidade_id == b.modalidade_id
        assert a.categoria_peso_id == b.categoria_peso_id
        assert abs(a.cartel - b.cartel) <= 4

    assert {item.inscricao_id: item.motivo for item in resultado.lista_espera} == {
        3: MotivoEspera.CARTEL_INCOMPATIVEL,
        6: MotivoEspera.SOZINHO_NA_CATEGORIA,
    }


def test_saida_deterministica_independe_da_ordem_de_entrada(faz_atleta):
    # Cartéis 0, 1, 5, 6 com teto 4 formam um caminho 1-2-3-4: único
    # emparelhamento de cardinalidade máxima é (1,2) e (3,4).
    atletas = [faz_atleta(1, 0), faz_atleta(2, 1), faz_atleta(3, 5), faz_atleta(4, 6)]

    r1 = parear(atletas)
    r2 = parear(list(reversed(atletas)))
    r3 = parear([atletas[2], atletas[0], atletas[3], atletas[1]])

    assert r1 == r2 == r3
    assert {(luta.inscricao_a, luta.inscricao_b) for luta in r1.lutas} == {(1, 2), (3, 4)}


def test_saida_vem_ordenada(faz_atleta):
    resultado = parear([faz_atleta(i, 1) for i in (30, 10, 20, 40)])

    ids_a = [luta.inscricao_a for luta in resultado.lutas]
    assert ids_a == sorted(ids_a)


def test_evento_novo_todo_mundo_com_cartel_zero(faz_atleta):
    # Cenário real quando o sistema está fresco: o cartel vem da contagem de
    # lutas confirmadas na plataforma, que começa zerada. O motor deve casar
    # todo mundo dentro do mesmo grupo (modalidade + categoria).
    atletas = [
        faz_atleta(1, 0, categoria_peso_id=10),
        faz_atleta(2, 0, categoria_peso_id=10),
        faz_atleta(3, 0, categoria_peso_id=10),
        faz_atleta(4, 0, categoria_peso_id=10),
        faz_atleta(5, 0, categoria_peso_id=20),
        faz_atleta(6, 0, categoria_peso_id=20),
        faz_atleta(7, 0, categoria_peso_id=20),  # ímpar no grupo 20
    ]

    resultado = parear(atletas)

    assert len(resultado.lutas) == 3
    assert all(luta.diferenca_cartel == 0 for luta in resultado.lutas)
    for luta in resultado.lutas:
        a = next(x for x in atletas if x.inscricao_id == luta.inscricao_a)
        b = next(x for x in atletas if x.inscricao_id == luta.inscricao_b)
        assert a.categoria_peso_id == b.categoria_peso_id
        assert a.modalidade_id == b.modalidade_id
    assert len(resultado.lista_espera) == 1
    assert resultado.lista_espera[0].categoria_peso_id == 20
    assert resultado.lista_espera[0].motivo == MotivoEspera.SEM_PAR_DISPONIVEL


def test_inscricao_id_duplicado_e_recusado(faz_atleta):
    with pytest.raises(ValueError):
        parear([faz_atleta(1, 2), faz_atleta(1, 3)])


def test_cartel_negativo_e_recusado():
    with pytest.raises(ValueError):
        Atleta(inscricao_id=1, modalidade_id=1, categoria_peso_id=1, cartel=-1)


def test_teto_negativo_e_recusado(faz_atleta):
    with pytest.raises(ValueError):
        parear([faz_atleta(1, 1)], max_diferenca_cartel=-1)
