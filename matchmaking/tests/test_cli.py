"""Teste da CLI: payload JSON no stdin, resultado JSON no stdout."""

import json
import subprocess
import sys
from pathlib import Path

RAIZ = Path(__file__).resolve().parents[1]


def test_cli_le_stdin_e_escreve_resultado_no_stdout():
    payload = json.dumps(
        {
            "inscricoes": [
                {"inscricao_id": 1, "modalidade_id": 1, "categoria_peso_id": 1, "cartel": 2},
                {"inscricao_id": 2, "modalidade_id": 1, "categoria_peso_id": 1, "cartel": 3},
                {"inscricao_id": 3, "modalidade_id": 1, "categoria_peso_id": 1, "cartel": 20},
            ]
        }
    )

    processo = subprocess.run(
        [sys.executable, "-m", "pareamento"],
        input=payload,
        capture_output=True,
        text=True,
        cwd=RAIZ,
        check=True,
    )

    saida = json.loads(processo.stdout)
    assert saida["lutas"] == [
        {
            "inscricao_a": 1,
            "inscricao_b": 2,
            "modalidade_id": 1,
            "categoria_peso_id": 1,
            "diferenca_cartel": 1,
        }
    ]
    assert saida["lista_espera"][0]["inscricao_id"] == 3
    assert saida["lista_espera"][0]["motivo"] == "cartel_incompativel"
