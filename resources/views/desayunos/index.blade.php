<x-app-layout>

<div style="max-width:860px">

    <div style="margin-bottom:1.5rem">
        <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Desayunos</h1>
        <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">
            Día hotelero {{ $diaInicio->format('d/m/Y') }} · Servicio 7:00 – 10:00 am
        </p>
    </div>

    {{-- Métricas rápidas --}}
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:1.5rem">
        <div style="background:#fff;border:1.5px solid #DDD0C0;border-radius:10px;padding:16px 18px">
            <div style="font-size:0.65rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:4px">Huéspedes</div>
            <div style="font-size:2rem;font-weight:700;color:#1E1407;font-family:'Cormorant Garamond',serif">{{ $todas->count() }}</div>
        </div>
        <div style="background:#fff;border:1.5px solid #DDD0C0;border-radius:10px;padding:16px 18px">
            <div style="font-size:0.65rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:4px">Total desayunos</div>
            <div style="font-size:2rem;font-weight:700;color:#3E7155;font-family:'Cormorant Garamond',serif">{{ $totalDesayunos }}</div>
        </div>
        <div style="background:#FEF9EC;border:1.5px solid #E8D5A0;border-radius:10px;padding:16px 18px">
            <div style="font-size:0.65rem;font-weight:700;color:#A07820;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:4px">Agrandados <span style="font-weight:400;text-transform:none">(+S/. 10)</span></div>
            <div style="font-size:2rem;font-weight:700;color:#A07820;font-family:'Cormorant Garamond',serif">{{ $totalAgrandados }}</div>
        </div>
    </div>

    @if($todas->isEmpty())
        <div style="background:#fff;border:1.5px solid #DDD0C0;border-radius:12px;padding:2.5rem;text-align:center;color:#9B8C7A">
            <div style="font-size:2rem;margin-bottom:8px">☕</div>
            <div style="font-size:0.9rem">Sin desayunos registrados para hoy</div>
        </div>
    @else

    {{-- Lista por hora --}}
    @foreach($porHora as $hora => $grupo)
    <div style="margin-bottom:1.25rem">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px">
            <span style="font-size:0.72rem;font-weight:700;color:#A07820;background:#FEF4CC;border:1px solid #E8D5A0;border-radius:999px;padding:3px 12px">
                ☕ {{ \Carbon\Carbon::parse('2000-01-01 '.$hora)->format('g:i a') }}
            </span>
            <div style="flex:1;height:1px;background:#EDE3D4"></div>
            <span style="font-size:0.72rem;color:#9B8C7A">{{ $grupo->sum('desayuno_cantidad') }} desayuno(s)</span>
        </div>

        <div style="background:#fff;border:1.5px solid #DDD0C0;border-radius:10px;overflow:hidden">
            @foreach($grupo as $e)
            <div style="display:flex;align-items:center;gap:12px;padding:12px 16px;{{ !$loop->last ? 'border-bottom:1px solid #F0EBE3' : '' }};{{ $e->estado==='finalizada' ? 'opacity:0.6' : '' }}">

                {{-- Habitación --}}
                <div style="width:44px;height:44px;background:#F5EFE6;border-radius:8px;display:flex;flex-direction:column;align-items:center;justify-content:center;flex-shrink:0">
                    <div style="font-size:0.55rem;font-weight:700;color:#9B8C7A;text-transform:uppercase">Hab</div>
                    <div style="font-size:1rem;font-weight:700;color:#1E1407;font-family:'Cormorant Garamond',serif">{{ $e->habitacion?->numero ?? '?' }}</div>
                </div>

                {{-- Info huésped --}}
                <div style="flex:1;min-width:0">
                    <div style="font-size:0.88rem;font-weight:600;color:#1E1407;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                        {{ $e->cliente?->nombre ?? '—' }}
                    </div>
                    <div style="font-size:0.72rem;color:#9B8C7A;margin-top:2px">
                        checkout: {{ \Carbon\Carbon::parse($e->checkout_fecha)->format('d/m') }} · {{ $e->checkout_hora }}
                        @if($e->estado === 'finalizada')
                            <span style="color:#A6375A;font-weight:700"> · Ya hizo check-out</span>
                        @endif
                    </div>
                </div>

                {{-- Desayunos qty --}}
                <div style="text-align:center;flex-shrink:0">
                    <div style="font-size:1.5rem;font-weight:700;color:#3E7155;font-family:'Cormorant Garamond',serif">{{ $e->desayuno_cantidad }}</div>
                    <div style="font-size:0.6rem;font-weight:700;color:#9B8C7A;text-transform:uppercase">desayuno{{ $e->desayuno_cantidad > 1 ? 's' : '' }}</div>
                </div>

                {{-- Agrandado --}}
                @if($e->desayuno_agrandado > 0)
                <div style="background:#FEF4CC;border:1px solid #E8D5A0;border-radius:8px;padding:6px 12px;text-align:center;flex-shrink:0">
                    <div style="font-size:1.1rem;font-weight:700;color:#A07820;font-family:'Cormorant Garamond',serif">{{ $e->desayuno_agrandado }}</div>
                    <div style="font-size:0.6rem;font-weight:700;color:#A07820;text-transform:uppercase">agrand.</div>
                    <div style="font-size:0.62rem;color:#7a5800">+S/. {{ $e->desayuno_agrandado * 10 }}</div>
                </div>
                @endif

            </div>
            @endforeach
        </div>
    </div>
    @endforeach

    @endif

</div>

</x-app-layout>
