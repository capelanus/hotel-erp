<x-app-layout>

    <div style="margin-bottom:1.5rem;display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:0.75rem">
        <div>
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Solicitudes de taxistas</h1>
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">Pre-avisos de llegada enviados por los taxistas desde el portal.</p>
        </div>
        <a href="{{ route('taxistas.index') }}"
           style="font-size:0.78rem;font-weight:700;color:#4A3728;text-decoration:none;padding:7px 14px;border:1.5px solid #DDD0C0;border-radius:7px;background:#F5EFE6">
            ← Taxistas
        </a>
    </div>

    @if(session('success'))
        <div class="flash-success" style="margin-bottom:1rem">{{ session('success') }}</div>
    @endif

    {{-- Pendientes --}}
    <div style="font-size:0.65rem;font-weight:700;text-transform:uppercase;letter-spacing:0.1em;color:#9B8C7A;margin-bottom:0.75rem">
        Pendientes ({{ $pendientes->count() }})
    </div>

    @if($pendientes->isEmpty())
        <div class="g-card" style="padding:1.5rem;text-align:center;color:#9B8C7A;font-size:0.85rem;margin-bottom:1.5rem">
            No hay solicitudes pendientes.
        </div>
    @else
    <div class="g-card" style="overflow:hidden;margin-bottom:1.5rem">
        <table class="g-table">
            <thead>
                <tr>
                    <th>Taxista</th>
                    <th>Habitación solicitada</th>
                    <th style="text-align:center">Huéspedes</th>
                    <th>Notas</th>
                    <th>Hora solicitud</th>
                    <th style="width:160px"></th>
                </tr>
            </thead>
            <tbody>
                @foreach($pendientes as $r)
                @php
                    $tipoLabels = [
                        'estandar'              => 'Estándar',
                        'doble_2_1'             => 'Doble 2×1',
                        'doble_2_2'             => 'Doble 2×2',
                        // Denominaciones anteriores: solo para datos históricos
                        'matrimonial_estandar'  => 'Matrimonial Estándar',
                        'matrimonial_superior'  => 'Matrimonial Superior',
                        'queen'                 => 'Queen',
                        'king'                  => 'King',
                        'doble'                 => 'Doble',
                    ];
                    $tipoLabel = $tipoLabels[$r->habitacion_tipo] ?? ucwords(str_replace('_', ' ', $r->habitacion_tipo));
                @endphp
                <tr>
                    <td>
                        <div style="font-weight:700;color:#1E1407;font-size:0.85rem">{{ $r->taxista->nombre }}</div>
                        @if($r->taxista->placa)
                        <div style="font-size:0.7rem;color:#9B8C7A">{{ $r->taxista->placa }}</div>
                        @endif
                        @if($r->taxista->whatsapp)
                        <a href="https://wa.me/{{ preg_replace('/\D/', '', $r->taxista->whatsapp) }}" target="_blank"
                           style="font-size:0.68rem;color:#1a6b3a;text-decoration:none;display:inline-flex;align-items:center;gap:3px;margin-top:2px">
                            <svg width="11" height="11" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/><path d="M11.999 2C6.477 2 2 6.477 2 11.999c0 1.987.575 3.842 1.571 5.408L2 22l4.721-1.537A9.956 9.956 0 0012 22c5.523 0 10-4.477 10-10S17.523 2 12 2z" fill-rule="evenodd" clip-rule="evenodd"/></svg>
                            WhatsApp
                        </a>
                        @endif
                    </td>
                    <td>
                        <span style="font-size:0.82rem;font-weight:600;color:#1E1407">{{ $tipoLabel }}</span>
                    </td>
                    <td style="text-align:center;font-size:0.85rem;font-weight:700;color:#4A3728">{{ $r->num_huespedes }}</td>
                    <td style="font-size:0.78rem;color:#4A3728;max-width:180px">{{ $r->notas ?: '—' }}</td>
                    <td style="font-size:0.75rem;color:#9B8C7A">
                        {{ $r->created_at->format('H:i') }}
                        <span style="display:block;font-size:0.68rem">{{ $r->created_at->diffForHumans() }}</span>
                    </td>
                    <td>
                        <div style="display:flex;gap:6px;justify-content:flex-end">
                            <form action="{{ route('taxistas.solicitudes.confirmar', $r) }}" method="POST">
                                @csrf
                                <button type="submit"
                                        style="padding:5px 12px;background:#3E7155;color:white;border:none;border-radius:6px;font-size:0.72rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif">
                                    Confirmar
                                </button>
                            </form>
                            <form action="{{ route('taxistas.solicitudes.cancelar', $r) }}" method="POST">
                                @csrf
                                <button type="submit"
                                        style="padding:5px 10px;background:none;border:1px solid #DDD0C0;border-radius:6px;font-size:0.72rem;color:#A6375A;cursor:pointer;font-family:'DM Sans',sans-serif">
                                    Cancelar
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    {{-- Recientes --}}
    @if($recientes->isNotEmpty())
    <div style="font-size:0.65rem;font-weight:700;text-transform:uppercase;letter-spacing:0.1em;color:#9B8C7A;margin-bottom:0.75rem">
        Historial reciente
    </div>
    <div class="g-card" style="overflow:hidden">
        <table class="g-table">
            <thead>
                <tr>
                    <th>Taxista</th>
                    <th>Habitación</th>
                    <th style="text-align:center">Huéspedes</th>
                    <th>Estado</th>
                    <th>Hora</th>
                </tr>
            </thead>
            <tbody>
                @foreach($recientes as $r)
                @php
                    $tipoLabels = [
                        'estandar'              => 'Estándar',
                        'doble_2_1'             => 'Doble 2×1',
                        'doble_2_2'             => 'Doble 2×2',
                        // Denominaciones anteriores: solo para datos históricos
                        'matrimonial_estandar'  => 'Matrimonial Estándar',
                        'matrimonial_superior'  => 'Matrimonial Superior',
                        'queen'                 => 'Queen',
                        'king'                  => 'King',
                        'doble'                 => 'Doble',
                    ];
                    $tipoLabel = $tipoLabels[$r->habitacion_tipo] ?? ucwords(str_replace('_', ' ', $r->habitacion_tipo));
                    $estadoBg    = $r->estado === 'confirmada' ? '#E8F5EE' : '#F5F5F5';
                    $estadoColor = $r->estado === 'confirmada' ? '#1a6b3a' : '#6B7280';
                    $estadoBorder= $r->estado === 'confirmada' ? '#a8d5bc' : '#D1D5DB';
                    $estadoLabel = $r->estado === 'confirmada' ? 'Confirmada' : 'Cancelada';
                @endphp
                <tr>
                    <td style="font-size:0.82rem;color:#4A3728;font-weight:600">{{ $r->taxista->nombre }}</td>
                    <td style="font-size:0.82rem;color:#4A3728">{{ $tipoLabel }}</td>
                    <td style="text-align:center;font-size:0.82rem;color:#4A3728">{{ $r->num_huespedes }}</td>
                    <td>
                        <span style="font-size:0.65rem;font-weight:700;padding:2px 8px;border-radius:999px;background:{{ $estadoBg }};color:{{ $estadoColor }};border:1px solid {{ $estadoBorder }}">
                            {{ $estadoLabel }}
                        </span>
                    </td>
                    <td style="font-size:0.75rem;color:#9B8C7A">{{ $r->created_at->format('d/m H:i') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

</x-app-layout>
