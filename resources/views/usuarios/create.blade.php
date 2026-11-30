<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">Crear Usuario</h2>
    </x-slot>

    <div class="max-w-xl mx-auto p-6 bg-white shadow">
        <form method="POST" action="{{ route('usuarios.store') }}">
            @csrf

            <div class="mb-4">
                <label>Nombre</label>
                <input name="nombre" type="text" class="w-full border rounded p-2" required>
            </div>

            <div class="mb-4">
                <label>Email</label>
                <input name="email" type="email" class="w-full border rounded p-2" required>
            </div>

            <div class="mb-4">
                <label>Contraseña</label>
                <input name="password" type="password" class="w-full border rounded p-2" required>
            </div>

            <div class="mb-4">
                <label>Confirmar Contraseña</label>
                <input name="password_confirmation" type="password" class="w-full border rounded p-2" required>
            </div>

            <div class="mb-4">
                <label>Rol</label>
                <select name="rol" id="rol" required>
                    <option value="admin" {{ old('rol', $usuario->rol ?? '') == 'admin' ? 'selected' : '' }}>Administrador</option>
                    <option value="empleado" {{ old('rol', $usuario->rol ?? '') == 'empleado' ? 'selected' : '' }}>Empleado</option>
                    <option value="recepcionista" {{ old('rol', $usuario->rol ?? '') == 'recepcionista' ? 'selected' : '' }}>Recepcionista</option>
                    <option value="limpieza" {{ old('rol', $usuario->rol ?? '') == 'limpieza' ? 'selected' : '' }}>Limpieza</option>
                    <option value="casallama" {{ old('rol', $usuario->rol ?? '') == 'casallama' ? 'selected' : '' }}>Administración Sala de Eventos</option>
                </select>

            </div>

            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded">Guardar</button>
        </form>
    </div>
</x-app-layout>
