<x-app-layout>

    {{-- ================= FILTRO ================= --}}
    <div class="mb-8 p-4 bg-blue-50 rounded-lg border">
        <form method="GET" class="flex gap-4">
            <input type="date" name="fecha_inicio"
                   value="{{ $fechaInicio->format('Y-m-d') }}"
                   class="border p-2 rounded">

            <input type="date" name="fecha_fin"
                   value="{{ $fechaFin->format('Y-m-d') }}"
                   class="border p-2 rounded">

            <button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded">
                🔍 Filtrar
            </button>

            <a href="{{ route('estancias.index') }}"
               class="bg-gray-500 text-white px-4 py-2 rounded">
                📋 Limpiar
            </a>
        </form>

        <p class="mt-4">Desde: {{ $fechaInicio->format('d/m/Y H:i') }}</p>
        <p>Hasta: {{ $fechaFin->format('d/m/Y H:i') }}</p>
        <p>Checkins: {{ $checkins->count() }} | Checkouts: {{ $checkouts->count() }}</p>
    </div>

    {{-- ================= VARIABLES ================= --}}
    @php
        $tabActiva = request('tab', 'grafico');
        $totalHabitaciones = $habitaciones->count();
    @endphp

    {{-- ================= PESTAÑAS ================= --}}
    <div class="flex mb-6 border-b pb-2">
        <a href="?tab=grafico"
           class="px-6 py-3 {{ $tabActiva === 'grafico' ? 'border-b-2 border-blue-500 text-blue-600 font-bold' : '' }}">
            📊 Gráfico
        </a>

        <a href="?tab=checkins"
           class="px-6 py-3 {{ $tabActiva === 'checkins' ? 'border-b-2 border-green-500 text-green-600 font-bold' : '' }}">
            ✅ Checkins ({{ $checkins->count() }})
        </a>

        <a href="?tab=checkouts"
           class="px-6 py-3 {{ $tabActiva === 'checkouts' ? 'border-b-2 border-red-500 text-red-600 font-bold' : '' }}">
            🚪 Checkouts ({{ $checkouts->count() }})
        </a>
    </div>

    {{-- ================= GRÁFICO ================= --}}
    <div class="{{ $tabActiva === 'grafico' ? 'block' : 'hidden' }} mb-8">
        <div class="p-8 bg-gradient-to-r from-emerald-50 to-green-100 rounded-2xl border-2 border-green-200 shadow-2xl">

            <h3 class="text-4xl font-bold text-gray-800 mb-6">
                📊 Ocupación por habitación
            </h3>

            {{-- TARJETAS --}}
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
                <div class="bg-white p-6 rounded-xl shadow-lg text-center">
                    <div class="text-3xl mb-2">🛏️</div>
                    <div class="text-2xl font-bold text-emerald-600">{{ $checkins->count() }}</div>
                    <div class="text-gray-600">Ocupadas</div>
                </div>

                <div class="bg-white p-6 rounded-xl shadow-lg text-center">
                    <div class="text-3xl mb-2">🆓</div>
                    <div class="text-2xl font-bold text-blue-600">
                        {{ $totalHabitaciones - $checkins->count() }}
                    </div>
                    <div class="text-gray-600">Libres</div>
                </div>

                <div class="bg-white p-6 rounded-xl shadow-lg text-center">
                    <div class="text-3xl mb-2">📈</div>
                    <div class="text-2xl font-bold text-orange-600">
                        {{ round(($checkins->count() / max($totalHabitaciones,1)) * 100) }}%
                    </div>
                    <div class="text-gray-600">Ocupación</div>
                </div>

                <div class="bg-white p-6 rounded-xl shadow-lg text-center">
                    <div class="text-3xl mb-2">⏱️</div>
                    <div class="text-2xl font-bold text-purple-600">Ejemplo</div>
                    <div class="text-gray-600">Horas</div>
                </div>
            </div>

            {{-- CANVAS --}}
            <div class="bg-white p-6 rounded-xl shadow-lg">
                <canvas id="ocupacionChart" height="200"></canvas>
            </div>
        </div>
    </div>

    {{-- ================= CHECKINS ================= --}}
    <div class="{{ $tabActiva === 'checkins' ? 'block' : 'hidden' }}">
        <div class="bg-white p-6 rounded-xl shadow">
            <h3 class="text-xl font-bold mb-4">Checkins</h3>

            @forelse($checkins as $e)
                <div class="border-b py-2">
                    Hab {{ $e->habitacion->numero ?? '-' }} –
                    {{ $e->cliente->nombre ?? 'Sin cliente' }}
                </div>
            @empty
                <p>No hay checkins.</p>
            @endforelse
        </div>
    </div>

    {{-- ================= CHECKOUTS ================= --}}
    <div class="{{ $tabActiva === 'checkouts' ? 'block' : 'hidden' }}">
        <div class="bg-white p-6 rounded-xl shadow">
            <h3 class="text-xl font-bold mb-4">Checkouts</h3>

            @forelse($checkouts as $e)
                <div class="border-b py-2">
                    Hab {{ $e->habitacion->numero ?? '-' }} –
                    {{ $e->cliente->nombre ?? 'Sin cliente' }}
                </div>
            @empty
                <p>No hay checkouts.</p>
            @endforelse
        </div>
    </div>

    {{-- ================= GRÁFICO JS ================= --}}
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        const ganttData = @json($ganttData);
        const roomColors = @json($roomColors);

        const datasets = [];

        Object.keys(ganttData).forEach((hab, idx) => {
            ganttData[hab].forEach(tramo => {
                const checkin = new Date(tramo.x);
                const checkout = new Date(tramo.x2);
                const startHour = checkin.getHours() + checkin.getMinutes()/60;
                const endHour = checkout.getHours() + checkout.getMinutes()/60;

                datasets.push({
                    label: 'Hab ' + hab,
                    data: [{x: hab, y: [startHour, endHour]}],
                    backgroundColor: roomColors[hab] ?? '#888888',
                    borderRadius: 5
                });
            });
        });

        new Chart(document.getElementById('ocupacionChart'), {
            type: 'bar',
            data: { datasets },
            options: {
                indexAxis: 'x', // eje X = habitaciones
                responsive: true,
                plugins: {
                    legend: { display: false },
                    title: {
                        display: true,
                        text: 'Ocupación por habitación (Horas verticales)'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) {
                                const start = ctx.raw.y[0].toFixed(2);
                                const end = ctx.raw.y[1].toFixed(2);
                                return ctx.dataset.label + ': ' + start + 'h → ' + end + 'h';
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        title: { display: true, text: 'Habitaciones' },
                        type: 'category'
                    },
                    y: {
                        title: { display: true, text: 'Horas del día' },
                        min: 0,
                        max: 24
                    }
                }
            }
        });
    </script>

</x-app-layout>
