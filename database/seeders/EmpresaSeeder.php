<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Empresa;

class EmpresaSeeder extends Seeder
{
    public function run()
    {
        Empresa::create([
            'nombre' => 'Hotel Sol',
            'tipo_negocio' => 'hotel',
            'email' => 'admin@hotelsol.com',
            'telefono' => '123456789',
            'direccion' => 'Calle Falsa 123, Ciudad Ejemplo',
        ]);
    }
}
