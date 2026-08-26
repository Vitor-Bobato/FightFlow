<?php

namespace Database\Factories;

use App\Enums\StatusInscricao;
use App\Models\CategoriaPeso;
use App\Models\Evento;
use App\Models\Inscricao;
use App\Models\Modalidade;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inscricao>
 */
class InscricaoFactory extends Factory
{
    protected $model = Inscricao::class;

    public function definition(): array
    {
        $atleta = User::factory()->competidor();

        return [
            'evento_id' => Evento::factory(),
            'atleta_id' => $atleta,
            'inscrito_por_id' => fn (array $attributes) => $attributes['atleta_id'],
            'modalidade_id' => fn () => Modalidade::firstOrCreate(['nome' => 'Muay Thai'])->id,
            'categoria_peso_id' => fn () => CategoriaPeso::firstOrCreate(
                ['nome' => 'Peso Leve', 'sexo' => 'masculino'],
                ['peso_minimo_kg' => 60, 'peso_maximo_kg' => 70],
            )->id,
            'status' => StatusInscricao::Confirmada,
            'aceite_termo_aptidao' => true,
            'data_inscricao' => now(),
            'academia_declarada' => null,
            'valor_taxa' => null,
        ];
    }

    public function pendente(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StatusInscricao::Pendente,
        ]);
    }

    public function cancelada(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StatusInscricao::Cancelada,
            'cancelada_em' => now(),
        ]);
    }
}
