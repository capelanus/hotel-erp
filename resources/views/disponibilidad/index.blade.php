<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Disponibilidad de Habitaciones
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Tabs con Alpine.js --}}
            <div x-data="{ tab: 'disponibles' }">
                <nav class="flex space-x-2 border-b border-gray-300">
                    <button 
                        @click="tab = 'disponibles'" 
                        :class="tab === 'disponibles' ? 'border-b-2 border-blue-600 text-blue-600' : 'text-gray-600'"
                        class="px-4 py-2 font-semibold">
                        Habitaciones Disponibles
                    </button>
                    <button 
                        @click="tab = 'ocupadas'" 
                        :class="tab === 'ocupadas' ? 'border-b-2 border-blue-600 text-blue-600' : 'text-gray-600'"
                        class="px-4 py-2 font-semibold">
                        Habitaciones Ocupadas
                    </button>
                    <button 
                        @click="tab = 'nodisp'" 
                        :class="tab === 'nodisp' ? 'border-b-2 border-blue-600 text-blue-600' : 'text-gray-600'"
                        class="px-4 py-2 font-semibold">
                        Habitaciones No disponibles
                    </button>
                </nav>

                {{-- Contenido pestañas --}}
                <div class="mt-4">
                    {{-- Disponibles --}}
                    <div x-show="tab === 'disponibles'">
                        <h3 class="text-lg font-semibold mb-2">Habitaciones Disponibles</h3>
                        <ul class="grid grid-cols-2 md:grid-cols-4 gap-4">
                            @forelse($habitacionesDisponibles as $habitacion)
                                <li class="p-4 border rounded shadow-sm bg-green-50">
                                    <p class="font-bold">Hab. {{ $habitacion->numero }}</p>
                                    <p class="text-sm text-gray-600">Tipo: {{ $habitacion->tipo }}</p>
                                    <p class="text-sm text-gray-600">Precio: S/. {{ number_format($habitacion->precio_noche, 2, ',', '.') }}</p>
                                </li>
                            @empty
                                <p class="text-gray-500">No hay habitaciones disponibles.</p>
                            @endforelse
                        </ul>
                    </div>

                    {{-- Ocupadas --}}
                    <div x-show="tab === 'ocupadas'" x-cloak>
                        <h3 class="text-lg font-semibold mb-2">Habitaciones Ocupadas</h3>
                        <ul class="grid grid-cols-2 md:grid-cols-4 gap-4">
                            @forelse($habitacionesOcupadas as $habitacion)
                                <li class="p-4 border rounded shadow-sm bg-red-50">
                                    <p class="font-bold">Hab. {{ $habitacion->numero }}</p>
                                    <p class="text-sm text-gray-600">Tipo: {{ $habitacion->tipo }}</p>
                                    <p class="text-sm text-gray-600">Precio: S/. {{ number_format($habitacion->precio_noche, 2, ',', '.') }}</p>
                                </li>
                            @empty
                                <p class="text-gray-500">No hay habitaciones ocupadas.</p>
                            @endforelse
                        </ul>
                    </div>

                    {{-- No disponibles --}}
                    <div x-show="tab === 'nodisp'" x-cloak>
                        <h3 class="text-lg font-semibold mb-2">Habitaciones No disponibles</h3>
                        <ul class="grid grid-cols-2 md:grid-cols-4 gap-4">
                            @forelse($habitacionesNoDisponibles as $habitacion)
                                <li class="p-4 border rounded shadow-sm bg-yellow-50">
                                    <p class="font-bold">Hab. {{ $habitacion->numero }}</p>
                                    <p class="text-sm text-gray-600">Estado: {{ ucfirst($habitacion->estado) }}</p>
                                    <p class="text-sm text-gray-600">Tipo: {{ $habitacion->tipo }}</p>
                                    <p class="text-sm text-gray-600">Precio: S/. {{ number_format($habitacion->precio_noche, 2, ',', '.') }}</p>
                                </li>
                            @empty
                                <p class="text-gray-500">No hay habitaciones en limpieza o mantenimiento.</p>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
