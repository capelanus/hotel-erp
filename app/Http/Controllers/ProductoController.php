<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ProductoController extends Controller
{
    public function index()
    {
        $productos = Producto::where('empresa_id', Auth::user()->empresa_id)
            ->orderBy('orden')->orderBy('nombre')->get();
        return view('productos.index', compact('productos'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:80',
            'precio' => 'required|numeric|min:0',
            'icono'  => 'nullable|string|max:10',
            'foto'   => 'nullable|image|max:3072', // 3 MB
        ]);

        $maxOrden = Producto::where('empresa_id', Auth::user()->empresa_id)->max('orden') ?? 0;

        $fotoPath = null;
        if ($request->hasFile('foto')) {
            $fotoPath = $request->file('foto')->store('productos', 'public');
        }

        Producto::create([
            'empresa_id' => Auth::user()->empresa_id,
            'nombre'     => $request->nombre,
            'precio'     => $request->precio,
            'icono'      => $request->icono ?: '📦',
            'foto'       => $fotoPath,
            'orden'      => $maxOrden + 1,
            'activo'     => true,
        ]);

        return redirect()->route('productos.index')->with('success', "Producto \"{$request->nombre}\" creado.");
    }

    public function edit(Producto $producto)
    {
        abort_if($producto->empresa_id !== Auth::user()->empresa_id, 403);
        return view('productos.edit', compact('producto'));
    }

    public function update(Request $request, Producto $producto)
    {
        abort_if($producto->empresa_id !== Auth::user()->empresa_id, 403);

        $request->validate([
            'nombre'       => 'required|string|max:80',
            'precio'       => 'required|numeric|min:0',
            'icono'        => 'nullable|string|max:10',
            'foto'         => 'nullable|image|max:3072',
            'borrar_foto'  => 'nullable|boolean',
        ]);

        $fotoPath = $producto->foto;

        if ($request->boolean('borrar_foto')) {
            if ($fotoPath) Storage::disk('public')->delete($fotoPath);
            $fotoPath = null;
        } elseif ($request->hasFile('foto')) {
            if ($fotoPath) Storage::disk('public')->delete($fotoPath);
            $fotoPath = $request->file('foto')->store('productos', 'public');
        }

        $producto->update([
            'nombre' => $request->nombre,
            'precio' => $request->precio,
            'icono'  => $request->icono ?: '📦',
            'foto'   => $fotoPath,
            'activo' => $request->boolean('activo', true),
        ]);

        return redirect()->route('productos.index')->with('success', "Producto \"{$producto->nombre}\" actualizado.");
    }

    public function destroy(Producto $producto)
    {
        abort_if($producto->empresa_id !== Auth::user()->empresa_id, 403);
        if ($producto->foto) Storage::disk('public')->delete($producto->foto);
        $nombre = $producto->nombre;
        $producto->delete();
        return redirect()->route('productos.index')->with('success', "Producto \"{$nombre}\" eliminado.");
    }
}
