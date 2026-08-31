<?php

namespace App\Exceptions;

use RuntimeException;

// Falha ao executar o núcleo Python de matchmaking ou ao interpretar o retorno.
class MatchmakingException extends RuntimeException {}
