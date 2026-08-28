"""Interface de linha de comando do motor de pareamento.

Lê o payload de inscrições em JSON no stdin e escreve o resultado em JSON no
stdout. Existe para verificação manual e testes de ponta a ponta; a integração
do Sprint 6 chama ``pareamento.motor.parear`` diretamente por import.

Entrada:

    {"inscricoes": [
        {"inscricao_id": 1, "modalidade_id": 1, "categoria_peso_id": 1, "cartel": 3},
        ...
    ]}

Uso:

    python -m pareamento < payload.json
    python -m pareamento 6 < payload.json   # teto de diferença de cartel = 6
"""

import dataclasses
import json
import sys

from pareamento.modelos import Atleta
from pareamento.motor import MAX_DIFERENCA_CARTEL_PADRAO, parear


def main(argv: list[str] | None = None) -> int:
    argv = sys.argv[1:] if argv is None else argv
    max_diferenca_cartel = int(argv[0]) if argv else MAX_DIFERENCA_CARTEL_PADRAO

    payload = json.load(sys.stdin)
    atletas = [Atleta(**item) for item in payload["inscricoes"]]

    resultado = parear(atletas, max_diferenca_cartel)

    json.dump(
        dataclasses.asdict(resultado),
        sys.stdout,
        ensure_ascii=False,
        indent=2,
    )
    sys.stdout.write("\n")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
