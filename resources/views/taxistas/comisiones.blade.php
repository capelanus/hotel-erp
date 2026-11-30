<x-app-layout>

    <div style="margin-bottom:1.5rem">
        <a href="{{ route('taxistas.index') }}" style="font-size:0.78rem;color:#9B8C7A;text-decoration:none">← Registro de taxistas</a>
        <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15;margin-top:0.25rem">
            Comisiones — {{ $taxista->nombre }}
        </h1>
        <div style="display:flex;flex-wrap:wrap;gap:1rem;margin-top:0.5rem">
            @if($taxista->placa)
            <span style="font-size:0.75rem;font-weight:700;padding:3px 10px;border-radius:999px;background:#fef4cc;color:#7a5800;border:1px solid #e8d580">🚕 {{ $taxista->placa }}</span>
            @endif
            @if($taxista->dni)
            <span style="font-size:0.75rem;color:#9B8C7A">DNI: {{ $taxista->dni }}</span>
            @endif
            @if($taxista->whatsapp)
            <span style="font-size:0.75rem;color:#9B8C7A">📱 {{ $taxista->whatsapp }}</span>
            @endif
            @if($taxista->yape)
            <span style="font-size:0.75rem;color:#9B8C7A">Yape: {{ $taxista->yape }}</span>
            @endif
        </div>
    </div>

    {{-- KPI total --}}
    <div style="display:flex;gap:1rem;margin-bottom:1.5rem;flex-wrap:wrap">
        <div class="g-card" style="padding:1rem 1.5rem;display:flex;flex-direction:column;gap:2px">
            <span style="font-size:0.65rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.07em">Total comisiones pagadas</span>
            <span style="font-size:2rem;font-weight:700;color:#8c2240">S/. {{ number_format($total, 2) }}</span>
            <span style="font-size:0.75rem;color:#9B8C7A">{{ $comisiones->count() }} registro(s)</span>
        </div>
    </div>

    @if($comisiones->isEmpty())
        <p style="font-size:0.82rem;color:#9B8C7A;font-style:italic">Sin comisiones registradas para este taxista.</p>
    @else
    <div class="g-card" style="overflow:hidden">
        <table class="g-table">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Hora</th>
                    <th>Recepcionista</th>
                    <th>Descripción</th>
                    <th>Pagada en</th>
                    <th style="text-align:right">Monto</th>
                </tr>
            </thead>
            <tbody>
                @foreach($comisiones as $c)
                <tr>
                    <td style="color:#9B8C7A;font-size:0.82rem">{{ $c->created_at->format('d/m/Y') }}</td>
                    <td style="color:#9B8C7A;font-size:0.78rem">{{ $c->created_at->format('H:i') }}</td>
                    <td style="font-weight:600">{{ $c->usuario?->nombre ?? '—' }}</td>
                    <td style="color:#4A3728;font-size:0.82rem">{{ $c->descripcion ?: '—' }}</td>
                    <td style="font-size:0.8rem;font-weight:600;color:{{ $c->esEfectivo() ? '#4A3728' : '#2D5F8A' }}">{{ $c->metodoLabel() }}</td>
                    <td style="text-align:right;font-weight:700;color:#8c2240">S/. {{ number_format($c->monto, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background:#FFF2CC">
                    <td colspan="5" style="font-weight:700;font-size:0.82rem">TOTAL</td>
                    <td style="text-align:right;font-weight:700;color:#8c2240">S/. {{ number_format($total, 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
    @endif

</x-app-layout>