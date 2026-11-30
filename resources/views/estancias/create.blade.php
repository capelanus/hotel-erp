{{-- resources/views/estancias/create.blade.php --}}
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Crear nueva estancia
        </h2>
    </x-slot>

    <div class="max-w-3xl mx-auto py-6 px-4">
        <form method="POST" action="{{ route('estancias.store') }}" class="space-y-6 bg-white p-6 rounded shadow">
            @csrf

            <div>
                <label for="cliente_id" class="block font-medium text-gray-700">Cliente</label>
                <select id="cliente_id" name="cliente_id" required class="mt-1 block w-full border rounded p-2">
                    <option value="">-- Selecciona cliente --</option>
                    @foreach ($clientes as $cliente)
                        <option value="{{ $cliente->id }}" {{ old('cliente_id') == $cliente->id ? 'selected' : '' }}>
                            {{ $cliente->nombre }}
                        </option>
                    @endforeach
                </select>
                @error('cliente_id') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="habitacion_id" class="block font-medium text-gray-700">Habitación</label>
                <select id="habitacion_id" name="habitacion_id" required class="mt-1 block w-full border rounded p-2">
                    <option value="">-- Selecciona habitación --</option>
                    @foreach ($habitaciones as $habitacion)
                        <option value="{{ $habitacion->id }}" {{ old('habitacion_id') == $habitacion->id ? 'selected' : '' }}>
                            {{ $habitacion->numero }} - {{ ucfirst($habitacion->tipo) }}
                        </option>
                    @endforeach
                </select>
                @error('habitacion_id') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="fecha_entrada" class="block font-medium text-gray-700">Fecha de entrada</label>
                <input type="date" id="fecha_entrada" name="fecha_entrada" value="{{ old('fecha_entrada') }}" required class="mt-1 block w-full border rounded p-2">
                @error('fecha_entrada') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="fecha_salida" class="block font-medium text-gray-700">Fecha de salida</label>
                <input type="date" id="fecha_salida" name="fecha_salida" value="{{ old('fecha_salida') }}" required class="mt-1 block w-full border rounded p-2">
                @error('fecha_salida') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
            </div>


            <div>
                <label for="estado" class="block font-medium text-gray-700">Estado</label>
                <select id="estado" name="estado" required class="mt-1 block w-full border rounded p-2">
                    @foreach (['pendiente', 'confirmada', 'cancelada'] as $estado)
                        <option value="{{ $estado }}" {{ old('estado') == $estado ? 'selected' : '' }}>
                            {{ ucfirst($estado) }}
                        </option>
                    @endforeach
                </select>
                @error('estado') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="bg-blue-600 text-black rounded px-4 py-2 hover:bg-blue-700">
                Guardar estancia
            </button>
        </form>
    </div>
</x-app-layout>
