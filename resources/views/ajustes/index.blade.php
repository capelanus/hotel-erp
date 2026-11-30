<x-app-layout>
<x-slot name="header">Ajustes</x-slot>

@php
    $grupos = [
        'Datos de cobro' => [
            'ayuda'  => 'Se insertan en la plantilla «Pedir adelanto» que se envía por WhatsApp.',
            'campos' => ['yape_numero', 'yape_titular', 'banco_nombre', 'banco_cuenta', 'banco_cci', 'banco_titular'],
        ],
        'Reservas' => [
            'ayuda'  => 'Si lo dejas vacío se usa el valor por defecto del sistema.',
            'campos' => ['no_show_horas', 'adelanto_limite_horas'],
        ],
        'Datos del hostel (voucher)' => [
            'ayuda'  => 'Salen impresos en el voucher que se le envía al huésped. '
                      . 'Para los mapas, abre el hostel en Google Maps, usa «Compartir» y pega aquí ese enlace: '
                      . 'apunta al punto exacto. Si lo dejas vacío, el voucher arma una búsqueda por dirección.',
            'campos' => ['hotel_direccion', 'hotel_referencia', 'hotel_telefono', 'hotel_maps_url', 'hotel_waze_url', 'hotel_checkin', 'hotel_checkout'],
        ],
    ];
    $estadoColor = ['enviado' => '#3E7155', 'pendiente' => '#7a5800', 'fallido' => '#8c2240'];
@endphp

<style>
.aj-card { background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.875rem;padding:1.25rem;margin-bottom:1.25rem }
.aj-titulo { font-size:0.72rem;font-weight:700;color:#9B8C7A;text-transform:uppercase;letter-spacing:0.1em;margin-bottom:4px }
.aj-ayuda { font-size:0.75rem;color:#9B8C7A;margin-bottom:1rem;line-height:1.5 }
.aj-input { width:100%;border:1.5px solid #DDD0C0;border-radius:8px;padding:9px 11px;font-size:0.88rem;color:#1E1407;background:#fff;font-family:'DM Sans',sans-serif;box-sizing:border-box }
.aj-input:focus { outline:none;border-color:#B8935A }
.aj-btn { padding:9px 16px;border:none;border-radius:7px;font-size:0.82rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif }
.aj-btn-soft { background:#EDE3D4;color:#4A3728;border:1.5px solid #DDD0C0 }
.aj-btn-soft:hover { background:#DDD0C0 }
.aj-mono { font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:0.78rem;word-break:break-all }
.aj-tabla { width:100%;border-collapse:collapse;margin-top:0.75rem;font-size:0.78rem }
.aj-tabla th { text-align:left;font-size:0.68rem;text-transform:uppercase;letter-spacing:.06em;color:#9B8C7A;padding:6px 8px;border-bottom:1px solid #EDE3D4 }
.aj-tabla td { padding:6px 8px;border-bottom:1px solid #F0EAE0;vertical-align:top }
.aj-chip { font-size:0.65rem;font-weight:700;padding:2px 8px;border-radius:999px;white-space:nowrap }
</style>

<div style="max-width:720px">
    <div style="margin-bottom:1.5rem">
        <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Ajustes del hotel</h1>
        <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">Datos que cambian sin tocar el código</p>
    </div>

    @if(session('success'))
        <div class="flash-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div style="background:#fce4ec;border:1px solid #f0b3c7;color:#8c2240;padding:0.75rem 1rem;border-radius:8px;margin-bottom:1rem;font-size:0.875rem">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div style="background:#fce4ec;border:1px solid #f0b3c7;color:#8c2240;padding:0.75rem 1rem;border-radius:8px;margin-bottom:1rem;font-size:0.875rem">
            @foreach($errors->all() as $e) <div>• {{ $e }}</div> @endforeach
        </div>
    @endif

    @if($tokenNuevo)
        <div style="background:#FEF9EC;border:1.5px solid #E8D5A0;border-radius:10px;padding:1rem;margin-bottom:1.25rem">
            <div style="font-weight:700;color:#7a5800;font-size:0.88rem;margin-bottom:6px">Copia este token ahora: no se vuelve a mostrar</div>
            <div class="aj-mono" style="background:#fff;border:1px solid #E8D5A0;border-radius:6px;padding:8px 10px" id="tok-nuevo">{{ $tokenNuevo }}</div>
            <button type="button" class="aj-btn aj-btn-soft" style="margin-top:8px"
                    onclick="navigator.clipboard.writeText(document.getElementById('tok-nuevo').textContent.trim()).then(() => { this.textContent='✓ Copiado'; })">
                Copiar token
            </button>
        </div>
    @endif

    {{-- Datos generales --}}
    <form method="POST" action="{{ route('ajustes.update') }}">
        @csrf

        @foreach($grupos as $titulo => $grupo)
        <div class="aj-card">
            <div class="aj-titulo">{{ $titulo }}</div>
            <p class="aj-ayuda">{{ $grupo['ayuda'] }}</p>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.875rem">
                @foreach($grupo['campos'] as $clave)
                @php $campo = $campos[$clave]; @endphp
                <div style="display:flex;flex-direction:column;gap:5px">
                    <label style="font-size:0.7rem;font-weight:700;color:#4A3728">{{ $campo['label'] }}</label>
                    <input type="{{ $campo['tipo'] === 'numero' ? 'number' : 'text' }}"
                           name="{{ $clave }}"
                           value="{{ old($clave, $valores[$clave] ?? '') }}"
                           @if($campo['tipo'] === 'numero') min="0" placeholder="por defecto: {{ $defaults[$clave] ?? '—' }}" @endif
                           class="aj-input">
                </div>
                @endforeach
            </div>
        </div>
        @endforeach

        {{-- Automatizaciones --}}
        <div class="aj-card">
            <div class="aj-titulo">Automatizaciones (n8n)</div>
            <p class="aj-ayuda">
                El ERP avisa a n8n cada vez que pasa algo con una reserva. Pega aquí la URL del
                <em>Webhook node</em> de tu flujo. Cada envío va firmado: valida la cabecera
                <span class="aj-mono">X-Llama-Signature</span> con el secreto de abajo.
                Los detalles y ejemplos están en <span class="aj-mono">docs/webhooks.md</span> del repositorio.
            </p>
            <div style="display:flex;flex-direction:column;gap:5px">
                <label style="font-size:0.7rem;font-weight:700;color:#4A3728">{{ $campos['webhook_url']['label'] }}</label>
                <input type="url" name="webhook_url" value="{{ old('webhook_url', $valores['webhook_url'] ?? '') }}"
                       class="aj-input" placeholder="https://n8n.tu-servidor.com/webhook/hostal">
            </div>
            <p class="aj-ayuda" style="margin:0.625rem 0 0">
                Eventos que se envían:
                @foreach($eventos as $clave => $label)<span class="aj-mono">{{ $clave }}</span>{{ !$loop->last ? ' · ' : '' }}@endforeach
            </p>
        </div>

        <div style="display:flex;gap:0.75rem;margin-bottom:1.75rem">
            <a href="{{ route('dashboard') }}"
               style="flex:1;text-align:center;background:#F5EFE6;color:#4A3728;font-size:0.875rem;font-weight:600;padding:13px;border-radius:8px;text-decoration:none;border:1.5px solid #DDD0C0;font-family:'DM Sans',sans-serif">
                Volver
            </a>
            <button type="submit" class="aj-btn" style="flex:2;background:#3E7155;color:#fff;font-size:0.9rem;padding:13px">
                Guardar ajustes
            </button>
        </div>
    </form>

    {{-- Secreto y prueba del webhook --}}
    <div class="aj-card">
        <div class="aj-titulo">Firma del webhook</div>
        @if($webhookSecreto)
            <p class="aj-ayuda">Este es el secreto con el que se firma cada envío. Cópialo en n8n.</p>
            <div class="aj-mono" style="background:#fff;border:1.5px solid #DDD0C0;border-radius:6px;padding:8px 10px" id="wh-secreto">{{ $webhookSecreto }}</div>
        @else
            <p class="aj-ayuda">Todavía no hay secreto: genéralo para poder firmar los envíos.</p>
        @endif

        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;margin-top:0.75rem">
            @if($webhookSecreto)
            <button type="button" class="aj-btn aj-btn-soft"
                    onclick="navigator.clipboard.writeText(document.getElementById('wh-secreto').textContent.trim()).then(() => { this.textContent='✓ Copiado'; setTimeout(() => this.textContent='Copiar secreto', 1800); })">
                Copiar secreto
            </button>
            @endif
            <form method="POST" action="{{ route('ajustes.webhook.secreto') }}" style="margin:0"
                  onsubmit="return confirm('n8n dejará de validar las firmas hasta que pegues el secreto nuevo. ¿Continuar?')">
                @csrf
                <button type="submit" class="aj-btn aj-btn-soft">{{ $webhookSecreto ? 'Regenerar secreto' : 'Generar secreto' }}</button>
            </form>
            <form method="POST" action="{{ route('ajustes.webhook.probar') }}" style="margin:0">
                @csrf
                <button type="submit" class="aj-btn" style="background:#2D5F8A;color:#fff" {{ $webhookActivo ? '' : 'disabled' }}>
                    Enviar evento de prueba
                </button>
            </form>
        </div>

        @if(! $webhookActivo)
            <p class="aj-ayuda" style="margin:0.75rem 0 0;color:#8c2240">
                Los webhooks están apagados: hace falta la URL (arriba, y guardar) y el secreto.
            </p>
        @endif

        @if($entregas->isNotEmpty())
        <div style="margin-top:1.25rem">
            <div class="aj-titulo" style="margin-bottom:0">Últimos envíos</div>
            <table class="aj-tabla">
                <thead>
                    <tr><th>Evento</th><th>Estado</th><th>Cuándo</th><th>Detalle</th></tr>
                </thead>
                <tbody>
                    @foreach($entregas as $e)
                    <tr>
                        <td class="aj-mono">{{ $e->evento }}</td>
                        <td>
                            <span class="aj-chip" style="background:{{ $estadoColor[$e->estado] }}18;color:{{ $estadoColor[$e->estado] }}">{{ $e->estado }}</span>
                        </td>
                        <td style="color:#9B8C7A;white-space:nowrap">{{ ($e->enviado_at ?? $e->created_at)->diffForHumans() }}</td>
                        <td style="color:#9B8C7A">
                            @if($e->estado === 'enviado')
                                HTTP {{ $e->respuesta_http }}
                            @else
                                intento {{ $e->intentos }}{{ $e->ultimo_error ? ' · ' . \Illuminate\Support\Str::limit($e->ultimo_error, 60) : '' }}
                                @if($e->estado === 'pendiente' && $e->proximo_intento_at)
                                    <br>reintenta {{ $e->proximo_intento_at->diffForHumans() }}
                                @endif
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>

    {{-- WhatsApp: avisos a limpieza por la Cloud API de Meta --}}
    <div class="aj-card" id="whatsapp">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap">
            <div class="aj-titulo" style="margin:0">WhatsApp · avisos a limpieza</div>
            <span class="aj-chip" style="background:{{ $wa['activo'] ? '#d6f0e2' : '#EDE3D4' }};color:{{ $wa['activo'] ? '#1e5c38' : '#4A3728' }}">
                {{ $wa['activo'] ? 'Activo' : ($wa['encendido'] ? 'Falta configurar' : 'Apagado') }}
            </span>
        </div>
        <p class="aj-ayuda" style="margin-top:6px">
            Cuando una habitación pasa a limpieza (check-out o cambio de habitación) se manda un WhatsApp a cada número de abajo,
            con la Cloud API oficial de Meta. La API no escribe en grupos: se envía a cada persona.
        </p>

        <details style="margin-bottom:1rem;font-size:0.78rem;color:#4A3728">
            <summary style="cursor:pointer;font-weight:700">Cómo conseguir los datos en Meta (una sola vez)</summary>
            <ol style="margin:0.5rem 0 0 1.1rem;line-height:1.6;list-style:decimal">
                <li>En <span class="aj-mono">business.facebook.com</span> crea (o usa) el portafolio del hotel y una app de tipo <strong>Empresa</strong> con el producto <strong>WhatsApp</strong>.</li>
                <li>Agrega un número de teléfono propio para el hotel (que no esté en uso en la app de WhatsApp) y verifícalo por SMS.</li>
                <li>Copia el <strong>Identificador del número de teléfono</strong> (WhatsApp → Configuración de la API).</li>
                <li>Crea un <strong>usuario del sistema</strong> con rol administrador, asígnale la app y la cuenta de WhatsApp, y genera un <strong>token permanente</strong> con los permisos <span class="aj-mono">whatsapp_business_messaging</span> y <span class="aj-mono">whatsapp_business_management</span>.</li>
                <li>En WhatsApp Manager → Plantillas crea una de categoría <strong>Utilidad</strong>, idioma <strong>Español</strong>, llamada <span class="aj-mono">{{ \App\Services\AvisosLimpieza::PLANTILLA_DEFECTO }}</span>, con este texto:
                    <div class="aj-mono" style="background:#fff;border:1.5px solid #DDD0C0;border-radius:6px;padding:8px 10px;margin:4px 0">
                        Aviso de limpieza: la habitación &#123;&#123;1&#125;&#125; quedó libre a las &#123;&#123;2&#125;&#125; (&#123;&#123;3&#125;&#125;). Huésped: &#123;&#123;4&#125;&#125;. Por favor, pásala a limpieza cuando puedas.
                    </div>
                    Ejemplos para la revisión: 306 · 11:40 · check-out · walk-in · Iván José Campos. Espera a que diga <strong>Aprobada</strong>.</li>
                <li>Agrega un método de pago a la cuenta de WhatsApp (Meta cobra por mensaje de plantilla).</li>
            </ol>
        </details>

        <form method="POST" action="{{ route('ajustes.whatsapp.update') }}">
            @csrf
            <label style="display:flex;align-items:center;gap:8px;font-size:0.82rem;font-weight:700;color:#4A3728;margin-bottom:0.9rem;cursor:pointer">
                <input type="checkbox" name="whatsapp_activo" value="1" {{ old('whatsapp_activo', $wa['encendido']) ? 'checked' : '' }}>
                Enviar avisos de limpieza por WhatsApp
            </label>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem">
                <div style="grid-column:1/-1;display:flex;flex-direction:column;gap:5px">
                    <label style="font-size:0.7rem;font-weight:700;color:#4A3728">Token permanente {{ $wa['tieneToken'] ? '(guardado · escribe uno nuevo solo para reemplazarlo)' : '' }}</label>
                    <input type="password" name="whatsapp_token" class="aj-input" autocomplete="new-password"
                           placeholder="{{ $wa['tieneToken'] ? '••••••••••••••••  (guardado)' : 'EAAG…' }}">
                </div>
                <div style="display:flex;flex-direction:column;gap:5px">
                    <label style="font-size:0.7rem;font-weight:700;color:#4A3728">Identificador del número de teléfono</label>
                    <input type="text" name="whatsapp_phone_number_id" class="aj-input aj-mono" inputmode="numeric"
                           value="{{ old('whatsapp_phone_number_id', $wa['phoneId']) }}" placeholder="123456789012345">
                </div>
                <div style="display:flex;gap:0.5rem">
                    <div style="flex:2;display:flex;flex-direction:column;gap:5px">
                        <label style="font-size:0.7rem;font-weight:700;color:#4A3728">Plantilla</label>
                        <input type="text" name="whatsapp_plantilla_limpieza" class="aj-input aj-mono" value="{{ old('whatsapp_plantilla_limpieza', $wa['plantilla']) }}">
                    </div>
                    <div style="flex:1;display:flex;flex-direction:column;gap:5px">
                        <label style="font-size:0.7rem;font-weight:700;color:#4A3728">Idioma</label>
                        <input type="text" name="whatsapp_idioma" class="aj-input aj-mono" value="{{ old('whatsapp_idioma', $wa['idioma']) }}">
                    </div>
                </div>
                <div style="grid-column:1/-1;display:flex;flex-direction:column;gap:5px">
                    <label style="font-size:0.7rem;font-weight:700;color:#4A3728">Números de limpieza (separados por coma)</label>
                    <input type="text" name="whatsapp_destinos_limpieza" class="aj-input" value="{{ old('whatsapp_destinos_limpieza', $wa['destinos']) }}"
                           placeholder="+51 987 654 321, +51 912 345 678">
                </div>
            </div>
            <div style="display:flex;gap:0.5rem;margin-top:1rem;flex-wrap:wrap">
                <button type="submit" class="aj-btn" style="background:#3E7155;color:#fff">Guardar WhatsApp</button>
            </div>
        </form>
        <form method="POST" action="{{ route('ajustes.whatsapp.probar') }}" style="margin-top:0.5rem">
            @csrf
            <button type="submit" class="aj-btn" style="background:#2D5F8A;color:#fff" {{ $wa['activo'] ? '' : 'disabled' }}>
                Enviar mensaje de prueba
            </button>
            <span class="aj-ayuda" style="margin-left:6px">Manda la plantilla con «Hab. 000» a los números de limpieza.</span>
        </form>

        @if($wa['mensajes']->isNotEmpty())
        @php $waColor = ['pendiente' => '#7a5800', 'enviado' => '#1e5c38', 'fallido' => '#8c2240']; @endphp
        <div style="margin-top:1.25rem">
            <div class="aj-titulo" style="margin-bottom:0">Últimos mensajes</div>
            <table class="aj-tabla">
                <thead><tr><th>Aviso</th><th>Para</th><th>Estado</th><th>Cuándo</th><th>Detalle</th></tr></thead>
                <tbody>
                    @foreach($wa['mensajes'] as $m)
                    <tr>
                        <td>{{ $m->evento === 'prueba' ? 'Prueba' : 'Hab. ' . ($m->habitacion?->numero ?? ($m->parametros[0] ?? '?')) }}</td>
                        <td class="aj-mono">+{{ $m->destino }}</td>
                        <td><span class="aj-chip" style="background:{{ $waColor[$m->estado] ?? '#9B8C7A' }}18;color:{{ $waColor[$m->estado] ?? '#9B8C7A' }}">{{ $m->estado }}</span></td>
                        <td style="color:#9B8C7A;white-space:nowrap">{{ ($m->enviado_at ?? $m->created_at)->diffForHumans() }}</td>
                        <td style="color:#9B8C7A">
                            @if($m->estado !== 'enviado')
                                intento {{ $m->intentos }}{{ $m->ultimo_error ? ' · ' . \Illuminate\Support\Str::limit($m->ultimo_error, 80) : '' }}
                                @if($m->estado === 'pendiente' && $m->proximo_intento_at) <br>reintenta {{ $m->proximo_intento_at->diffForHumans() }} @endif
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>

    {{-- Tokens de API --}}
    <div class="aj-card" style="margin-bottom:2rem">
        <div class="aj-titulo">Tokens de API</div>
        <p class="aj-ayuda">
            Para que n8n consulte el ERP. Se manda como cabecera
            <span class="aj-mono">Authorization: Bearer &lt;token&gt;</span>. Endpoints disponibles:<br>
            <span class="aj-mono">GET /api/reservas/seguimiento</span> · <span class="aj-mono">GET /api/reservas/{id}</span> ·
            <span class="aj-mono">POST /api/reservas/{id}/bitacora</span>
        </p>

        <form method="POST" action="{{ route('ajustes.tokens.store') }}" style="display:flex;gap:0.5rem;align-items:flex-end;flex-wrap:wrap">
            @csrf
            <div style="flex:1;min-width:200px;display:flex;flex-direction:column;gap:5px">
                <label style="font-size:0.7rem;font-weight:700;color:#4A3728">Nombre del token</label>
                <input type="text" name="nombre" class="aj-input" placeholder="Ej: n8n recordatorios" required maxlength="60">
            </div>
            <button type="submit" class="aj-btn" style="background:#3E7155;color:#fff">Crear token</button>
        </form>

        @if($tokens->isNotEmpty())
        <table class="aj-tabla">
            <thead>
                <tr><th>Nombre</th><th>Creado</th><th>Último uso</th><th></th></tr>
            </thead>
            <tbody>
                @foreach($tokens as $t)
                <tr>
                    <td style="font-weight:600;color:#1E1407">{{ $t->name }}</td>
                    <td style="color:#9B8C7A">{{ $t->created_at->format('d/m/Y') }}</td>
                    <td style="color:#9B8C7A">{{ $t->last_used_at ? $t->last_used_at->diffForHumans() : 'nunca' }}</td>
                    <td style="text-align:right">
                        <form method="POST" action="{{ route('ajustes.tokens.destroy', $t->id) }}"
                              onsubmit="return confirm('n8n dejará de poder consultar el ERP con este token. ¿Revocar?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="aj-btn aj-btn-soft" style="padding:5px 10px;font-size:0.72rem">Revocar</button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @else
            <p class="aj-ayuda" style="margin:0.75rem 0 0">Todavía no hay tokens creados.</p>
        @endif
    </div>
</div>

</x-app-layout>
