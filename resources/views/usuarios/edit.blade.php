{{-- resources/views/usuarios/edit.blade.php --}}
<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">
            Editar Usuario: {{ $usuario->nombre }}
        </h2>
    </x-slot>

    <div class="max-w-3xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
        <form method="POST" action="{{ route('usuarios.update', $usuario) }}" class="bg-white p-6 rounded shadow space-y-6">
            @csrf
            @method('PUT')

            <div>
                <label for="nombre" class="block font-medium text-gray-700">Nombre</label>
                <input id="nombre" name="nombre" type="text" value="{{ old('nombre', $usuario->nombre) }}" required
                    class="mt-1 block w-full border rounded p-2" />
                @error('nombre')
                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="block font-medium text-gray-700">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $usuario->email) }}" required
                    class="mt-1 block w-full border rounded p-2" />
                @error('email')
                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="rol" class="block font-medium text-gray-700">Rol</label>
                <select id="rol" name="rol" required class="mt-1 block w-full border rounded p-2">
                    @foreach (['admin', 'empleado', 'recepcionista', 'limpieza', 'casallama'] as $rol)
                        <option value="{{ $rol }}" {{ old('rol', $usuario->rol) === $rol ? 'selected' : '' }}>
                            @switch($rol)
                                @case('admin')
                                    Administrador
                                    @break
                                @case('empleado')
                                    Empleado
                                    @break
                                @case('recepcionista')
                                    Recepcionista
                                    @break
                                @case('limpieza')
                                    Limpieza
                                    @break
                                @case('casallama')
                                    Administración Sala de Eventos
                                    @break
                                @default
                                    {{ ucfirst($rol) }}
                            @endswitch
                        </option>
                    @endforeach
                </select>
                @error('rol')
                    <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-end">
                <a href="{{ route('usuarios.index') }}" class="mr-4 text-gray-600 hover:underline">Cancelar</a>
                <button type="submit" class="bg-blue-600 text-black px-4 py-2 rounded hover:bg-blue-700">
                    Guardar Cambios
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
