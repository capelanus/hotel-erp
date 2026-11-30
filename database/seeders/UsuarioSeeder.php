<?php

namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\Usuario;

class UsuarioSeeder extends Seeder
{
    public function run()
    {
        Usuario::create([
            'empresa_id' => 1,
            'nombre' => 'Administrador Hotel',
            'email' => 'admin@hotelsol.com',
            'password' => bcrypt('password'),
            'rol' => 'admin'
        ]);
    }
}