<?php

return [

    // Executável Python do microsserviço de matchmaking. No dev é a venv em
    // matchmaking/venv. Em outro ambiente, aponte MATCHMAKING_PYTHON_BIN para o
    // Python certo (ex.: matchmaking/venv/bin/python no Linux).
    'python_bin' => env(
        'MATCHMAKING_PYTHON_BIN',
        base_path('../matchmaking/venv/Scripts/python.exe'),
    ),

    // Diretório do pacote pareamento (onde roda `python -m pareamento`).
    'working_dir' => env(
        'MATCHMAKING_WORKING_DIR',
        base_path('../matchmaking'),
    ),

    // Tempo máximo, em segundos, para o processo Python responder.
    'timeout' => (int) env('MATCHMAKING_TIMEOUT', 30),

    // Diferença máxima de cartel tolerada num par (ver núcleo Python).
    'max_diferenca_cartel' => (int) env('MATCHMAKING_MAX_DIFERENCA_CARTEL', 4),

];
