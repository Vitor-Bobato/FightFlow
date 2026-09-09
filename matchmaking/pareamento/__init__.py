"""Núcleo de pareamento do RF03 (microsserviço de matchmaking).

Matemática pura de pareamento 1x1 para um evento: agrupa as inscrições por
modalidade e categoria de peso (o que garante o peso combinado) e, dentro de
cada grupo, escolhe os pares que minimizam a diferença de cartel, respeitando
um teto de diferença acima do qual a luta é considerada desigual demais.

A integração com a fila Redis e o Laravel fica fora deste pacote. Aqui não há
estado persistente nem acesso a relógio do sistema: tudo entra por parâmetro.
"""

from pareamento.fila_espera import FilaEspera, ItemFila
from pareamento.modelos import (
    Atleta,
    AtletaEmEspera,
    Luta,
    MotivoEspera,
    ResultadoPareamento,
)
from pareamento.motor import MAX_DIFERENCA_CARTEL_PADRAO, parear

__all__ = [
    "Atleta",
    "AtletaEmEspera",
    "Luta",
    "MotivoEspera",
    "ResultadoPareamento",
    "parear",
    "MAX_DIFERENCA_CARTEL_PADRAO",
    "FilaEspera",
    "ItemFila",
]
