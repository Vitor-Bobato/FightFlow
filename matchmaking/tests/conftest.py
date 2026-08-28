"""Fixtures compartilhadas: fabricação de atletas simulados."""

import pytest

from pareamento.modelos import Atleta


@pytest.fixture
def faz_atleta():
    """Cria um ``Atleta`` deixando modalidade e categoria como padrão.

    Assim cada teste só precisa informar o que importa para o caso (id e
    cartel), e sobrescreve modalidade/categoria quando o cenário exige.
    """

    def _faz(
        inscricao_id: int,
        cartel: int,
        *,
        modalidade_id: int = 1,
        categoria_peso_id: int = 1,
    ) -> Atleta:
        return Atleta(
            inscricao_id=inscricao_id,
            modalidade_id=modalidade_id,
            categoria_peso_id=categoria_peso_id,
            cartel=cartel,
        )

    return _faz
