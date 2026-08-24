<?php

namespace Database\Seeders;

use App\Models\Modalidade;
use Illuminate\Database\Seeder;

class ModalidadeSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['K1', 'Muay Thai', 'Boxe'] as $nome) {
            Modalidade::firstOrCreate(['nome' => $nome]);
        }
    }
}
