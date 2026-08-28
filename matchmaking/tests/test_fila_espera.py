"""Testes da lista de espera: entrada com timestamp, re-tentativa, expiração."""

from datetime import datetime, timedelta

from pareamento.fila_espera import FilaEspera
from pareamento.modelos import MotivoEspera
from pareamento.motor import parear

T0 = datetime(2026, 10, 10, 12, 0, 0)


def test_adicionar_registra_e_conta(faz_atleta):
    fila = FilaEspera()
    fila.adicionar(faz_atleta(1, 3), T0)
    fila.adicionar(faz_atleta(2, 4), T0)

    assert len(fila) == 2
    assert 1 in fila
    assert [atleta.inscricao_id for atleta in fila.atletas] == [1, 2]


def test_adicionar_e_idempotente_e_preserva_a_entrada(faz_atleta):
    fila = FilaEspera()
    fila.adicionar(faz_atleta(1, 3), T0)
    fila.adicionar(faz_atleta(1, 3), T0 + timedelta(hours=5))

    assert len(fila) == 1
    relatorio = fila.relatorio(T0 + timedelta(hours=6))
    assert relatorio[0]["horas_na_espera"] == 6.0


def test_ingerir_resultado_de_parear(faz_atleta):
    resultado = parear([faz_atleta(1, 3)])  # sozinho na categoria

    fila = FilaEspera()
    fila.ingerir_resultado(resultado, T0)

    assert 1 in fila
    assert fila.relatorio(T0)[0]["motivo"] == MotivoEspera.SOZINHO_NA_CATEGORIA


def test_tentar_parear_fecha_luta_quando_entra_atleta_compativel(faz_atleta):
    fila = FilaEspera()
    fila.adicionar(faz_atleta(1, 3), T0, MotivoEspera.SOZINHO_NA_CATEGORIA)

    assert fila.tentar_parear().lutas == []  # ainda sozinho

    fila.adicionar(faz_atleta(2, 4), T0 + timedelta(hours=1))
    resultado = fila.tentar_parear()

    assert len(resultado.lutas) == 1
    assert len(fila) == 0


def test_tentar_parear_nao_fecha_luta_desigual_e_atualiza_motivo(faz_atleta):
    fila = FilaEspera()
    fila.adicionar(faz_atleta(1, 1), T0, MotivoEspera.SOZINHO_NA_CATEGORIA)
    fila.adicionar(faz_atleta(2, 20), T0)

    resultado = fila.tentar_parear()

    assert resultado.lutas == []
    assert len(fila) == 2
    assert {item["motivo"] for item in fila.relatorio(T0)} == {
        MotivoEspera.CARTEL_INCOMPATIVEL
    }


def test_expirar_so_acontece_a_partir_do_prazo(faz_atleta):
    fila = FilaEspera()
    fila.adicionar(faz_atleta(1, 3), T0)
    prazo = T0 + timedelta(days=2)

    assert fila.expirar(T0 + timedelta(days=1), prazo) == []
    assert len(fila) == 1

    expirados = fila.expirar(prazo, prazo)
    assert [item.atleta.inscricao_id for item in expirados] == [1]
    assert len(fila) == 0


def test_relatorio_ordenado_por_ordem_de_chegada(faz_atleta):
    fila = FilaEspera()
    fila.adicionar(faz_atleta(1, 3), T0 + timedelta(hours=2))
    fila.adicionar(faz_atleta(2, 4), T0)

    relatorio = fila.relatorio(T0 + timedelta(hours=3))

    assert [item["inscricao_id"] for item in relatorio] == [2, 1]
    assert relatorio[0]["horas_na_espera"] == 3.0
    assert relatorio[1]["horas_na_espera"] == 1.0
