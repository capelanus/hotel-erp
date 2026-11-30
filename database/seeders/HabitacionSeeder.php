<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Habitacion;

class HabitacionSeeder extends Seeder
{
    public function run(): void
    {
        // Crear habitaciones del 1 al 10
        foreach (range(1, 10) as $numero) {
            Habitacion::factory()->create([
                'numero' => $numero,   // Fuerza el número 1..10
            ]);
        }
    }
}
