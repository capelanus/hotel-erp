<x-app-layout>
<x-slot name="header">RESEÑAS</x-slot>

<style>
    .res-table { width:100%; border-collapse:collapse; margin-top:1rem }
    .res-table th, .res-table td { text-align:left; padding:10px 14px; border-bottom:1px solid #E7E1D3 }
    .res-table th { font-size:.72rem; text-transform:uppercase; letter-spacing:.06em; color:#8A8270 }
    .res-btn {
        display:inline-flex; align-items:center; gap:6px; font-size:.78rem; font-weight:600;
        padding:6px 12px; border-radius:6px; border:1px solid #D8CFBA; background:#fff;
        color:#4A4433; cursor:pointer; text-decoration:none;
    }
    .res-btn:hover { background:#F5F1E6 }
    .res-btn--enviar { border-color:#2F7D52; color:#2F7D52 }
    .res-btn--enviar:hover { background:#E6F2EA }
    .res-sin-telefono { color:#B0A794; font-size:.78rem; font-style:italic }
    .res-status {
        background:#E6F2EA; color:#2F7D52; padding:10px 14px; border-radius:8px;
        font-size:.85rem; margin-bottom:1rem;
    }
    .res-empty { color:#8A8270; padding:2rem 0; text-align:center }
</style>

<div class="p-4">
    @if (session('status'))
    <p class="res-status">{{ session('status') }}</p>
    @endif

    <p style="color:#8A8270;margin-bottom:1rem">
        Huéspedes que hicieron checkout hace más de 24 horas y todavía no recibieron el pedido de reseña.
        Un clic abre WhatsApp con el mensaje listo — lo envías desde el número del hostal.
    </p>

    @if ($filas->isEmpty())
        <p class="res-empty">No hay reseñas pendientes por pedir ahora mismo.</p>
    @else
    <table class="res-table">
        <thead>
            <tr>
                <th>Huésped</th>
                <th>Habitación</th>
                <th>Checkout</th>
                <th></th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($filas as $f)
            <tr>
                <td>{{ $f['huesped'] }}</td>
                <td>{{ $f['habitacion'] ?? '—' }}</td>
                <td>{{ $f['checkout']->format('d/m/Y') }}</td>
                <td>
                    @if ($f['wa_link'])
                        <a href="{{ $f['wa_link'] }}" target="_blank" rel="noopener" class="res-btn res-btn--enviar">
                            Enviar por WhatsApp
                        </a>
                    @else
                        <span class="res-sin-telefono">Sin teléfono válido</span>
                    @endif
                </td>
                <td>
                    <form method="POST" action="{{ route('resenas.marcarEnviada', $f['id']) }}">
                        @csrf
                        <button type="submit" class="res-btn">Marcar como enviada</button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif
</div>
</x-app-layout>
