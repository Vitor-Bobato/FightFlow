<?php

namespace Database\Seeders;

use App\Enums\Sexo;
use App\Models\CategoriaPeso;
use Illuminate\Database\Seeder;

class CategoriaPesoSeeder extends Seeder
{
    public function run(): void
    {
        $categorias = [
            ['nome' => 'Peso Mosca', 'peso_minimo_kg' => 0, 'peso_maximo_kg' => 56.7, 'sexo' => Sexo::Masculino],
            ['nome' => 'Peso Galo', 'peso_minimo_kg' => 56.8, 'peso_maximo_kg' => 61.2, 'sexo' => Sexo::Masculino],
            ['nome' => 'Peso Pena', 'peso_minimo_kg' => 61.3, 'peso_maximo_kg' => 65.8, 'sexo' => Sexo::Masculino],
            ['nome' => 'Peso Leve', 'peso_minimo_kg' => 65.9, 'peso_maximo_kg' => 70.3, 'sexo' => Sexo::Masculino],
            ['nome' => 'Peso Meio-Médio', 'peso_minimo_kg' => 70.4, 'peso_maximo_kg' => 77.1, 'sexo' => Sexo::Masculino],
            ['nome' => 'Peso Médio', 'peso_minimo_kg' => 77.2, 'peso_maximo_kg' => 83.9, 'sexo' => Sexo::Masculino],
            ['nome' => 'Meio-Pesado', 'peso_minimo_kg' => 84.0, 'peso_maximo_kg' => 92.9, 'sexo' => Sexo::Masculino],
            ['nome' => 'Peso Pesado', 'peso_minimo_kg' => 93.0, 'peso_maximo_kg' => 120.2, 'sexo' => Sexo::Masculino],
            ['nome' => 'Absoluto', 'peso_minimo_kg' => null, 'peso_maximo_kg' => null, 'sexo' => Sexo::Masculino],

            ['nome' => 'Peso Atômico', 'peso_minimo_kg' => 0, 'peso_maximo_kg' => 47.6, 'sexo' => Sexo::Feminino],
            ['nome' => 'Peso Palha', 'peso_minimo_kg' => 47.7, 'peso_maximo_kg' => 52.2, 'sexo' => Sexo::Feminino],
            ['nome' => 'Peso Mosca', 'peso_minimo_kg' => 52.3, 'peso_maximo_kg' => 56.7, 'sexo' => Sexo::Feminino],
            ['nome' => 'Peso Galo', 'peso_minimo_kg' => 56.8, 'peso_maximo_kg' => 61.2, 'sexo' => Sexo::Feminino],
            ['nome' => 'Peso Pena', 'peso_minimo_kg' => 61.3, 'peso_maximo_kg' => 65.8, 'sexo' => Sexo::Feminino],
            ['nome' => 'Peso Leve', 'peso_minimo_kg' => 65.9, 'peso_maximo_kg' => 70.3, 'sexo' => Sexo::Feminino],
            ['nome' => 'Absoluto', 'peso_minimo_kg' => null, 'peso_maximo_kg' => null, 'sexo' => Sexo::Feminino],
        ];

        foreach ($categorias as $categoria) {
            CategoriaPeso::firstOrCreate(
                [
                    'nome' => $categoria['nome'],
                    'sexo' => $categoria['sexo'],
                    'evento_personalizado_id' => null,
                ],
                $categoria
            );
        }
    }
}
