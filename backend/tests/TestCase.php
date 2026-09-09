<?php

namespace Tests;

use App\Support\CartelDoPerfil;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // O cache de cartel é estático e sobrevive entre testes no mesmo
        // processo; sem limpar, um id de atleta reaproveitado traria número
        // errado (RF08, App\Support\CartelDoPerfil).
        CartelDoPerfil::esquecer();
    }
}
