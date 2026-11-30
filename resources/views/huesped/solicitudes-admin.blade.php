<x-app-layout>

    <div style="margin-bottom:1.5rem;display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:0.75rem">
        <div>
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Solicitudes de huéspedes</h1>
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">Pedidos enviados desde el portal de las habitaciones.</p>
        </div>
        <div style="display:flex;gap:0.5rem;flex-wrap:wrap">
            @php $tabletToken = \App\Models\Empresa::find(Auth::user()->empresa_id)?->tablet_token; @endphp
            @if($tabletToken)
            <a href="{{ route('huesped.tablet', $tabletToken) }}" target="_blank"
               style="font-size:0.78rem;font-weight:700;color:#fff;text-decoration:none;padding:7px 14px;border:none;border-radius:7px;background:#1E1407;display:flex;align-items:center;gap:6px">
                <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="14" rx="2"/><path d="M8 21h8M12 18v3"/></svg>
                Abrir tablet
            </a>
            @endif
            <button onclick="toggleQR()"
                    style="font-size:0.78rem;font-weight:700;color:#4A3728;padding:7px 14px;border:1.5px solid #DDD0C0;border-radius:7px;background:#F5EFE6;display:flex;align-items:center;gap:6px;cursor:pointer;font-family:'DM Sans',sans-serif">
                <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h.01M14 18h.01M18 14h.01M18 18h.01M18 21h.01M21 18h.01M21 21h.01"/></svg>
                QR huéspedes
            </button>
            <a href="{{ route('huesped.qrSheet') }}" target="_blank"
               style="font-size:0.78rem;font-weight:700;color:#4A3728;text-decoration:none;padding:7px 14px;border:1.5px solid #DDD0C0;border-radius:7px;background:#F5EFE6;display:flex;align-items:center;gap:6px">
                <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5zm-3 0h.008v.008H15V10.5z"/></svg>
                Imprimir
            </a>
        </div>
    </div>

    {{-- Panel QR inline --}}
    <div id="panel-qr" style="display:none;margin-bottom:1.5rem">
        <div class="g-card" style="padding:1.5rem">
            <div style="display:flex;align-items:flex-start;gap:2rem;flex-wrap:wrap">
                <div style="text-align:center">
                    <div id="qrcode-huesped" style="display:inline-block;padding:12px;background:white;border:1.5px solid #DDD0C0;border-radius:10px"></div>
                    <div style="margin-top:0.5rem;font-size:0.68rem;color:#9B8C7A">Portal huéspedes</div>
                </div>
                <div style="flex:1;min-width:220px">
                    <div style="font-size:0.65rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.07em;margin-bottom:0.5rem">Enlace del portal</div>
                    <div style="font-size:0.75rem;color:#4A3728;word-break:break-all;background:#F5EFE6;padding:8px 10px;border-radius:6px;font-family:monospace;margin-bottom:0.75rem" id="url-huesped"></div>
                    <div style="display:flex;gap:0.5rem;flex-wrap:wrap">
                        <button onclick="copiarUrlHuesped()"
                                style="padding:7px 14px;background:#3E7155;color:white;border:none;border-radius:7px;font-size:0.78rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif">
                            Copiar enlace
                        </button>
                        <a href="{{ route('huesped.qrSheet') }}" target="_blank"
                           style="padding:7px 14px;border:1.5px solid #DDD0C0;border-radius:7px;font-size:0.78rem;font-weight:700;color:#4A3728;text-decoration:none;display:inline-flex;align-items:center;gap:4px">
                            Imprimir QR
                            <svg width="11" height="11" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6M15 3h6m0 0v6m0-6L10 14"/></svg>
                        </a>
                    </div>
                    <p style="margin-top:1rem;font-size:0.72rem;color:#9B8C7A;line-height:1.5">
                        Un único QR para todo el hotel. El huésped escanea, ingresa su DNI y accede a los servicios mientras esté hospedado.
                    </p>
                    <hr style="border:none;border-top:1.5px solid #EDE3D4;margin:1rem 0">
                    <div style="font-size:0.65rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.07em;margin-bottom:0.5rem">PIN de tablet</div>
                    <form action="{{ route('huesped.tabletPin') }}" method="POST" style="display:flex;gap:8px;align-items:center">
                        @csrf
                        <input type="tel" name="pin" maxlength="4" inputmode="numeric" placeholder="4 dígitos"
                               style="width:100px;padding:8px 10px;border:1.5px solid #DDD0C0;border-radius:7px;font-size:1rem;font-family:'DM Sans',sans-serif;color:#1E1407;background:#fff;letter-spacing:0.2em;text-align:center">
                        <button type="submit" style="padding:8px 14px;background:#1E1407;color:white;border:none;border-radius:7px;font-size:0.78rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif">
                            Cambiar PIN
                        </button>
                    </form>
                    @php $pinActual = \App\Models\Empresa::find(Auth::user()->empresa_id)?->tablet_pin; @endphp
                    <div style="font-size:0.68rem;color:#9B8C7A;margin-top:6px">PIN actual: <strong style="color:#4A3728;font-family:monospace;letter-spacing:0.15em">{{ $pinActual }}</strong></div>
                </div>
            </div>
        </div>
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
            Sin solicitudes pendientes.
        </div>
    @else
    <div class="g-card" style="overflow:hidden;margin-bottom:1.5rem">
        <table class="g-table">
            <thead>
                <tr>
                    <th>Habitación</th>
                    <th>Huésped</th>
                    <th>Servicio</th>
                    <th>Detalle</th>
                    <th>Hora</th>
                    <th style="width:100px"></th>
                </tr>
            </thead>
            <tbody>
                @foreach($pendientes as $s)
                @php
                    $t = $tipos[$s->tipo] ?? ['label' => $s->tipo, 'color' => '#F5F5F5', 'color_icon' => '#6B7280'];
                    $esperaMin = $s->created_at->diffInMinutes(now());
                @endphp
                <tr>
                    <td>
                        <span style="font-size:1.1rem;font-family:'Cormorant Garamond',serif;font-weight:700;color:#1E1407">{{ $s->habitacion->numero }}</span>
                    </td>
                    <td style="font-size:0.82rem;color:#4A3728">{{ $s->estancia->cliente->nombre ?? '—' }}</td>
                    <td>
                        <span style="font-size:0.72rem;font-weight:700;padding:2px 9px;border-radius:999px;background:{{ $t['color'] }};color:{{ $t['color_icon'] }};border:1px solid {{ $t['color'] }}">
                            {{ $t['label'] }}
                        </span>
                    </td>
                    <td style="font-size:0.78rem;color:#4A3728;max-width:160px">{{ $s->descripcion ?: '—' }}</td>
                    <td>
                        <div style="font-size:0.75rem;color:#4A3728;font-weight:600">{{ $s->created_at->format('H:i') }}</div>
                        <div style="font-size:0.65rem;color:{{ $esperaMin > 10 ? '#A6375A' : '#9B8C7A' }}">
                            hace {{ $esperaMin }}min
                        </div>
                    </td>
                    <td>
                        <form action="{{ route('huesped.atender', $s) }}" method="POST">
                            @csrf
                            <button type="submit"
                                    style="padding:5px 12px;background:#3E7155;color:white;border:none;border-radius:6px;font-size:0.72rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif">
                                Atendido
                            </button>
                        </form>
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
        Atendidas hoy
    </div>
    <div class="g-card" style="overflow:hidden">
        <table class="g-table">
            <thead>
                <tr>
                    <th>Habitación</th>
                    <th>Servicio</th>
                    <th>Detalle</th>
                    <th>Solicitado</th>
                    <th>Atendido</th>
                </tr>
            </thead>
            <tbody>
                @foreach($recientes as $s)
                @php $t = $tipos[$s->tipo] ?? ['label' => $s->tipo, 'color' => '#E8F5EE', 'color_icon' => '#1a6b3a']; @endphp
                <tr>
                    <td style="font-weight:700;font-size:0.9rem;color:#1E1407">{{ $s->habitacion->numero }}</td>
                    <td>
                        <span style="font-size:0.68rem;font-weight:700;padding:2px 8px;border-radius:999px;background:{{ $t['color'] }};color:{{ $t['color_icon'] }}">
                            {{ $t['label'] }}
                        </span>
                    </td>
                    <td style="font-size:0.78rem;color:#9B8C7A">{{ $s->descripcion ?: '—' }}</td>
                    <td style="font-size:0.75rem;color:#9B8C7A">{{ $s->created_at->format('H:i') }}</td>
                    <td style="font-size:0.75rem;color:#3E7155;font-weight:600">{{ $s->atendida_at ? $s->atendida_at->format('H:i') : '—' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    {{-- Auto-refresh cada 30 seg --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        setTimeout(() => location.reload(), 30000);

        const URL_HUESPED = '{{ route('huesped.loginForm', Auth::user()->empresa_id) }}';
        let qrHuespedGenerado = false;

        function toggleQR() {
            const panel = document.getElementById('panel-qr');
            const visible = panel.style.display !== 'none';
            panel.style.display = visible ? 'none' : 'block';
            if (!visible && !qrHuespedGenerado) {
                document.getElementById('url-huesped').textContent = URL_HUESPED;
                new QRCode(document.getElementById('qrcode-huesped'), {
                    text: URL_HUESPED,
                    width: 160, height: 160,
                    colorDark: '#1E1407', colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.M,
                });
                qrHuespedGenerado = true;
            }
        }

        function copiarUrlHuesped() {
            navigator.clipboard.writeText(URL_HUESPED).then(() => {
                const btn = event.target;
                const orig = btn.textContent;
                btn.textContent = '¡Copiado!';
                btn.style.background = '#1e5c38';
                setTimeout(() => { btn.textContent = orig; btn.style.background = '#3E7155'; }, 2000);
            });
        }
    </script>

</x-app-layout>
