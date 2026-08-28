"""Estruturas de dados de entrada e saída do motor de pareamento.

O motor recebe os atletas já pseudonimizados: nada de nome ou CPF, só o id da
inscrição (que é o que o card de luta referencia do lado do Laravel) mais os
atributos que o pareamento usa.
"""

from dataclasses import dataclass, field
from enum import StrEnum


class MotivoEspera(StrEnum):
    """Por que um atleta ficou sem par."""

    # Único na combinação modalidade + categoria de peso.
    SOZINHO_NA_CATEGORIA = "sozinho_na_categoria"
    # Tinha companheiros de grupo, mas toda combinação possível ultrapassa o
    # teto de diferença de cartel.
    CARTEL_INCOMPATIVEL = "cartel_incompativel"
    # Podia lutar com alguém dentro do teto, mas sobrou (grupo com número ímpar
    # de atletas compatíveis).
    SEM_PAR_DISPONIVEL = "sem_par_disponivel"


@dataclass(frozen=True)
class Atleta:
    """Um competidor inscrito, na forma que o motor recebe."""

    inscricao_id: int
    modalidade_id: int
    categoria_peso_id: int
    cartel: int  # total de lutas já disputadas na plataforma

    def __post_init__(self) -> None:
        if self.cartel < 0:
            raise ValueError("cartel não pode ser negativo")


@dataclass(frozen=True)
class Luta:
    """Um par sugerido pelo motor."""

    inscricao_a: int
    inscricao_b: int
    modalidade_id: int
    categoria_peso_id: int
    diferenca_cartel: int


@dataclass(frozen=True)
class AtletaEmEspera:
    """Um atleta que não fechou par, com o motivo."""

    inscricao_id: int
    modalidade_id: int
    categoria_peso_id: int
    cartel: int
    motivo: MotivoEspera


@dataclass
class ResultadoPareamento:
    """Saída de ``parear``: as lutas fechadas e quem ficou de fora."""

    lutas: list[Luta] = field(default_factory=list)
    lista_espera: list[AtletaEmEspera] = field(default_factory=list)


def para_espera(atleta: Atleta, motivo: MotivoEspera) -> AtletaEmEspera:
    """Converte um ``Atleta`` num item de lista de espera."""

    return AtletaEmEspera(
        inscricao_id=atleta.inscricao_id,
        modalidade_id=atleta.modalidade_id,
        categoria_peso_id=atleta.categoria_peso_id,
        cartel=atleta.cartel,
        motivo=motivo,
    )
