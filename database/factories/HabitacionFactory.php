<?php

namespace Database\Factories;

use App\Models\Habitacion;
use Illuminate\Database\Eloquent\Factories\Factory;

class HabitacionFactory extends Factory
{
    protected $model = Habitacion::class;

    public function definition(): array
    {
        return [
            'empresa_id' => 1, // 👈 ajusta si tu empresa_id viene de EmpresaSeeder
            'numero' => $this->faker->numberBetween(1, 100),
            'tipo' => $this->faker->randomElement(['simple', 'doble', 'suite']),
            'precio_noche' => $this->faker->randomFloat(2, 30, 200),
            'estado' => 'disponible',
        ];
    }
}
