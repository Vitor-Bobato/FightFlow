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

    // Tempo, em segundos, depois do qual um chaveamento parado em "processando"
    // é dado como travado. Serve para o caso em que o Job foi enfileirado mas
    // ninguém o consumiu (worker da fila parado): sem isto o evento ficaria em
    // "processando" para sempre e a tela giraria sem fim. Folga generosa sobre o
    // teto do RNF03 (5 s para 50 atletas) e sobre o timeout do processo Python.
    'travado_apos' => (int) env('MATCHMAKING_TRAVADO_APOS', 120),

    // Diferença máxima de cartel tolerada num par (ver núcleo Python).
    'max_diferenca_cartel' => (int) env('MATCHMAKING_MAX_DIFERENCA_CARTEL', 4),

];
