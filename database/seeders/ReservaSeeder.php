<?php

namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\estancia;

class ReservaSeeder extends Seeder
{
    public function run()
    {
        estancia::create([
            'empresa_id' => 1,
            'cliente_id' => 1,
            'habitacion_id' => 1,
            'fecha_entrada' => now()->toDateString(),
            'fecha_salida' => now()->addDays(2)->toDateString(),
            'estado' => 'confirmada'
        ]);
    }
}