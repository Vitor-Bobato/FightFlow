<?php

namespace Database\Factories;

use App\Enums\StatusEvento;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Evento>
 */
class EventoFactory extends Factory
{
    protected $model = Evento::class;

    public function definition(): array
    {
        $inscricoesInicio = fake()->dateTimeBetween('+1 week', '+2 weeks');
        $inscricoesFim = (clone $inscricoesInicio)->modify('+1 week');
        $dataInicio = (clone $inscricoesFim)->modify('+1 week');

        return [
            'organizador_id' => User::factory()->organizador(),
            'nome' => fake()->words(3, true),
            'descricao' => fake()->paragraph(),
            'local' => fake()->city(),
            'data_inicio' => $dataInicio->format('Y-m-d'),
            'inscricoes_inicio' => $inscricoesInicio,
            'inscricoes_fim' => $inscricoesFim,
            'limite_vagas' => fake()->numberBetween(10, 100),
            'taxa_inscricao' => fake()->randomFloat(2, 0, 200),
            'status' => StatusEvento::Publicado,
            'telefone_evento' => fake()->phoneNumber(),
            'email_evento' => null,
            'redes_sociais_evento' => null,
        ];
    }
}
