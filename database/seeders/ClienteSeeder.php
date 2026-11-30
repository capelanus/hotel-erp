<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Cliente;

class ClienteSeeder extends Seeder
{
    public function run()
    {
        Cliente::create([
            'empresa_id' => 1,
            'nombre' => 'Juan Pérez',
            'email' => 'juan@example.com',
            'telefono' => '654321987'
        ]);
    }
}