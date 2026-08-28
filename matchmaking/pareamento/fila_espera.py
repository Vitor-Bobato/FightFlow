"""Lista de espera do RF03.

``parear`` já devolve quem ficou sem par numa rodada. Esta fila guarda esses
atletas entre rodadas de um mesmo evento: registra quando cada um entrou, tenta
formar novos pares quando a composição muda e aponta quem passou do prazo.

O que fica de fora, para o Sprint 6:

- Persistência (a fila real vive no Redis).
- O gatilho de quando re-parear. Se um cancelamento dispara re-pareamento
  automático é a pendência aberta em PENDENCIAS.md.

Por isso a fila é uma estrutura em memória e o instante atual (``agora``) é
sempre recebido de fora, nunca lido do relógio do sistema.
"""

from dataclasses import dataclass, field
from datetime import datetime

from pareamento.modelos import Atleta, MotivoEspera, ResultadoPareamento
from pareamento.motor import MAX_DIFERENCA_CARTEL_PADRAO, parear


@dataclass(order=True)
class ItemFila:
    """Um atleta na fila, ordenável por ordem de chegada."""

    entrou_em: datetime
    atleta: Atleta = field(compare=False)
    motivo: MotivoEspera = field(compare=False)


class FilaEspera:
    """Fila de atletas sem par de um evento."""

    def __init__(
        self, max_diferenca_cartel: int = MAX_DIFERENCA_CARTEL_PADRAO
    ) -> None:
        self._itens: dict[int, ItemFila] = {}
        self._max_diferenca_cartel = max_diferenca_cartel

    def __len__(self) -> int:
        return len(self._itens)

    def __contains__(self, inscricao_id: int) -> bool:
        return inscricao_id in self._itens

    @property
    def atletas(self) -> list[Atleta]:
        return [item.atleta for item in self._ordenados()]

    def adicionar(
        self,
        atleta: Atleta,
        entrou_em: datetime,
        motivo: MotivoEspera = MotivoEspera.SEM_PAR_DISPONIVEL,
    ) -> None:
        """Coloca um atleta na fila.

        Idempotente: readicionar um atleta que já está na fila não altera o
        instante de entrada dele nem o duplica.
        """

        item = self._itens.get(atleta.inscricao_id)
        if item is None:
            self._itens[atleta.inscricao_id] = ItemFila(entrou_em, atleta, motivo)
        else:
            item.motivo = motivo

    def ingerir_resultado(
        self, resultado: ResultadoPareamento, entrou_em: datetime
    ) -> None:
        """Absorve a lista de espera de uma rodada de ``parear``."""

        for pendente in resultado.lista_espera:
            self.adicionar(
                Atleta(
                    inscricao_id=pendente.inscricao_id,
                    modalidade_id=pendente.modalidade_id,
                    categoria_peso_id=pendente.categoria_peso_id,
                    cartel=pendente.cartel,
                ),
                entrou_em,
                pendente.motivo,
            )

    def remover(self, inscricao_id: int) -> None:
        self._itens.pop(inscricao_id, None)

    def tentar_parear(self) -> ResultadoPareamento:
        """Roda o pareamento entre quem está na fila agora.

        Quem fecha par sai da fila. Quem continua tem o motivo atualizado.
        """

        resultado = parear(self.atletas, self._max_diferenca_cartel)

        for luta in resultado.lutas:
            self.remover(luta.inscricao_a)
            self.remover(luta.inscricao_b)

        for pendente in resultado.lista_espera:
            item = self._itens.get(pendente.inscricao_id)
            if item is not None:
                item.motivo = pendente.motivo

        return resultado

    def expirar(self, agora: datetime, prazo_limite: datetime) -> list[ItemFila]:
        """Esvazia a fila quando o prazo do evento chegou.

        Antes do prazo, ninguém expira. A partir dele, quem ainda está na fila
        não vai mais conseguir luta e é retirado, para o organizador tratar
        manualmente (luta casada ou fora do card).
        """

        if agora < prazo_limite:
            return []

        expirados = self._ordenados()
        self._itens.clear()
        return expirados

    def relatorio(self, agora: datetime) -> list[dict]:
        """Relatório de quem segue sem par, para acompanhamento do organizador."""

        return [
            {
                "inscricao_id": item.atleta.inscricao_id,
                "modalidade_id": item.atleta.modalidade_id,
                "categoria_peso_id": item.atleta.categoria_peso_id,
                "cartel": item.atleta.cartel,
                "motivo": item.motivo,
                "entrou_em": item.entrou_em.isoformat(),
                "horas_na_espera": round(
                    (agora - item.entrou_em).total_seconds() / 3600, 2
                ),
            }
            for item in self._ordenados()
        ]

    def _ordenados(self) -> list[ItemFila]:
        return sorted(self._itens.values())
