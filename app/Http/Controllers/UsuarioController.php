<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Usuario;
use App\Models\Historial;
use Illuminate\Support\Facades\Hash;

class UsuarioController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $usuarios = \App\Models\Usuario::all();
        return view('usuarios.index', compact('usuarios'));
    }


    /**
     * Show the form for creating a new resource.
     */
   public function create()
    {
        return view('usuarios.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:255',
            'email' => 'required|email|unique:usuarios,email',
            'password' => 'required|string|min:6|confirmed',
            'rol' => 'required|in:admin,empleado,recepcionista,limpieza,casallama',
        ]);

        $usuario = Usuario::create([
            'nombre' => $request->nombre,
            'email' => $request->email,
            'password' => bcrypt($request->password),
            'rol' => $request->rol,
            'empresa_id' => 1,
        ]);

        Historial::log('usuario_creado', $usuario->nombre . ' (' . $usuario->rol . ')', 'Usuario', $usuario->id);

        return redirect()->route('usuarios.index')->with('success', 'Usuario creado correctamente');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Usuario $usuario)
    {
        return view('usuarios.edit', compact('usuario'));
    }

    public function update(Request $request, Usuario $usuario)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'email' => 'required|email|unique:usuarios,email,' . $usuario->id,
            'rol' => 'required|in:admin,empleado,recepcionista,limpieza,casallama',
        ]);

        $usuario->update($validated);

        Historial::log('usuario_editado', $usuario->nombre . ' (' . $usuario->rol . ')', 'Usuario', $usuario->id);

        return redirect()->route('usuarios.index')->with('success', 'Usuario actualizado correctamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Usuario $usuario)
    {
        Historial::log('usuario_eliminado', $usuario->nombre, 'Usuario', $usuario->id);
        $usuario->delete();
        return redirect()->route('usuarios.index')->with('success', 'Usuario eliminado correctamente.');
    }

    public function cambiarPassword(Request $request, Usuario $usuario)
    {
        $request->validate([
            'password' => 'required|string|min:6|confirmed',
        ], [
            'password.min'       => 'La contraseña debe tener al menos 6 caracteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ]);

        $usuario->update(['password' => Hash::make($request->password)]);

        Historial::log('usuario_editado', $usuario->nombre . ' — contraseña cambiada', 'Usuario', $usuario->id);

        return back()->with('success', "Contraseña de {$usuario->nombre} actualizada correctamente.");
    }

    public function duplicar(Usuario $usuario)
    {
        $base = $usuario->email;
        $nuevo = preg_replace('/@/', '+copia@', $base, 1);
        $i = 1;
        while (Usuario::where('email', $nuevo)->exists()) {
            $nuevo = preg_replace('/@/', "+copia{$i}@", $base, 1);
            $i++;
        }

        Usuario::create([
            'empresa_id' => $usuario->empresa_id,
            'nombre'     => $usuario->nombre . ' (copia)',
            'email'      => $nuevo,
            'password'   => $usuario->password,
            'rol'        => $usuario->rol,
        ]);

        return redirect()->route('usuarios.index')->with('success', "Usuario {$usuario->nombre} duplicado correctamente.");
    }
}
