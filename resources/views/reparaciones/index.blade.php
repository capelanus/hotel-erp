<x-app-layout>

    {{-- Header --}}
    <div style="margin-bottom:1.5rem">
        <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Reparaciones</h1>
        <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">
            Reporta y resuelve desperfectos de las habitaciones · {{ $pendientes->count() }} {{ $pendientes->count() === 1 ? 'pendiente' : 'pendientes' }}
        </p>
    </div>

    @if(session('success'))
        <div class="flash-success" style="margin-bottom:1rem">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="flash-error" style="margin-bottom:1rem">
            @foreach($errors->all() as $e)<div style="font-size:0.82rem">{{ $e }}</div>@endforeach
        </div>
    @endif

    {{-- Formulario de nueva reparación --}}
    <div class="g-card" style="padding:1.25rem;margin-bottom:1.75rem">
        <div style="font-size:0.65rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.07em;margin-bottom:0.875rem">Reportar nuevo desperfecto</div>
        <form action="{{ route('reparaciones.store') }}" method="POST">
            @csrf
            <div style="display:grid;grid-template-columns:160px 130px 1fr auto;gap:0.75rem;align-items:end">
                <div>
                    <label style="display:block;font-size:0.68rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:4px">Habitación</label>
                    <select name="habitacion_id"
                            style="width:100%;padding:8px 10px;border:1.5px solid #DDD0C0;border-radius:7px;background:#fff;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407">
                        <option value="">— General —</option>
                        @foreach($habitaciones as $h)
                            <option value="{{ $h->id }}">Hab. {{ $h->numero }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="display:block;font-size:0.68rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:4px">Prioridad <span style="color:#A6375A">*</span></label>
                    <select name="prioridad" required
                            style="width:100%;padding:8px 10px;border:1.5px solid #DDD0C0;border-radius:7px;background:#fff;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407">
                        @foreach(\App\Models\Reparacion::$prioridades as $val => $cfg)
                            <option value="{{ $val }}" @selected($val === 'media')>{{ $cfg['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="display:block;font-size:0.68rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:4px">Descripción <span style="color:#A6375A">*</span></label>
                    <input type="text" name="descripcion" required maxlength="500" placeholder="Ej: caño del baño gotea, foco quemado…"
                           style="width:100%;padding:8px 10px;border:1.5px solid #DDD0C0;border-radius:7px;background:#fff;font-size:0.82rem;font-family:'DM Sans',sans-serif;color:#1E1407;box-sizing:border-box">
                </div>
                <button type="submit"
                        style="padding:9px 22px;font-size:0.82rem;font-weight:700;background:#3E7155;color:#fff;border:none;border-radius:7px;cursor:pointer;font-family:'DM Sans',sans-serif;white-space:nowrap"
                        onmouseover="this.style.background='#2e5540'" onmouseout="this.style.background='#3E7155'">
                    Reportar
                </button>
            </div>
        </form>
    </div>

    {{-- Pendientes — header con orden + imprimir --}}
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:0.75rem;gap:0.75rem;flex-wrap:wrap">
        <h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.2rem;font-weight:600;color:#1E1407;margin:0">
            Pendientes <span style="font-size:0.82rem;font-weight:400;color:#9B8C7A">({{ $pendientes->count() }})</span>
        </h2>
        <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap">
            <span style="font-size:0.65rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.06em">Ordenar:</span>
            <a href="?orden=prioridad"
               style="font-size:0.72rem;font-weight:700;padding:5px 12px;border-radius:999px;text-decoration:none;border:1.5px solid {{ $orden === 'prioridad' ? '#6F7D5C' : '#DDD0C0' }};background:{{ $orden === 'prioridad' ? '#6F7D5C' : '#fff' }};color:{{ $orden === 'prioridad' ? '#fff' : '#4A3728' }}">
                Prioridad
            </a>
            <a href="?orden=habitacion"
               style="font-size:0.72rem;font-weight:700;padding:5px 12px;border-radius:999px;text-decoration:none;border:1.5px solid {{ $orden === 'habitacion' ? '#6F7D5C' : '#DDD0C0' }};background:{{ $orden === 'habitacion' ? '#6F7D5C' : '#fff' }};color:{{ $orden === 'habitacion' ? '#fff' : '#4A3728' }}">
                Nº Habitación
            </a>
            @if($pendientes->isNotEmpty())
            <a href="{{ route('reparaciones.imprimir') }}" target="_blank"
               style="display:inline-flex;align-items:center;gap:5px;font-size:0.72rem;font-weight:700;padding:5px 12px;border-radius:999px;text-decoration:none;border:1.5px solid #DDD0C0;background:#fff;color:#4A3728"
               onmouseover="this.style.background='#F5EFE6'" onmouseout="this.style.background='#fff'">
                <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z"/>
                </svg>
                Imprimir pendientes
            </a>
            @endif
        </div>
    </div>
    @if($pendientes->isEmpty())
        <div class="g-card" style="padding:1.5rem;text-align:center;margin-bottom:2rem">
            <p style="font-size:0.82rem;color:#9B8C7A;font-style:italic">Sin reparaciones pendientes. 🎉</p>
        </div>
    @else
        <div style="display:flex;flex-direction:column;gap:0.625rem;margin-bottom:2rem">
            @foreach($pendientes as $r)
                @php $p = \App\Models\Reparacion::$prioridades[$r->prioridad] ?? \App\Models\Reparacion::$prioridades['media']; @endphp
                <div class="g-card" style="padding:1rem 1.25rem;border-left:4px solid {{ $p['color'] }}">
                    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:1rem">
                        <div style="flex:1">
                            <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;flex-wrap:wrap">
                                <span style="font-family:'Cormorant Garamond',serif;font-size:1.1rem;font-weight:700;color:#1E1407">
                                    {{ $r->habitacion ? 'Hab. '.$r->habitacion->numero : 'General' }}
                                </span>
                                <span style="font-size:0.65rem;font-weight:700;padding:2px 8px;border-radius:999px;background:{{ $p['bg'] }};color:{{ $p['color'] }};text-transform:uppercase">{{ $p['label'] }}</span>
                                <span style="font-size:0.72rem;color:#9B8C7A">· Reportado por {{ $r->reportadoPor?->nombre ?? '—' }} · {{ $r->created_at->diffForHumans() }}</span>
                            </div>
                            <p style="font-size:0.88rem;color:#4A3728;line-height:1.4;margin:0">{{ $r->descripcion }}</p>
                        </div>
                        <div style="display:flex;gap:6px;flex-shrink:0">
                            <form action="{{ route('reparaciones.resolver', $r) }}" method="POST"
                                  onsubmit="const n=prompt('Notas de la resolución (opcional):'); if(n===null) return false; this.querySelector('[name=notas_resolucion]').value=n; return true;">
                                @csrf @method('PATCH')
                                <input type="hidden" name="notas_resolucion" value="">
                                <button type="submit"
                                        style="padding:7px 14px;background:#3E7155;color:#fff;border:none;border-radius:7px;font-size:0.78rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif"
                                        onmouseover="this.style.background='#2e5540'" onmouseout="this.style.background='#3E7155'">
                                    ✓ Resuelta
                                </button>
                            </form>
                            @if(Auth::user()->rol === 'admin' || $r->reportado_por_id === Auth::id())
                            <form action="{{ route('reparaciones.destroy', $r) }}" method="POST" onsubmit="return confirm('¿Eliminar este reporte?')">
                                @csrf @method('DELETE')
                                <button type="submit"
                                        style="padding:7px 10px;background:none;border:1.5px solid #DDD0C0;color:#A6375A;border-radius:7px;font-size:0.78rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif">×</button>
                            </form>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Resueltas (últimas 30) --}}
    @if($resueltas->isNotEmpty())
    <h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.2rem;font-weight:600;color:#1E1407;margin-bottom:0.75rem">
        Resueltas recientes <span style="font-size:0.82rem;font-weight:400;color:#9B8C7A">({{ $resueltas->count() }})</span>
    </h2>
    <div class="g-card" style="overflow:hidden">
        <table class="g-table">
            <thead><tr>
                <th>Hab.</th><th>Descripción</th><th>Reportado por</th><th>Resuelto por</th><th>Cuándo</th><th style="width:40px"></th>
            </tr></thead>
            <tbody>
                @foreach($resueltas as $r)
                <tr>
                    <td style="font-family:'Cormorant Garamond',serif;font-size:1rem;font-weight:700;color:#1E1407">
                        {{ $r->habitacion ? $r->habitacion->numero : '—' }}
                    </td>
                    <td style="font-size:0.82rem;color:#4A3728">
                        {{ $r->descripcion }}
                        @if($r->notas_resolucion)
                            <div style="font-size:0.72rem;color:#9B8C7A;margin-top:2px;font-style:italic">→ {{ $r->notas_resolucion }}</div>
                        @endif
                    </td>
                    <td style="font-size:0.78rem;color:#4A3728">{{ $r->reportadoPor?->nombre ?? '—' }}</td>
                    <td style="font-size:0.78rem;color:#4A3728">{{ $r->resueltoPor?->nombre ?? '—' }}</td>
                    <td style="font-size:0.75rem;color:#9B8C7A">{{ $r->resuelto_at?->format('d/m H:i') }}</td>
                    <td>
                        <form action="{{ route('reparaciones.reabrir', $r) }}" method="POST" onsubmit="return confirm('¿Reabrir esta reparación?')">
                            @csrf @method('PATCH')
                            <button type="submit" title="Reabrir"
                                    style="background:none;border:none;color:#9B8C7A;cursor:pointer;font-size:0.88rem;padding:3px 6px"
                                    onmouseover="this.style.color='#B8935A'" onmouseout="this.style.color='#9B8C7A'">↺</button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

</x-app-layout>
