<x-app-layout>

    <style>
        .hab-card:hover {
            border-color: #B8935A;
            box-shadow: 0 6px 18px rgba(184, 147, 90, 0.25), 0 2px 6px rgba(30, 20, 7, 0.08);
            transform: translateY(-2px);
        }
    </style>

    <div style="max-width:900px">

        {{-- Page title --}}
        <div style="margin-bottom:1.5rem">
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Check-in</h1>
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">Registra la llegada del huésped en tres pasos</p>
        </div>

        @if($errors->any())
            <div class="flash-error" style="margin-bottom:1rem">
                <strong>Errores en el formulario:</strong>
                <ul style="margin-top:4px;padding-left:1.25rem">
                    @foreach($errors->all() as $error)
                        <li style="font-size:0.82rem">{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('estancias.store') }}" method="POST" id="form-checkin" enctype="multipart/form-data">
            @csrf

            {{-- ===== PASO 1: TIPO DE LLEGADA ===== --}}
            <div id="paso-1">

                {{-- El huésped llega y dicta su código: con eso se trae toda la reserva --}}
                <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.875rem;padding:1rem 1.25rem;margin-bottom:1rem">
                    <div style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap">
                        <div style="flex:1;min-width:230px">
                            <label for="buscar-codigo" style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">
                                ¿Trae código de reserva?
                            </label>
                            <div style="display:flex;gap:6px">
                                <input type="text" id="buscar-codigo" autocomplete="off" placeholder="LL-4K7Q" maxlength="12"
                                       style="flex:1;border:1.5px solid #DDD0C0;border-radius:6px;padding:9px 11px;font-size:1rem;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#1E1407;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;background:#fff"
                                       onkeydown="if(event.key==='Enter'){event.preventDefault();buscarPorCodigo();}"
                                       onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                                <button type="button" onclick="buscarPorCodigo()"
                                        style="background:#3E7155;color:#fff;border:none;border-radius:6px;padding:9px 18px;font-size:0.82rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif">
                                    Buscar
                                </button>
                            </div>
                        </div>
                        <div style="font-size:0.72rem;color:#9B8C7A;max-width:260px;line-height:1.5">
                            Está en el voucher que se le envió por WhatsApp.
                            Si no lo trae, sigue normal: la reserva igual aparece al escribir su documento o su nombre.
                        </div>
                    </div>
                    <div id="codigo-resultado" style="display:none;margin-top:10px"></div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem">

                    <button type="button" onclick="seleccionarTipo('walkin')"
                        class="boton-tipo"
                        style="background:#e8f7ef;border:2px solid #b0ddc4;border-left:5px solid #3E7155;border-radius:0.75rem;padding:1.25rem 1.5rem;text-align:left;cursor:pointer;transition:all 0.18s"
                        onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 20px rgba(62,113,85,0.18)'"
                        onmouseout="this.style.transform='';this.style.boxShadow=''">
                        <div style="display:flex;align-items:center;gap:0.75rem">
                            <div style="width:40px;height:40px;background:#d6f0e2;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                                <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#3E7155" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/>
                                </svg>
                            </div>
                            <div>
                                <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.25rem;font-weight:700;color:#1E1407">Walk-in</div>
                                <div style="font-size:0.72rem;color:#3E7155;font-weight:600">Llegada directa</div>
                            </div>
                        </div>
                    </button>

                    <button type="button" onclick="seleccionarTipo('booking')"
                        class="boton-tipo"
                        style="background:#e8f1fa;border:2px solid #a8cff0;border-left:5px solid #2D5F8A;border-radius:0.75rem;padding:1.25rem 1.5rem;text-align:left;cursor:pointer;transition:all 0.18s"
                        onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 20px rgba(45,95,138,0.18)'"
                        onmouseout="this.style.transform='';this.style.boxShadow=''">
                        <div style="display:flex;align-items:center;gap:0.75rem">
                            <div style="width:40px;height:40px;background:#d4e6f7;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                                <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#2D5F8A" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582m15.686 0A11.953 11.953 0 0 1 12 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0 1 21 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0 1 12 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 0 1 3 12c0-1.605.42-3.113 1.157-4.418"/>
                                </svg>
                            </div>
                            <div>
                                <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.25rem;font-weight:700;color:#1E1407">Booking</div>
                                <div style="font-size:0.72rem;color:#2D5F8A;font-weight:600">Reserva online</div>
                            </div>
                        </div>
                    </button>

                    <button type="button" onclick="seleccionarTipo('taxi')"
                        class="boton-tipo"
                        style="background:#fbeef3;border:2px solid #f0b3c7;border-left:5px solid #A6375A;border-radius:0.75rem;padding:1.25rem 1.5rem;text-align:left;cursor:pointer;transition:all 0.18s"
                        onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 20px rgba(166,55,90,0.18)'"
                        onmouseout="this.style.transform='';this.style.boxShadow=''">
                        <div style="display:flex;align-items:center;gap:0.75rem">
                            <div style="width:40px;height:40px;background:#fce4ec;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                                <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#A6375A" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"/>
                                </svg>
                            </div>
                            <div>
                                <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.25rem;font-weight:700;color:#1E1407">Taxi</div>
                                <div style="font-size:0.72rem;color:#A6375A;font-weight:600">Derivado por taxi</div>
                            </div>
                        </div>
                    </button>

                    <button type="button" onclick="seleccionarTipo('horas')"
                        class="boton-tipo"
                        style="background:#fef9ec;border:2px solid #E8D5A0;border-left:5px solid #A07820;border-radius:0.75rem;padding:1.25rem 1.5rem;text-align:left;cursor:pointer;transition:all 0.18s"
                        onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 6px 20px rgba(160,120,32,0.18)'"
                        onmouseout="this.style.transform='';this.style.boxShadow=''">
                        <div style="display:flex;align-items:center;gap:0.75rem">
                            <div style="width:40px;height:40px;background:#fef4cc;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                                <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#A07820" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                                </svg>
                            </div>
                            <div>
                                <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.25rem;font-weight:700;color:#1E1407">Por Horas</div>
                                <div style="font-size:0.72rem;color:#A07820;font-weight:600">Estancia temporal</div>
                            </div>
                        </div>
                    </button>

                </div>
            </div>

            <input type="hidden" name="tipo_llegada" id="tipo_llegada" value="{{ old('tipo_llegada', request('tipo')) }}">
            {{-- Vínculo con una reserva detectada por DNI / teléfono / nombre --}}
            <input type="hidden" name="reserva_id" id="reserva_id" value="{{ old('reserva_id') }}">
            <input type="hidden" name="reserva_ignorada_id" id="reserva_ignorada_id" value="{{ old('reserva_ignorada_id') }}">
            {{-- Noche que ya pagó en otra visita y viene a usar --}}
            <input type="hidden" name="noche_guardada_id" id="noche_guardada_id" value="{{ old('noche_guardada_id') }}">

            {{-- ===== PASO 2: HABITACIONES ===== --}}
            <div id="paso-2" class="hidden" style="margin-top:1.5rem">

                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem">
                    <div>
                        <h2 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.35rem;font-weight:600;color:#1E1407">
                            Selecciona habitación
                            <span id="etiqueta-tipo" style="font-size:1rem;font-weight:400;color:#9B8C7A;font-family:'DM Sans',sans-serif"></span>
                        </h2>
                    </div>
                    <button type="button" onclick="volver()"
                        style="font-size:0.78rem;color:#9B8C7A;background:none;border:1px solid #DDD0C0;border-radius:999px;padding:4px 14px;cursor:pointer;font-family:'DM Sans',sans-serif"
                        onmouseover="this.style.borderColor='#B8935A';this.style.color='#B8935A'"
                        onmouseout="this.style.borderColor='#DDD0C0';this.style.color='#9B8C7A'">
                        ← Cambiar tipo
                    </button>
                </div>

                @php
                    $tipoBadge = [
                        'estandar'             => ['label'=>'Estándar',        'color'=>'#7C5C3E','bg'=>'#F5E6D3','border'=>'#D4A97A','dot'=>'#C4845A','top'=>'#D4A97A'],
                        'doble_2_1'            => ['label'=>'Doble 2+1',        'color'=>'#5C3A1E','bg'=>'#F5EAD6','border'=>'#D4AA6E','dot'=>'#B8935A','top'=>'#B8935A'],
                        'doble_2_2'            => ['label'=>'Doble 2+2',        'color'=>'#1E2F5C','bg'=>'#D6DEFF','border'=>'#8FA5E8','dot'=>'#4466CC','top'=>'#4466CC'],
                    ];
                @endphp
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:0.875rem" id="grid-habitaciones">
                    @foreach($habitaciones as $hab)
                        @php
                            $tc = $tipoBadge[$hab->tipo] ?? ['label'=>ucfirst(str_replace('_',' ',$hab->tipo)),'color'=>'#4A3728','bg'=>'#EDE3D4','border'=>'#DDD0C0','dot'=>'#9B8C7A','top'=>'#B8935A'];
                            $estadoLabels = ['ocupada'=>'Ocupada','mantenimiento'=>'Mantenimiento','no_disponible'=>'No disponible'];
                            $disponible = $hab->estado === 'disponible';
                        @endphp
                        @if($disponible)
                            <button type="button"
                                onclick="seleccionarHabitacion({{ $hab->id }}, this)"
                                data-id="{{ $hab->id }}"
                                data-numero="{{ $hab->numero }}"
                                data-tipo="{{ $hab->tipo }}"
                                data-tipo-label="{{ $tc['label'] }}"
                                data-tipo-bg="{{ $tc['bg'] }}"
                                data-tipo-color="{{ $tc['color'] }}"
                                data-tipo-border="{{ $tc['border'] }}"
                                data-tipo-dot="{{ $tc['dot'] }}"
                                data-precio-noche="{{ $temporadaHoy[$hab->tipo] ?? $hab->precio_noche }}"
                                @isset($temporadaHoy[$hab->tipo]) data-temporada="1" title="Esta noche tiene precio de temporada" @endisset
                                data-precio-taxi="{{ $hab->precio_taxi ?? $hab->precio_noche }}"
                                data-precio-hora="{{ $hab->precio_hora ?? $hab->precio_noche }}"
                                data-precio-hora-noche="{{ $hab->precio_hora_noche ?? $hab->precio_hora ?? $hab->precio_noche }}"
                                data-comision-taxi="{{ $hab->comision_taxi ?? 0 }}"
                                class="hab-card"
                                style="background:#FDFAF5;border:2px solid #DDD0C0;border-top:4px solid {{ $tc['top'] }};border-radius:0.875rem;padding:1.25rem 1.25rem 1rem;text-align:left;cursor:pointer;transition:all 0.18s ease;box-shadow:0 1px 4px rgba(30,20,7,0.05)">
                                <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2.75rem;font-weight:700;color:#1E1407;line-height:1;letter-spacing:-0.01em">{{ $hab->numero }}</div>
                                <div style="margin-top:0.5rem">
                                    <span style="display:inline-flex;align-items:center;gap:5px;font-size:0.68rem;font-weight:700;letter-spacing:0.02em;color:{{ $tc['color'] }};background:{{ $tc['bg'] }};border:1.5px solid {{ $tc['border'] }};border-radius:999px;padding:2px 8px;white-space:nowrap">
                                        <span style="width:5px;height:5px;border-radius:50%;background:{{ $tc['dot'] }};flex-shrink:0"></span>
                                        {{ $tc['label'] }}
                                    </span>
                                </div>
                                <div class="precio-display" style="font-size:0.82rem;font-weight:700;color:#B8935A;margin-top:0.75rem;min-height:1.1rem"></div>
                            </button>
                        @else
                            <div aria-disabled="true"
                                style="background:#F0EBE3;border:2px solid #E2D9CB;border-top:4px solid #C9C0B0;border-radius:0.875rem;padding:1.25rem 1.25rem 1rem;text-align:left;cursor:not-allowed;opacity:0.7">
                                <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:2.75rem;font-weight:700;color:#9B8C7A;line-height:1;letter-spacing:-0.01em">{{ $hab->numero }}</div>
                                <div style="margin-top:0.5rem">
                                    <span style="display:inline-flex;align-items:center;gap:5px;font-size:0.68rem;font-weight:700;letter-spacing:0.02em;color:#7A7064;background:#E2D9CB;border:1.5px solid #C9C0B0;border-radius:999px;padding:2px 8px;white-space:nowrap;text-transform:uppercase">
                                        {{ $estadoLabels[$hab->estado] ?? ucfirst(str_replace('_',' ', $hab->estado)) }}
                                    </span>
                                </div>
                                <div style="font-size:0.7rem;font-weight:500;color:#9B8C7A;margin-top:0.75rem;min-height:1.1rem">{{ $tc['label'] }}</div>
                            </div>
                        @endif
                    @endforeach
                </div>

                @error('habitacion_id')
                    <p style="font-size:0.78rem;color:#A6375A;margin-top:6px">{{ $message }}</p>
                @enderror
            </div>

            <input type="hidden" name="habitacion_id" id="habitacion_id" value="{{ old('habitacion_id') }}">
            <input type="hidden" name="early_checkin_fee" id="early_checkin_fee" value="0">

            {{-- ===== PASO 3: DATOS DEL HUÉSPED ===== --}}
            <div id="paso-3" class="hidden" style="margin-top:1.5rem">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem;align-items:start">

                    {{-- COLUMNA IZQUIERDA: Datos del huésped --}}
                    <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.875rem;padding:1.5rem">
                        <div style="display:flex;align-items:center;gap:0.625rem;margin-bottom:1.25rem;padding-bottom:0.875rem;border-bottom:1px solid #EDE3D4">
                            <div style="width:34px;height:34px;background:#d6f0e2;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                                <svg width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="#3E7155" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/>
                                </svg>
                            </div>
                            <div>
                                <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.05rem;font-weight:700;color:#1E1407">Datos del huésped</div>
                                <div style="font-size:0.7rem;color:#9B8C7A">Completa la información</div>
                            </div>
                        </div>

                        {{-- DNI --}}
                        <div style="margin-bottom:1rem">
                            <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Número de documento</label>
                            <div style="display:flex;gap:6px">
                                <select name="tipo_documento" id="tipo_documento"
                                        style="border:1.5px solid #DDD0C0;border-radius:6px;padding:8px 10px;width:110px;font-size:0.82rem;background:#fff;color:#1E1407;font-family:'DM Sans',sans-serif"
                                        onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                                    <option value="dni" {{ old('tipo_documento') === 'dni' ? 'selected' : '' }}>DNI</option>
                                    <option value="pasaporte" {{ old('tipo_documento') === 'pasaporte' ? 'selected' : '' }}>Pasaporte</option>
                                    <option value="otro" {{ old('tipo_documento') === 'otro' ? 'selected' : '' }}>Otro</option>
                                </select>
                                <input type="text" name="numero_documento" id="numero_documento"
                                       style="flex:1;border:1.5px solid #DDD0C0;border-radius:6px;padding:8px 10px;font-size:0.82rem;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff"
                                       placeholder="Número de documento"
                                       value="{{ old('numero_documento') }}"
                                       oninput="buscarCliente(this.value)"
                                       onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                            </div>
                            <div id="dni-estado" style="font-size:0.75rem;margin-top:5px"></div>
                            <div id="reserva-match" style="display:none;margin-top:8px"></div>
                            <div id="noche-guardada-match" style="display:none;margin-top:8px"></div>
                        </div>

                        {{-- Nombre --}}
                        <div id="campo-nombre" style="margin-bottom:1rem">
                            <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Nombre completo <span style="color:#A6375A">*</span></label>
                            <input type="text" name="nombre" id="nombre" required
                                   style="width:100%;border:1.5px solid #DDD0C0;border-radius:6px;padding:8px 10px;font-size:0.82rem;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box"
                                   placeholder="Nombre del huésped" value="{{ old('nombre') }}"
                                   oninput="programarBusquedaReserva()"
                                   onfocus="this.style.borderColor='#B8935A'"
                                   onblur="this.style.borderColor='#DDD0C0'; prellenarNombresMigracion()">
                        </div>

                        {{-- Nacionalidad --}}
                        <div style="margin-bottom:1rem">
                            <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Nacionalidad</label>
                            <select name="nacionalidad" id="nacionalidad"
                                    onchange="onNacionalidadChange(this)"
                                    style="width:100%;border:1.5px solid #DDD0C0;border-radius:6px;padding:8px 10px;font-size:0.82rem;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box;cursor:pointer;appearance:auto"
                                    onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                                @php
                                $paises = [
                                    // América Latina
                                    ['nac'=>'Peruana',         'pais'=>'Perú',               'code'=>'+51',  'flag'=>'🇵🇪', 'iso3'=>''],
                                    ['nac'=>'Argentina',       'pais'=>'Argentina',           'code'=>'+54',  'flag'=>'🇦🇷', 'iso3'=>'ARG'],
                                    ['nac'=>'Boliviana',       'pais'=>'Bolivia',             'code'=>'+591', 'flag'=>'🇧🇴', 'iso3'=>'BOL'],
                                    ['nac'=>'Brasileña',       'pais'=>'Brasil',              'code'=>'+55',  'flag'=>'🇧🇷', 'iso3'=>'BRA'],
                                    ['nac'=>'Chilena',         'pais'=>'Chile',               'code'=>'+56',  'flag'=>'🇨🇱', 'iso3'=>'CHL'],
                                    ['nac'=>'Colombiana',      'pais'=>'Colombia',            'code'=>'+57',  'flag'=>'🇨🇴', 'iso3'=>'COL'],
                                    ['nac'=>'Cubana',          'pais'=>'Cuba',                'code'=>'+53',  'flag'=>'🇨🇺', 'iso3'=>'CUB'],
                                    ['nac'=>'Ecuatoriana',     'pais'=>'Ecuador',             'code'=>'+593', 'flag'=>'🇪🇨', 'iso3'=>'ECU'],
                                    ['nac'=>'Salvadoreña',     'pais'=>'El Salvador',         'code'=>'+503', 'flag'=>'🇸🇻', 'iso3'=>'SLV'],
                                    ['nac'=>'Guatemalteca',    'pais'=>'Guatemala',           'code'=>'+502', 'flag'=>'🇬🇹', 'iso3'=>'GTM'],
                                    ['nac'=>'Hondureña',       'pais'=>'Honduras',            'code'=>'+504', 'flag'=>'🇭🇳', 'iso3'=>'HND'],
                                    ['nac'=>'Mexicana',        'pais'=>'México',              'code'=>'+52',  'flag'=>'🇲🇽', 'iso3'=>'MEX'],
                                    ['nac'=>'Nicaragüense',    'pais'=>'Nicaragua',           'code'=>'+505', 'flag'=>'🇳🇮', 'iso3'=>'NIC'],
                                    ['nac'=>'Panameña',        'pais'=>'Panamá',              'code'=>'+507', 'flag'=>'🇵🇦', 'iso3'=>'PAN'],
                                    ['nac'=>'Paraguaya',       'pais'=>'Paraguay',            'code'=>'+595', 'flag'=>'🇵🇾', 'iso3'=>'PRY'],
                                    ['nac'=>'Dominicana',      'pais'=>'Rep. Dominicana',     'code'=>'+1',   'flag'=>'🇩🇴', 'iso3'=>'DOM'],
                                    ['nac'=>'Costarricense',   'pais'=>'Costa Rica',          'code'=>'+506', 'flag'=>'🇨🇷', 'iso3'=>'CRI'],
                                    ['nac'=>'Uruguaya',        'pais'=>'Uruguay',             'code'=>'+598', 'flag'=>'🇺🇾', 'iso3'=>'URY'],
                                    ['nac'=>'Venezolana',      'pais'=>'Venezuela',           'code'=>'+58',  'flag'=>'🇻🇪', 'iso3'=>'VEN'],
                                    // Norteamérica
                                    ['nac'=>'Canadiense',      'pais'=>'Canadá',              'code'=>'+1',   'flag'=>'🇨🇦', 'iso3'=>'CAN'],
                                    ['nac'=>'Estadounidense',  'pais'=>'Estados Unidos',      'code'=>'+1',   'flag'=>'🇺🇸', 'iso3'=>'USA'],
                                    // Europa
                                    ['nac'=>'Alemana',         'pais'=>'Alemania',            'code'=>'+49',  'flag'=>'🇩🇪', 'iso3'=>'DEU'],
                                    ['nac'=>'Española',        'pais'=>'España',              'code'=>'+34',  'flag'=>'🇪🇸', 'iso3'=>'ESP'],
                                    ['nac'=>'Francesa',        'pais'=>'Francia',             'code'=>'+33',  'flag'=>'🇫🇷', 'iso3'=>'FRA'],
                                    ['nac'=>'Italiana',        'pais'=>'Italia',              'code'=>'+39',  'flag'=>'🇮🇹', 'iso3'=>'ITA'],
                                    ['nac'=>'Holandesa',       'pais'=>'Países Bajos',        'code'=>'+31',  'flag'=>'🇳🇱', 'iso3'=>'NLD'],
                                    ['nac'=>'Británica',       'pais'=>'Reino Unido',         'code'=>'+44',  'flag'=>'🇬🇧', 'iso3'=>'GBR'],
                                    ['nac'=>'Suiza',           'pais'=>'Suiza',               'code'=>'+41',  'flag'=>'🇨🇭', 'iso3'=>'CHE'],
                                    // Asia / Oceanía
                                    ['nac'=>'Australiana',     'pais'=>'Australia',           'code'=>'+61',  'flag'=>'🇦🇺', 'iso3'=>'AUS'],
                                    ['nac'=>'China',           'pais'=>'China',               'code'=>'+86',  'flag'=>'🇨🇳', 'iso3'=>'CHN'],
                                    ['nac'=>'Coreana',         'pais'=>'Corea del Sur',       'code'=>'+82',  'flag'=>'🇰🇷', 'iso3'=>'KOR'],
                                    ['nac'=>'Japonesa',        'pais'=>'Japón',               'code'=>'+81',  'flag'=>'🇯🇵', 'iso3'=>'JPN'],
                                    ['nac'=>'Israel',          'pais'=>'Israel',              'code'=>'+972', 'flag'=>'🇮🇱', 'iso3'=>'ISR'],
                                    // Otro
                                    ['nac'=>'Otra',            'pais'=>'Otro país',           'code'=>'+',    'flag'=>'🌍', 'iso3'=>''],
                                ];
                                $nacActual = old('nacionalidad', 'Peruana');
                                @endphp
                                @foreach($paises as $p)
                                    <option value="{{ $p['nac'] }}"
                                            data-code="{{ $p['code'] }}"
                                            data-iso3="{{ $p['iso3'] }}"
                                            {{ $nacActual === $p['nac'] ? 'selected' : '' }}>
                                        {{ $p['flag'] }} {{ $p['pais'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Migraciones: bloque obligatorio para huéspedes extranjeros (D.S. 011-2024-IN) --}}
                        <div id="mig-panel" style="display:none;margin-bottom:1.25rem;background:#FFF8ED;border:1.5px solid #E9A13B;border-radius:0.75rem;padding:1rem 1.1rem">
                            <div style="display:flex;align-items:center;gap:8px;margin-bottom:0.75rem">
                                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="#B8730F" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                                <span style="font-size:0.8rem;font-weight:700;color:#8a5a10">Registro de Migraciones (obligatorio)</span>
                            </div>
                            <p style="font-size:0.7rem;color:#8a5a10;margin-bottom:0.875rem">Huésped extranjero: la ley exige registrar su documento antes de alojarlo (D.S. 011-2024-IN). No se puede guardar el check-in sin completar esto.</p>

                            <input type="hidden" name="mig_nacionalidad_iso3" id="mig_nacionalidad_iso3" value="{{ old('mig_nacionalidad_iso3') }}">

                            <div id="mig-otro-pais-wrap" style="display:none;margin-bottom:0.75rem">
                                <label style="display:block;font-size:0.68rem;font-weight:700;color:#8a5a10;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:4px">País exacto</label>
                                <select id="mig_otro_pais" onchange="document.getElementById('mig_nacionalidad_iso3').value=this.value"
                                        style="width:100%;border:1.5px solid #E9C88B;border-radius:6px;padding:7px 9px;font-size:0.8rem;background:#fff;color:#1E1407;font-family:'DM Sans',sans-serif">
                                    <option value="">Selecciona el país...</option>
                                    @foreach($migNacionalidades as $n)
                                        <option value="{{ $n->iso3 }}" {{ old('mig_nacionalidad_iso3') === $n->iso3 ? 'selected' : '' }}>{{ $n->nombre_es }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.6rem;margin-bottom:0.6rem">
                                <div>
                                    <label style="display:block;font-size:0.68rem;font-weight:700;color:#8a5a10;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:4px">Tipo de documento</label>
                                    <select name="mig_tipo_documento" id="mig_tipo_documento"
                                            style="width:100%;border:1.5px solid #E9C88B;border-radius:6px;padding:7px 9px;font-size:0.8rem;background:#fff;color:#1E1407;font-family:'DM Sans',sans-serif">
                                        <option value="">Selecciona...</option>
                                        @foreach($migTiposDocumento as $t)
                                            <option value="{{ $t->codigo }}" {{ old('mig_tipo_documento') === $t->codigo ? 'selected' : '' }}>{{ $t->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label style="display:block;font-size:0.68rem;font-weight:700;color:#8a5a10;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:4px">N° de documento</label>
                                    <input type="text" name="mig_numero_documento" id="mig_numero_documento" value="{{ old('mig_numero_documento') }}"
                                           style="width:100%;border:1.5px solid #E9C88B;border-radius:6px;padding:7px 9px;font-size:0.8rem;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box">
                                </div>
                            </div>

                            <div style="margin-bottom:0.6rem">
                                <label style="display:block;font-size:0.68rem;font-weight:700;color:#8a5a10;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:4px">Fecha de caducidad del documento</label>
                                <input type="date" name="mig_fecha_caducidad_doc" id="mig_fecha_caducidad_doc" value="{{ old('mig_fecha_caducidad_doc') }}"
                                       style="width:100%;border:1.5px solid #E9C88B;border-radius:6px;padding:7px 9px;font-size:0.8rem;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box">
                            </div>

                            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:0.6rem;margin-bottom:0.6rem">
                                <div>
                                    <label style="display:block;font-size:0.68rem;font-weight:700;color:#8a5a10;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:4px">Nombres</label>
                                    <input type="text" name="mig_nombres" id="mig_nombres" value="{{ old('mig_nombres') }}"
                                           style="width:100%;border:1.5px solid #E9C88B;border-radius:6px;padding:7px 9px;font-size:0.8rem;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box">
                                </div>
                                <div>
                                    <label style="display:block;font-size:0.68rem;font-weight:700;color:#8a5a10;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:4px">Apellido paterno</label>
                                    <input type="text" name="mig_apellido_paterno" id="mig_apellido_paterno" value="{{ old('mig_apellido_paterno') }}"
                                           style="width:100%;border:1.5px solid #E9C88B;border-radius:6px;padding:7px 9px;font-size:0.8rem;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box">
                                </div>
                                <div>
                                    <label style="display:block;font-size:0.68rem;font-weight:700;color:#8a5a10;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:4px">Apellido materno</label>
                                    <input type="text" name="mig_apellido_materno" id="mig_apellido_materno" value="{{ old('mig_apellido_materno') }}"
                                           style="width:100%;border:1.5px solid #E9C88B;border-radius:6px;padding:7px 9px;font-size:0.8rem;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box">
                                </div>
                            </div>

                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.6rem;margin-bottom:0.75rem">
                                <div>
                                    <label style="display:block;font-size:0.68rem;font-weight:700;color:#8a5a10;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:4px">Sexo</label>
                                    <select name="mig_sexo" id="mig_sexo"
                                            style="width:100%;border:1.5px solid #E9C88B;border-radius:6px;padding:7px 9px;font-size:0.8rem;background:#fff;color:#1E1407;font-family:'DM Sans',sans-serif">
                                        <option value="">Selecciona...</option>
                                        <option value="M" {{ old('mig_sexo')==='M'?'selected':'' }}>Masculino</option>
                                        <option value="F" {{ old('mig_sexo')==='F'?'selected':'' }}>Femenino</option>
                                    </select>
                                </div>
                                <div>
                                    <label style="display:block;font-size:0.68rem;font-weight:700;color:#8a5a10;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:4px">Fecha de nacimiento</label>
                                    <input type="date" name="mig_fecha_nacimiento" id="mig_fecha_nacimiento" value="{{ old('mig_fecha_nacimiento') }}"
                                           style="width:100%;border:1.5px solid #E9C88B;border-radius:6px;padding:7px 9px;font-size:0.8rem;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box">
                                </div>
                            </div>

                            <div style="margin-bottom:0.75rem">
                                <label style="display:block;font-size:0.68rem;font-weight:700;color:#8a5a10;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:4px">Foto o PDF del documento</label>
                                <input type="file" name="mig_documento" id="mig_documento" accept="image/jpeg,image/png,image/webp,application/pdf" capture="environment"
                                       style="width:100%;border:1.5px solid #E9C88B;border-radius:6px;padding:7px 9px;font-size:0.78rem;background:#fff;color:#1E1407;font-family:'DM Sans',sans-serif;box-sizing:border-box">
                                <p style="font-size:0.66rem;color:#9B8C7A;margin-top:3px">Se comprime automáticamente a máximo 1 MB para el portal de Migraciones.</p>
                            </div>

                            <label style="display:flex;align-items:flex-start;gap:7px;font-size:0.75rem;color:#4A3728;margin-bottom:{{ Auth::user()->rol === 'admin' ? '0.75rem' : '0' }};cursor:pointer">
                                <input type="checkbox" name="mig_confirmo_legible" id="mig_confirmo_legible" value="1" {{ old('mig_confirmo_legible') ? 'checked' : '' }} style="margin-top:2px">
                                Confirmo que el documento se lee correctamente (número, nombres y fecha de caducidad visibles).
                            </label>

                            @if(Auth::user()->rol === 'admin')
                            <div style="border-top:1px dashed #E9C88B;padding-top:0.75rem">
                                <label style="display:flex;align-items:center;gap:7px;font-size:0.75rem;font-weight:700;color:#8c2240;cursor:pointer;margin-bottom:0.5rem">
                                    <input type="checkbox" name="mig_excepcion" id="mig_excepcion" value="1" onchange="toggleMigExcepcion(this)" {{ old('mig_excepcion') ? 'checked' : '' }}>
                                    Excepción de supervisor: guardar sin datos migratorios completos
                                </label>
                                <div id="mig-excepcion-wrap" style="display:none">
                                    <textarea name="mig_excepcion_motivo" id="mig_excepcion_motivo" rows="2" placeholder="Motivo de la excepción (obligatorio, queda en el panel de cumplimiento)"
                                              style="width:100%;border:1.5px solid #E9C88B;border-radius:6px;padding:7px 9px;font-size:0.78rem;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box">{{ old('mig_excepcion_motivo') }}</textarea>
                                </div>
                            </div>
                            @endif
                        </div>

                        {{-- Email --}}
                        <div id="campo-email" style="margin-bottom:1rem">
                            <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Email</label>
                            <input type="email" name="email" id="email"
                                   style="width:100%;border:1.5px solid #DDD0C0;border-radius:6px;padding:8px 10px;font-size:0.82rem;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box"
                                   placeholder="correo@ejemplo.com" value="{{ old('email') }}"
                                   onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                        </div>

                        {{-- WhatsApp --}}
                        <div style="margin-bottom:1.25rem">
                            <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">WhatsApp</label>
                            <div style="display:flex;border:1.5px solid #DDD0C0;border-radius:6px;overflow:hidden;background:#fff"
                                 id="wa-wrap"
                                 onfocusin="this.style.borderColor='#B8935A'" onfocusout="this.style.borderColor='#DDD0C0'">
                                <span id="wa-code"
                                      style="padding:8px 10px;font-size:0.82rem;font-weight:700;color:#B8935A;background:#F5EFE6;border-right:1.5px solid #DDD0C0;white-space:nowrap;display:flex;align-items:center;min-width:48px;justify-content:center;font-family:'DM Sans',sans-serif">+51</span>
                                <input type="tel" id="wa-numero"
                                       style="flex:1;border:none;outline:none;padding:8px 10px;font-size:0.82rem;color:#1E1407;font-family:'DM Sans',sans-serif;background:transparent"
                                       placeholder="999 999 999"
                                       oninput="syncWhatsapp(); programarBusquedaReserva()"
                                       value="{{ old('whatsapp') ? preg_replace('/^\+\d+\s*/', '', old('whatsapp')) : '' }}">
                            </div>
                            <input type="hidden" name="whatsapp" id="whatsapp" value="{{ old('whatsapp') }}">
                        </div>

                        {{-- Huéspedes --}}
                        <div style="margin-bottom:1.25rem">
                            <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:8px">Número de huéspedes</label>
                            <div style="display:flex;align-items:center;gap:1rem">
                                <button type="button" onclick="cambiarValor('num_huespedes', -1)"
                                        style="width:36px;height:36px;border-radius:50%;border:1.5px solid #DDD0C0;font-size:1.2rem;font-weight:700;color:#4A3728;background:#FDFAF5;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all 0.15s"
                                        onmouseover="this.style.borderColor='#B8935A'" onmouseout="this.style.borderColor='#DDD0C0'">−</button>
                                <span id="num_huespedes_display" style="font-size:1.75rem;font-weight:700;color:#1E1407;font-family:'Cormorant Garamond',serif;min-width:28px;text-align:center">1</span>
                                <input type="hidden" name="num_huespedes" id="num_huespedes" value="{{ old('num_huespedes', 1) }}">
                                <button type="button" onclick="cambiarValor('num_huespedes', 1)"
                                        style="width:36px;height:36px;border-radius:50%;border:1.5px solid #DDD0C0;font-size:1.2rem;font-weight:700;color:#4A3728;background:#FDFAF5;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all 0.15s"
                                        onmouseover="this.style.borderColor='#B8935A'" onmouseout="this.style.borderColor='#DDD0C0'">+</button>
                            </div>
                        </div>

                        {{-- Desayuno --}}
                        <div style="margin-bottom:1.25rem;border:1.5px solid #DDD0C0;border-radius:10px;overflow:hidden">
                            <button type="button" id="desayuno-toggle-btn" onclick="toggleDesayuno()"
                                    style="width:100%;display:flex;align-items:center;justify-content:space-between;padding:10px 14px;background:#FDFAF5;border:none;cursor:pointer;font-family:'DM Sans',sans-serif">
                                <div style="display:flex;align-items:center;gap:8px">
                                    <span style="font-size:1rem">☕</span>
                                    <span style="font-size:0.82rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em">Desayuno</span>
                                </div>
                                <span id="desayuno-badge"
                                      style="font-size:0.72rem;font-weight:700;padding:3px 10px;border-radius:999px;background:#EDE3D4;color:#9B8C7A">No incluye</span>
                            </button>
                            <div id="desayuno-panel" style="display:none;padding:12px 14px;background:#FFF8F0;border-top:1.5px solid #E8D5A0">
                                <input type="hidden" name="desayuno" id="desayuno" value="0">
                                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px">
                                    {{-- Cantidad --}}
                                    <div>
                                        <label style="display:block;font-size:0.68rem;font-weight:700;color:#7a5800;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:6px">Desayunos</label>
                                        <div style="display:flex;align-items:center;gap:8px">
                                            <button type="button" onclick="cambiarDesayuno('desayuno_cantidad', -1)"
                                                    style="width:30px;height:30px;border-radius:50%;border:1.5px solid #E8D5A0;font-size:1rem;font-weight:700;color:#7a5800;background:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center">−</button>
                                            <span id="desayuno_cantidad_display" style="font-size:1.4rem;font-weight:700;color:#1E1407;font-family:'Cormorant Garamond',serif;min-width:24px;text-align:center">1</span>
                                            <input type="hidden" name="desayuno_cantidad" id="desayuno_cantidad" value="{{ old('desayuno_cantidad', 1) }}">
                                            <button type="button" onclick="cambiarDesayuno('desayuno_cantidad', 1)"
                                                    style="width:30px;height:30px;border-radius:50%;border:1.5px solid #E8D5A0;font-size:1rem;font-weight:700;color:#7a5800;background:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center">+</button>
                                        </div>
                                    </div>
                                    {{-- Hora --}}
                                    <div>
                                        <label style="display:block;font-size:0.68rem;font-weight:700;color:#7a5800;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:6px">Hora</label>
                                        <select name="desayuno_hora" id="desayuno_hora"
                                                style="width:100%;border:1.5px solid #E8D5A0;border-radius:6px;padding:7px 8px;font-size:0.82rem;color:#7a5800;font-family:'DM Sans',sans-serif;background:#fff"
                                                onfocus="this.style.borderColor='#A07820'" onblur="this.style.borderColor='#E8D5A0'">
                                            <option value="07:00" {{ old('desayuno_hora') == '07:00' ? 'selected' : '' }}>7:00 am</option>
                                            <option value="07:30" {{ old('desayuno_hora') == '07:30' ? 'selected' : '' }}>7:30 am</option>
                                            <option value="08:00" {{ old('desayuno_hora','08:00') == '08:00' ? 'selected' : '' }}>8:00 am</option>
                                            <option value="08:30" {{ old('desayuno_hora') == '08:30' ? 'selected' : '' }}>8:30 am</option>
                                            <option value="09:00" {{ old('desayuno_hora') == '09:00' ? 'selected' : '' }}>9:00 am</option>
                                            <option value="09:30" {{ old('desayuno_hora') == '09:30' ? 'selected' : '' }}>9:30 am</option>
                                            <option value="10:00" {{ old('desayuno_hora') == '10:00' ? 'selected' : '' }}>10:00 am</option>
                                        </select>
                                    </div>
                                </div>
                                {{-- Precio por desayuno --}}
                                <div>
                                    <label style="display:block;font-size:0.68rem;font-weight:700;color:#7a5800;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:6px">Precio / desayuno (S/.)</label>
                                    <input type="number" name="desayuno_precio" id="desayuno_precio"
                                           step="0.50" min="0" placeholder="0.00"
                                           value="{{ old('desayuno_precio', 0) }}"
                                           style="width:100%;border:1.5px solid #E8D5A0;border-radius:6px;padding:7px 8px;font-size:0.82rem;color:#7a5800;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box"
                                           oninput="actualizarDesayunoTotal()"
                                           onfocus="this.style.borderColor='#A07820'" onblur="this.style.borderColor='#E8D5A0'">
                                </div>

                                {{-- Agrandado --}}
                                <div style="background:#FEF4CC;border:1px solid #E8D5A0;border-radius:8px;padding:10px 12px">
                                    <div style="display:flex;align-items:center;justify-content:space-between">
                                        <div>
                                            <div style="font-size:0.72rem;font-weight:700;color:#7a5800;text-transform:uppercase;letter-spacing:0.06em">Agrandado <span style="font-weight:400;text-transform:none;font-size:0.7rem">(+S/. 10 c/u)</span></div>
                                        </div>
                                        <div style="display:flex;align-items:center;gap:8px">
                                            <button type="button" onclick="cambiarDesayuno('desayuno_agrandado', -1)"
                                                    style="width:28px;height:28px;border-radius:50%;border:1.5px solid #E8D5A0;font-size:0.9rem;font-weight:700;color:#7a5800;background:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center">−</button>
                                            <span id="desayuno_agrandado_display" style="font-size:1.2rem;font-weight:700;color:#A07820;font-family:'Cormorant Garamond',serif;min-width:20px;text-align:center">0</span>
                                            <input type="hidden" name="desayuno_agrandado" id="desayuno_agrandado" value="{{ old('desayuno_agrandado', 0) }}">
                                            <button type="button" onclick="cambiarDesayuno('desayuno_agrandado', 1)"
                                                    style="width:28px;height:28px;border-radius:50%;border:1.5px solid #E8D5A0;font-size:0.9rem;font-weight:700;color:#7a5800;background:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center">+</button>
                                        </div>
                                    </div>
                                </div>

                                {{-- Total desayuno --}}
                                <div id="desayuno-total-row" style="display:none;display:flex;justify-content:space-between;align-items:center;padding:6px 2px">
                                    <span style="font-size:0.72rem;font-weight:700;color:#3E7155;text-transform:uppercase;letter-spacing:0.06em">Total desayuno</span>
                                    <span id="desayuno-total-display" style="font-size:1rem;font-weight:700;color:#3E7155;font-family:'Cormorant Garamond',serif">S/. 0.00</span>
                                </div>
                            </div>
                        </div>

                        {{-- Noches --}}
                        <div id="campo-noches" style="margin-bottom:1.25rem">
                            <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:8px">Noches totales</label>
                            <div style="display:flex;align-items:center;gap:1rem">
                                <button type="button" onclick="cambiarValor('noches', -1)"
                                        style="width:36px;height:36px;border-radius:50%;border:1.5px solid #DDD0C0;font-size:1.2rem;font-weight:700;color:#4A3728;background:#FDFAF5;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all 0.15s"
                                        onmouseover="this.style.borderColor='#B8935A'" onmouseout="this.style.borderColor='#DDD0C0'">−</button>
                                <span id="noches_display" style="font-size:1.75rem;font-weight:700;color:#1E1407;font-family:'Cormorant Garamond',serif;min-width:28px;text-align:center">1</span>
                                <input type="hidden" name="noches" id="noches" value="{{ old('noches', 1) }}">
                                <button type="button" onclick="cambiarValor('noches', 1)"
                                        style="width:36px;height:36px;border-radius:50%;border:1.5px solid #DDD0C0;font-size:1.2rem;font-weight:700;color:#4A3728;background:#FDFAF5;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all 0.15s"
                                        onmouseover="this.style.borderColor='#B8935A'" onmouseout="this.style.borderColor='#DDD0C0'">+</button>
                            </div>
                        </div>

                        {{-- Tarifa 1ª noche walk-in (solo visible para walkin) --}}
                        <div id="campo-precio-primera-noche" style="display:none;margin-bottom:1.25rem;background:#e8f7ef;border:1.5px solid #b0ddc4;border-radius:8px;padding:0.875rem">
                            <label style="display:block;font-size:0.72rem;font-weight:700;color:#1e5c38;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">
                                Tarifa 1ª noche (walk-in)
                            </label>
                            <div style="display:flex;align-items:center;gap:8px">
                                <span style="font-size:0.88rem;font-weight:700;color:#1e5c38">S/.</span>
                                <input type="number" step="0.01" min="0" name="precio_primera_noche" id="precio_primera_noche"
                                       style="width:100px;border:1.5px solid #b0ddc4;border-radius:6px;padding:7px 10px;font-size:0.88rem;font-weight:700;color:#1e5c38;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box"
                                       oninput="recalcularMontoWalkin()"
                                       onfocus="this.style.borderColor='#3E7155'" onblur="this.style.borderColor='#b0ddc4'">
                                <span id="precio-primera-nota" style="font-size:0.72rem;color:#3E7155"></span>
                            </div>
                            <p style="font-size:0.68rem;color:#3E7155;margin-top:5px;margin-bottom:0">
                                A partir de la 2ª noche se aplica el precio regular de la habitación.
                                El monto total se calcula automáticamente.
                            </p>
                        </div>

                        {{-- Fecha checkout --}}
                        <div id="campo-checkout-fecha" style="margin-bottom:1rem">
                            <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:6px">Fecha de check-out</label>
                            <div style="display:flex;gap:6px;margin-bottom:6px;flex-wrap:wrap">
                                <button type="button" onclick="sumarDias(1)"
                                        style="padding:4px 10px;font-size:0.7rem;font-weight:600;border:1.5px solid #DDD0C0;border-radius:999px;background:#FDFAF5;cursor:pointer;color:#4A3728;font-family:'DM Sans',sans-serif"
                                        onmouseover="this.style.borderColor='#B8935A';this.style.color='#B8935A'" onmouseout="this.style.borderColor='#DDD0C0';this.style.color='#4A3728'">+1 noche</button>
                                <button type="button" onclick="sumarDias(2)"
                                        style="padding:4px 10px;font-size:0.7rem;font-weight:600;border:1.5px solid #DDD0C0;border-radius:999px;background:#FDFAF5;cursor:pointer;color:#4A3728;font-family:'DM Sans',sans-serif"
                                        onmouseover="this.style.borderColor='#B8935A';this.style.color='#B8935A'" onmouseout="this.style.borderColor='#DDD0C0';this.style.color='#4A3728'">+2 noches</button>
                                <button type="button" onclick="sumarDias(7)"
                                        style="padding:4px 10px;font-size:0.7rem;font-weight:600;border:1.5px solid #DDD0C0;border-radius:999px;background:#FDFAF5;cursor:pointer;color:#4A3728;font-family:'DM Sans',sans-serif"
                                        onmouseover="this.style.borderColor='#B8935A';this.style.color='#B8935A'" onmouseout="this.style.borderColor='#DDD0C0';this.style.color='#4A3728'">+1 semana</button>
                            </div>
                            <input type="date" name="checkout_fecha" id="checkout_fecha"
                                   style="width:100%;border:1.5px solid #DDD0C0;border-radius:6px;padding:8px 10px;font-size:0.82rem;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box"
                                   value="{{ old('checkout_fecha') }}"
                                   onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                        </div>

                        {{-- Hora checkout --}}
                        <div>
                            <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Hora de check-out</label>
                            <input type="time" name="checkout_hora" id="checkout_hora"
                                   style="width:100%;border:1.5px solid #DDD0C0;border-radius:6px;padding:8px 10px;font-size:0.82rem;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box"
                                   value="{{ old('checkout_hora', '12:00') }}" required
                                   onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                        </div>
                    </div>

                    {{-- COLUMNA DERECHA: Resumen + Pago --}}
                    <div style="display:flex;flex-direction:column;gap:1rem">

                        {{-- Resumen --}}
                        <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.875rem;padding:1.5rem">
                            <div style="display:flex;align-items:center;gap:0.625rem;margin-bottom:1.125rem;padding-bottom:0.875rem;border-bottom:1px solid #EDE3D4">
                                <div style="width:34px;height:34px;background:#EDE3D4;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                                    <svg width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="#4A3728" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/>
                                    </svg>
                                </div>
                                <div>
                                    <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.05rem;font-weight:700;color:#1E1407">Resumen de la reserva</div>
                                </div>
                            </div>

                            <div style="background:#F5EFE6;border-radius:8px;padding:12px;margin-bottom:12px">
                                <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.15rem;font-weight:700;color:#1E1407" id="resumen-hab">—</div>
                                <div style="margin-top:6px">
                                    <span id="resumen-badge-tipo" style="display:inline-flex;align-items:center;gap:5px;font-size:0.68rem;font-weight:700;padding:2px 10px;border-radius:999px;background:#EDE3D4;color:#4A3728;border:1.5px solid #DDD0C0">
                                        <span id="resumen-badge-dot" style="width:5px;height:5px;border-radius:50%;background:#9B8C7A;flex-shrink:0"></span>
                                        <span id="resumen-badge-label">—</span>
                                    </span>
                                </div>
                            </div>

                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                                <div>
                                    <div style="font-size:0.65rem;color:#9B8C7A;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:2px">Check-in</div>
                                    <div style="font-size:0.85rem;font-weight:600;color:#1E1407" id="resumen-checkin">Hoy</div>
                                </div>
                                <div>
                                    <div style="font-size:0.65rem;color:#9B8C7A;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:2px">Check-out</div>
                                    <div style="font-size:0.85rem;font-weight:600;color:#1E1407" id="resumen-checkout">—</div>
                                </div>
                                <div id="resumen-noches-row">
                                    <div style="font-size:0.65rem;color:#9B8C7A;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:2px">Noches</div>
                                    <div style="font-size:0.85rem;font-weight:600;color:#1E1407" id="resumen-noches">1</div>
                                </div>
                                <div>
                                    <div style="font-size:0.65rem;color:#9B8C7A;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:2px">Huéspedes</div>
                                    <div style="font-size:0.85rem;font-weight:600;color:#1E1407" id="resumen-huespedes">1</div>
                                </div>
                            </div>

                            {{-- Early check-in notice --}}
                            <div id="early-checkin-row" style="display:none;margin-top:10px;background:#FEF9EC;border:1px solid #E8D5A0;border-radius:8px;padding:10px 12px">
                                <div style="display:flex;justify-content:space-between;align-items:center">
                                    <div>
                                        <div style="font-size:0.65rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#A07820;margin-bottom:2px">Early Check-in</div>
                                        <div style="font-size:0.78rem;color:#7a5800" id="early-checkin-desc"></div>
                                    </div>
                                    <div style="font-size:1rem;font-weight:700;color:#A07820" id="early-checkin-monto">+S/. 0</div>
                                </div>
                                <div style="margin-top:6px;padding-top:6px;border-top:1px solid #E8D5A0;display:flex;justify-content:space-between;align-items:center">
                                    <div style="font-size:0.72rem;color:#7a5800;font-weight:600">Total</div>
                                    <div style="font-size:0.9rem;font-weight:700;color:#A07820" id="early-checkin-total">S/. 0</div>
                                </div>
                            </div>
                        </div>

                        {{-- Pago --}}
                        <div style="background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.875rem;padding:1.5rem">
                            <div style="display:flex;align-items:center;gap:0.625rem;margin-bottom:1.125rem;padding-bottom:0.875rem;border-bottom:1px solid #EDE3D4">
                                <div style="width:34px;height:34px;background:#EDE3D4;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                                    <svg width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="#4A3728" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z"/>
                                    </svg>
                                </div>
                                <div style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.05rem;font-weight:700;color:#1E1407">Método de pago</div>
                            </div>

                            {{-- Comisión + taxista paga (solo visible cuando tipo = taxi) --}}
                            <input type="hidden" name="comision_taxi" id="comision_taxi" value="{{ old('comision_taxi', 0) }}">
                            <input type="hidden" name="taxista_paga" id="taxista_paga" value="0">
                            <input type="hidden" name="taxista_id" id="taxista_id" value="">
                            <input type="hidden" name="comision_metodo" id="comision_metodo" value="{{ old('comision_metodo', 'efectivo') }}">
                            <div id="campo-comision-taxi" style="display:none;margin-bottom:1rem;background:#fce4ec;border:1.5px solid #f48fb1;border-radius:8px;padding:0.75rem 0.875rem">
                                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.5rem">
                                    <span style="font-size:0.72rem;font-weight:700;color:#8c2240;text-transform:uppercase;letter-spacing:0.06em">🚕 Comisión al taxista</span>
                                    <span id="comision-taxi-display" style="font-size:1rem;font-weight:700;color:#8c2240">S/. 0.00</span>
                                </div>
                                {{-- Cómo se le paga la comisión: puede no ser el mismo medio
                                     con que paga el huésped (paga con Yape y al taxista se le
                                     da efectivo, o al revés). Solo el efectivo sale del cajón. --}}
                                <div id="bloque-comision-metodo" style="margin-bottom:0.5rem">
                                    <div style="font-size:0.68rem;font-weight:700;color:#8c2240;margin-bottom:4px">¿Cómo se le paga la comisión?</div>
                                    <div style="display:flex;gap:6px">
                                        @foreach(\App\Models\Gasto::METODOS as $val => $lab)
                                            <button type="button" class="com-metodo-btn" data-val="{{ $val }}" onclick="elegirMetodoComision('{{ $val }}')"
                                                    style="flex:1;padding:7px 6px;border:1.5px solid #f48fb1;border-radius:6px;background:#fff;color:#8c2240;font-size:0.78rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif">
                                                {{ $lab }}
                                            </button>
                                        @endforeach
                                    </div>
                                    <p style="font-size:0.66rem;color:#8c2240;margin:4px 0 0;line-height:1.4">
                                        Puede ser distinto de cómo paga el huésped. Solo lo pagado en efectivo se descuenta del cajón.
                                    </p>
                                </div>
                                <p id="nota-comision-retenida" style="display:none;font-size:0.66rem;color:#8c2240;margin:0 0 0.5rem;line-height:1.4">
                                    El taxista se queda su comisión de lo que cobró: se registra por el mismo medio con que entrega el resto.
                                </p>

                                {{-- Toggle: el taxista paga --}}
                                <div style="margin-bottom:0.5rem">
                                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;padding:6px 0">
                                        <input type="checkbox" id="taxista-paga-check" onchange="toggleTaxistaPaga()"
                                               style="accent-color:#8c2240;width:15px;height:15px;cursor:pointer">
                                        <span style="font-size:0.72rem;font-weight:700;color:#8c2240;text-transform:uppercase;letter-spacing:0.06em">El taxista paga directamente</span>
                                    </label>
                                </div>
                                {{-- Selector de taxista (visible al marcar el toggle) --}}
                                <div id="bloque-taxista-selector" style="display:none;margin-bottom:0.5rem">
                                    <label style="font-size:0.68rem;font-weight:700;color:#8c2240;display:block;margin-bottom:3px">Taxista</label>
                                    <select id="taxista_id_select" onchange="document.getElementById('taxista_id').value=this.value"
                                            style="width:100%;border:1.5px solid #f48fb1;border-radius:6px;padding:6px 8px;font-size:0.82rem;color:#8c2240;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box"
                                            onfocus="this.style.borderColor='#8c2240'" onblur="this.style.borderColor='#f48fb1'">
                                        <option value="">— Seleccionar taxista —</option>
                                        @foreach($taxistas as $t)
                                            <option value="{{ $t->id }}">{{ $t->nombre }}{{ $t->placa ? ' · ' . $t->placa : '' }}</option>
                                        @endforeach
                                    </select>
                                    <p style="font-size:0.68rem;color:#8c2240;margin-top:4px;margin-bottom:0;line-height:1.5">
                                        Se registra el precio completo (<strong id="bruto-taxista-display">S/. 0.00</strong>) como ingreso
                                        y la comisión como gasto. A la caja entran
                                        <strong id="neto-taxista-display">S/. 0.00</strong>, que es lo que el taxista entrega.
                                    </p>
                                </div>
                                {{-- Descuento al huésped (visible cuando el taxista NO paga) --}}
                                <div id="bloque-descuento-huesped" style="display:flex;align-items:center;gap:8px">
                                    <label style="font-size:0.68rem;font-weight:700;color:#8c2240;white-space:nowrap">Descuento al huésped (S/.)</label>
                                    <input type="number" id="descuento-taxi" min="0" step="0.01" placeholder="0.00" value="{{ old('_descuento_taxi', 0) }}"
                                           style="width:90px;border:1.5px solid #f48fb1;border-radius:6px;padding:5px 8px;font-size:0.88rem;font-weight:700;color:#8c2240;font-family:'DM Sans',sans-serif;background:#fff;text-align:center"
                                           oninput="actualizarDescuentoTaxi()"
                                           onfocus="this.style.borderColor='#8c2240'" onblur="this.style.borderColor='#f48fb1'">
                                </div>
                                <p id="descuento-nota" style="font-size:0.68rem;color:#8c2240;margin-top:4px;margin-bottom:0">El descuento reduce el cobro al huésped y la comisión del taxista por igual</p>
                            </div>

                            <input type="hidden" name="metodo_pago" id="metodo_pago" value="{{ old('metodo_pago') }}">
                            <div style="display:flex;gap:6px;margin-bottom:1.125rem">
                                <button type="button" onclick="seleccionarPago('efectivo')" data-pago="efectivo"
                                        class="pago-btn"
                                        style="flex:1;padding:10px 6px;border-radius:8px;border:1.5px solid #DDD0C0;font-weight:600;font-size:0.75rem;color:#4A3728;background:#FDFAF5;cursor:pointer;transition:all 0.15s;font-family:'DM Sans',sans-serif">
                                    💵 Efectivo
                                </button>
                                <button type="button" onclick="seleccionarPago('yape_plin')" data-pago="yape_plin"
                                        class="pago-btn"
                                        style="flex:1;padding:10px 6px;border-radius:8px;border:1.5px solid #DDD0C0;font-weight:600;font-size:0.75rem;color:#4A3728;background:#FDFAF5;cursor:pointer;transition:all 0.15s;font-family:'DM Sans',sans-serif">
                                    📱 Yape
                                </button>
                                <button type="button" onclick="seleccionarPago('pos')" data-pago="pos"
                                        class="pago-btn"
                                        style="flex:1;padding:10px 6px;border-radius:8px;border:1.5px solid #DDD0C0;font-weight:600;font-size:0.75rem;color:#4A3728;background:#FDFAF5;cursor:pointer;transition:all 0.15s;font-family:'DM Sans',sans-serif">
                                    💳 POS
                                </button>
                            </div>

                            <div style="margin-bottom:0.875rem">
                                <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Monto cancelado (S/.)</label>
                                <input type="number" step="0.01" name="monto_cancelado" id="monto_cancelado"
                                       style="width:100%;border:1.5px solid #DDD0C0;border-radius:6px;padding:8px 10px;font-size:0.82rem;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box"
                                       value="{{ old('monto_cancelado') }}"
                                       onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                                <p id="monto-fijo-nota" style="display:none;font-size:0.68rem;color:#9B8C7A;margin-top:3px;margin-bottom:0">Monto fijo según tarifa</p>
                            </div>

                            {{-- Segundo pago opcional (split: yape + efectivo, etc.) --}}
                            <div id="segundo-pago-wrap" style="margin-bottom:0.875rem;display:{{ old('metodo_pago_2') ? 'block' : 'none' }};border:1px dashed #DDD0C0;border-radius:8px;padding:0.875rem;background:#fff">
                                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
                                    <span style="font-size:0.7rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em">Segundo método</span>
                                    <button type="button" onclick="toggleSegundoPago(false)" style="background:none;border:none;color:#A6375A;cursor:pointer;font-size:0.78rem;font-weight:600">Quitar</button>
                                </div>
                                <input type="hidden" name="metodo_pago_2" id="metodo_pago_2" value="{{ old('metodo_pago_2') }}">
                                <div style="display:flex;gap:6px;margin-bottom:8px">
                                    @foreach(['efectivo' => '💵 Efectivo', 'yape_plin' => '📱 Yape', 'pos' => '💳 POS'] as $val => $label)
                                        <button type="button" onclick="seleccionarPago2('{{ $val }}')" data-pago="{{ $val }}"
                                                class="pago2-btn"
                                                style="flex:1;padding:8px 6px;border-radius:7px;border:1.5px solid {{ old('metodo_pago_2') === $val ? '#B8935A' : '#DDD0C0' }};font-weight:600;font-size:0.72rem;color:{{ old('metodo_pago_2') === $val ? '#A07820' : '#4A3728' }};background:{{ old('metodo_pago_2') === $val ? '#FEF9EC' : '#FDFAF5' }};cursor:pointer;font-family:'DM Sans',sans-serif">
                                            {{ $label }}
                                        </button>
                                    @endforeach
                                </div>
                                <label style="display:block;font-size:0.68rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:4px">Monto del segundo pago (S/.)</label>
                                <input type="number" step="0.01" min="0.01" name="monto_pago_2" id="monto_pago_2"
                                       value="{{ old('monto_pago_2') }}" placeholder="0.00"
                                       style="width:100%;border:1.5px solid #DDD0C0;border-radius:6px;padding:8px 10px;font-size:0.82rem;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box"
                                       onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                            </div>

                            <div id="agregar-segundo-pago" style="margin-bottom:0.875rem;display:{{ old('metodo_pago_2') ? 'none' : 'block' }}">
                                <button type="button" onclick="toggleSegundoPago(true)"
                                        style="background:none;border:1px dashed #B8935A;color:#A07820;padding:7px 12px;border-radius:7px;font-size:0.75rem;font-weight:600;cursor:pointer;font-family:'DM Sans',sans-serif">
                                    + Agregar segundo método de pago
                                </button>
                            </div>

                            <div style="margin-bottom:0.875rem">
                                <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Tipo de deuda</label>
                                <select name="tipo_deuda"
                                        style="width:100%;border:1.5px solid #DDD0C0;border-radius:6px;padding:8px 10px;font-size:0.82rem;background:#fff;color:#1E1407;font-family:'DM Sans',sans-serif"
                                        onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                                    <option value="cliente_debe" {{ old('tipo_deuda') === 'cliente_debe' ? 'selected' : '' }}>El cliente debe</option>
                                    <option value="hotel_debe" {{ old('tipo_deuda') === 'hotel_debe' ? 'selected' : '' }}>El hotel debe</option>
                                </select>
                            </div>

                            <div style="margin-bottom:1.125rem">
                                <label style="display:block;font-size:0.72rem;font-weight:700;color:#4A3728;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:5px">Monto deuda (S/.)</label>
                                <input type="number" step="0.01" name="monto_deuda" id="monto_deuda"
                                       style="width:100%;border:1.5px solid #DDD0C0;border-radius:6px;padding:8px 10px;font-size:0.82rem;color:#1E1407;font-family:'DM Sans',sans-serif;background:#fff;box-sizing:border-box"
                                       value="{{ old('monto_deuda') }}"
                                       oninput="actualizarPendiente()"
                                       onfocus="this.style.borderColor='#B8935A'" onblur="this.style.borderColor='#DDD0C0'">
                            </div>

                            <div id="resumen-pendiente" style="display:none;background:#fff7ed;border:1px solid #fdba74;border-radius:8px;padding:10px 12px;margin-bottom:1rem;justify-content:space-between;align-items:center">
                                <span style="font-size:0.82rem;font-weight:600;color:#c2410c">Pendiente de pago</span>
                                <span id="pendiente-valor" style="font-size:1rem;font-weight:700;color:#c2410c">S/. 0.00</span>
                            </div>

                            <div style="display:flex;gap:10px;align-items:center">
                                <a href="{{ route('clientes.index') }}"
                                   style="flex:1;text-align:center;padding:10px;border:1.5px solid #DDD0C0;border-radius:8px;font-weight:600;color:#9B8C7A;text-decoration:none;font-size:0.82rem;font-family:'DM Sans',sans-serif">
                                    Cancelar
                                </a>
                                <button type="submit"
                                        style="flex:2;padding:10px;background:#3E7155;color:#fff;border:none;border-radius:8px;font-weight:700;font-size:0.9rem;cursor:pointer;font-family:'DM Sans',sans-serif;transition:background 0.15s"
                                        onmouseover="this.style.background='#2e5540'" onmouseout="this.style.background='#3E7155'">
                                    Guardar Check-in
                                </button>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

        </form>
    </div>

    <script>
        const COLORES = {
            walkin:  { ring: 'ring-green-500',  bg: 'bg-green-100',  border: 'border-green-500',  label: 'Walk-in'   },
            booking: { ring: 'ring-blue-500',   bg: 'bg-blue-100',   border: 'border-blue-500',   label: 'Booking'   },
            taxi:    { ring: 'ring-pink-500',   bg: 'bg-pink-100',   border: 'border-pink-500',   label: 'Taxi'      },
            horas:   { ring: 'ring-yellow-500', bg: 'bg-yellow-100', border: 'border-yellow-500', label: 'Por Horas' },
        };

        const BADGE_COLORES = {
            walkin:  { bg: '#d6f0e2', color: '#1e5c38', border: '#3E7155' },
            booking: { bg: '#d4e6f7', color: '#1a3d6e', border: '#2D5F8A' },
            taxi:    { bg: '#fce4ec', color: '#8c2240', border: '#A6375A' },
            horas:   { bg: '#fef4cc', color: '#7a5800', border: '#A07820' },
        };

        const PRECIO_KEY = {
            walkin:  'precioNoche',
            booking: 'precioNoche',
            taxi:    'precioTaxi',
            horas:   'precioHora',
        };

        function getPrecioKey(tipo) {
            if (tipo === 'horas') {
                const h = new Date().getHours();
                return (h >= 19 || h < 7) ? 'precioHoraNoche' : 'precioHora';
            }
            return PRECIO_KEY[tipo] || 'precioNoche';
        }

        function formatFecha(dateStr) {
            if (!dateStr) return '—';
            const meses = ['ene','feb','mar','abr','may','jun','jul','ago','sep','oct','nov','dic'];
            const [y, m, d] = dateStr.split('-');
            return `${parseInt(d)} ${meses[parseInt(m)-1]} ${y}`;
        }

        function seleccionarTipo(tipo) {
            document.getElementById('tipo_llegada').value = tipo;

            document.querySelectorAll('.boton-tipo').forEach(b => {
                b.style.boxShadow = '';
                b.style.transform = '';
                b.style.borderWidth = '2px';
                b.style.opacity = '0.7';
            });
            event.currentTarget.style.borderWidth = '3px';
            event.currentTarget.style.opacity = '1';
            event.currentTarget.style.boxShadow = '0 4px 16px rgba(30,20,7,0.12)';

            document.getElementById('etiqueta-tipo').textContent = '· ' + COLORES[tipo].label;

            document.getElementById('campo-comision-taxi').style.display = tipo === 'taxi' ? 'block' : 'none';
            if (tipo !== 'taxi') {
                document.getElementById('comision_taxi').value = '0';
                document.getElementById('descuento-taxi').value = '0';
                document.getElementById('taxista_paga').value = '0';
                document.getElementById('taxista_id').value = '';
                document.getElementById('taxista-paga-check').checked = false;
                document.getElementById('bloque-taxista-selector').style.display = 'none';
                document.getElementById('bloque-descuento-huesped').style.display = 'flex';
                document.getElementById('descuento-nota').style.display = 'block';
                document.getElementById('bloque-comision-metodo').style.display = 'block';
                document.getElementById('nota-comision-retenida').style.display = 'none';
                elegirMetodoComision('efectivo');
                _taxiPrecioBase = 0; _taxiComisionBase = 0;
            }

            const precioKey = getPrecioKey(tipo);
            document.querySelectorAll('.hab-card').forEach(card => {
                const precios = {
                    precioNoche:     parseFloat(card.dataset.precioNoche)     || 0,
                    precioTaxi:      parseFloat(card.dataset.precioTaxi)      || 0,
                    precioHora:      parseFloat(card.dataset.precioHora)      || 0,
                    precioHoraNoche: parseFloat(card.dataset.precioHoraNoche) || parseFloat(card.dataset.precioHora) || 0,
                };
                const precio = precios[precioKey];
                const label  = tipo === 'horas' ? '/ hr' : '/ noche';
                card.querySelector('.precio-display').textContent = precio.toFixed(2) + ' S/. ' + label;
            });

            document.getElementById('paso-1').classList.add('hidden');
            document.getElementById('paso-2').classList.remove('hidden');

            @if(old('habitacion_id'))
                document.getElementById('paso-3').classList.remove('hidden');
            @endif
        }

        function actualizarResumenBadge(el) {
            const badge = document.getElementById('resumen-badge-tipo');
            const dot   = document.getElementById('resumen-badge-dot');
            const label = document.getElementById('resumen-badge-label');
            badge.style.background   = el.dataset.tipoBg     || '#EDE3D4';
            badge.style.color        = el.dataset.tipoColor   || '#4A3728';
            badge.style.borderColor  = el.dataset.tipoBorder  || '#DDD0C0';
            dot.style.background     = el.dataset.tipoDot     || '#9B8C7A';
            label.textContent        = el.dataset.tipoLabel   || el.dataset.tipo || '—';
        }

        const EARLY_RATE = 5;
        const EARLY_CUTOFF = 13; // 1 PM

        function calcularEarlyFee() {
            const tipo = document.getElementById('tipo_llegada').value;
            if (tipo === 'horas') return 0;
            const now = new Date();
            const h = now.getHours();
            const m = now.getMinutes();
            if (h < 7 || h >= EARLY_CUTOFF) return 0;
            const minutosRestantes = (EARLY_CUTOFF * 60) - (h * 60 + m);
            return Math.ceil(minutosRestantes / 60) * EARLY_RATE;
        }

        function actualizarEarlyCheckin(basePrice) {
            const fee = calcularEarlyFee();
            document.getElementById('early_checkin_fee').value = fee.toFixed(2);
            const row = document.getElementById('early-checkin-row');
            if (fee > 0) {
                const horas = fee / EARLY_RATE;
                document.getElementById('early-checkin-desc').textContent =
                    horas + 'h antes de la 1:00 PM · S/. ' + EARLY_RATE + '/hora';
                document.getElementById('early-checkin-monto').textContent = '+S/. ' + fee.toFixed(2);
                document.getElementById('early-checkin-total').textContent = 'S/. ' + (basePrice + fee).toFixed(2);
                row.style.display = 'block';
            } else {
                row.style.display = 'none';
            }
            return fee;
        }

        function seleccionarHabitacion(id, el) {
            _desayunoTotal = 0; // reset so actualizarDesayunoTotal() re-adds at end
            document.getElementById('habitacion_id').value = id;

            document.querySelectorAll('.hab-card').forEach(c => {
                c.style.borderColor    = '#DDD0C0';
                c.style.borderTopColor = c.dataset.tipoDot || '#B8935A';
                c.style.background     = '#FDFAF5';
                c.style.boxShadow      = '0 1px 4px rgba(30,20,7,0.05)';
                c.style.transform      = '';
            });
            el.style.borderColor    = '#3E7155';
            el.style.borderTopColor = '#3E7155';
            el.style.background     = '#e8f7ef';
            el.style.boxShadow      = '0 6px 20px rgba(62,113,85,0.18)';
            el.style.transform      = 'translateY(-3px)';

            const tipo = document.getElementById('tipo_llegada').value;
            const precioKey = getPrecioKey(tipo);
            const precios = {
                precioNoche:     parseFloat(el.dataset.precioNoche)     || 0,
                precioTaxi:      parseFloat(el.dataset.precioTaxi)      || 0,
                precioHora:      parseFloat(el.dataset.precioHora)      || 0,
                precioHoraNoche: parseFloat(el.dataset.precioHoraNoche) || parseFloat(el.dataset.precioHora) || 0,
            };
            const basePrice = precios[precioKey];
            const earlyFee  = actualizarEarlyCheckin(basePrice);

            // Walk-in: guardar precio base y mostrar campo de tarifa especial 1ª noche
            const campoPrimera = document.getElementById('campo-precio-primera-noche');
            if (tipo === 'walkin') {
                _walkinPrecioNoche = basePrice;
                campoPrimera.style.display = 'block';
                const inputPrimera = document.getElementById('precio_primera_noche');
                if (!inputPrimera.value || parseFloat(inputPrimera.value) === 0) {
                    inputPrimera.value = basePrice.toFixed(2);
                }
                recalcularMontoWalkin();
            } else {
                campoPrimera.style.display = 'none';
                document.getElementById('precio_primera_noche').value = '';
                _walkinPrecioNoche = 0;
                document.getElementById('monto_cancelado').value = (basePrice + earlyFee + _desayunoTotal).toFixed(2);
            }

            fijarMonto(tipo === 'booking');

            if (tipo === 'taxi') {
                _taxiPrecioBase   = basePrice;
                _taxiComisionBase = parseFloat(el.dataset.comisionTaxi) || 0;
                document.getElementById('descuento-taxi').value = '0';
                document.getElementById('comision_taxi').value = _taxiComisionBase.toFixed(2);
                document.getElementById('comision-taxi-display').textContent = 'S/. ' + _taxiComisionBase.toFixed(2);
            }

            const esHoras = tipo === 'horas';
            document.getElementById('campo-email').style.display          = esHoras ? 'none' : 'block';
            document.getElementById('campo-noches').style.display         = esHoras ? 'none' : 'block';
            document.getElementById('campo-checkout-fecha').style.display = esHoras ? 'none' : 'block';

            if (esHoras) {
                const ahora = new Date();
                ahora.setHours(ahora.getHours() + 3);
                const hh = String(ahora.getHours()).padStart(2, '0');
                const mm = String(ahora.getMinutes()).padStart(2, '0');
                document.querySelector('[name="checkout_hora"]').value = `${hh}:${mm}`;

                const hoy = new Date();
                const yyyy = hoy.getFullYear();
                const mo = String(hoy.getMonth() + 1).padStart(2, '0');
                const dd = String(hoy.getDate()).padStart(2, '0');
                document.getElementById('checkout_fecha').value = `${yyyy}-${mo}-${dd}`;
                document.getElementById('monto_cancelado').value = (basePrice + _desayunoTotal).toFixed(2);
                document.getElementById('early-checkin-row').style.display = 'none';
                document.getElementById('early_checkin_fee').value = '0';
            }

            document.getElementById('resumen-hab').textContent = `Habitación ${el.dataset.numero}`;
            actualizarResumenBadge(el);

            const hoyDate = new Date();
            const cy = hoyDate.getFullYear();
            const cm = String(hoyDate.getMonth() + 1).padStart(2, '0');
            const cd = String(hoyDate.getDate()).padStart(2, '0');
            document.getElementById('resumen-checkin').textContent = formatFecha(`${cy}-${cm}-${cd}`);

            const checkoutVal = document.getElementById('checkout_fecha').value;
            document.getElementById('resumen-checkout').textContent = checkoutVal ? formatFecha(checkoutVal) : '—';

            document.getElementById('paso-3').classList.remove('hidden');
            document.getElementById('paso-3').scrollIntoView({ behavior: 'smooth', block: 'start' });
            actualizarDesayunoTotal();
        }

        function limpiarCamposCliente() {
            document.getElementById('nombre').value       = '';
            document.getElementById('nacionalidad').value = 'Peruana';
            onNacionalidadChange(document.getElementById('nacionalidad'));
            document.getElementById('email').value        = '';
            document.getElementById('wa-numero').value = '';
            syncWhatsapp();
        }

        let buscarTimeout = null;
        function buscarCliente(dni) {
            clearTimeout(buscarTimeout);
            const estado = document.getElementById('dni-estado');
            programarBusquedaReserva();
            if (dni.length < 8) { estado.textContent = ''; limpiarCamposCliente(); return; }

            buscarTimeout = setTimeout(() => {
                fetch(`{{ route('clientes.buscarDni') }}?dni=${encodeURIComponent(dni)}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(r => r.json())
                .then(data => {
                    if (data.encontrado) {
                        const c = data.cliente;
                        document.getElementById('nombre').value = c.nombre || '';
                        document.getElementById('email').value  = c.email || '';
                        // Nationality select
                        const nacSel  = document.getElementById('nacionalidad');
                        const nacVal  = c.nacionalidad || 'Peruana';
                        const nacOpt  = [...nacSel.options].find(o => o.value.toLowerCase() === nacVal.toLowerCase());
                        nacSel.value  = nacOpt ? nacOpt.value : 'Peruana';
                        onNacionalidadChange(nacSel);
                        // WhatsApp: strip stored prefix, show local number
                        const waFull  = c.whatsapp || '';
                        const waMatch = waFull.match(/^(\+\d+)\s*(.*)/);
                        document.getElementById('wa-numero').value = waMatch ? waMatch[2] : waFull;
                        syncWhatsapp();
                        if (c.tipo_documento) {
                            document.getElementById('tipo_documento').value = c.tipo_documento;
                        }
                        estado.innerHTML = '<span style="color:#3E7155;font-weight:600;font-size:0.75rem">✓ Cliente encontrado — datos rellenados</span>';
                    } else {
                        limpiarCamposCliente();
                        estado.innerHTML = '<span style="color:#9B8C7A;font-size:0.75rem">Cliente nuevo — rellena los datos manualmente</span>';
                    }
                });
            }, 400);
        }

        function cambiarValor(campo, delta) {
            const input = document.getElementById(campo);
            const display = document.getElementById(campo + '_display');
            let val = parseInt(input.value) || 1;
            val = Math.max(1, val + delta);
            input.value = val;
            display.textContent = val;
            if (campo === 'noches') {
                actualizarCheckout();
                document.getElementById('resumen-noches').textContent = val;
                recalcularMontoWalkin();
            }
            if (campo === 'num_huespedes') {
                document.getElementById('resumen-huespedes').textContent = val;
            }
        }

        function actualizarCheckout() {
            const noches = parseInt(document.getElementById('noches').value);
            if (!noches || noches < 1) return;
            const hoy = new Date();
            hoy.setDate(hoy.getDate() + noches);
            const yyyy = hoy.getFullYear();
            const mm   = String(hoy.getMonth() + 1).padStart(2, '0');
            const dd   = String(hoy.getDate()).padStart(2, '0');
            const dateStr = `${yyyy}-${mm}-${dd}`;
            document.getElementById('checkout_fecha').value = dateStr;
            document.getElementById('resumen-checkout').textContent = formatFecha(dateStr);
        }

        function sumarDias(dias) {
            const input = document.getElementById('checkout_fecha');
            const base = input.value ? new Date(input.value + 'T12:00:00') : new Date();
            base.setDate(base.getDate() + dias);
            const yyyy = base.getFullYear();
            const mm   = String(base.getMonth() + 1).padStart(2, '0');
            const dd   = String(base.getDate()).padStart(2, '0');
            const dateStr = `${yyyy}-${mm}-${dd}`;
            input.value = dateStr;
            document.getElementById('resumen-checkout').textContent = formatFecha(dateStr);
        }

        let _taxiPrecioBase    = 0;
        let _taxiComisionBase  = 0;
        let _walkinPrecioNoche = 0;
        let _desayunoTotal     = 0;

        function calcularDesayunoTotal() {
            if (document.getElementById('desayuno').value !== '1') return 0;
            const qty    = parseInt(document.getElementById('desayuno_cantidad').value)  || 0;
            const precio = parseFloat(document.getElementById('desayuno_precio').value)  || 0;
            const agrand = parseInt(document.getElementById('desayuno_agrandado').value) || 0;
            return (qty * precio) + (agrand * 10);
        }

        function actualizarDesayunoTotal() {
            const newTotal = calcularDesayunoTotal();
            const diff     = newTotal - _desayunoTotal;
            if (diff !== 0) {
                const inp = document.getElementById('monto_cancelado');
                inp.value = (Math.max(0, (parseFloat(inp.value) || 0) + diff)).toFixed(2);
            }
            _desayunoTotal = newTotal;
            const row = document.getElementById('desayuno-total-row');
            const disp = document.getElementById('desayuno-total-display');
            if (newTotal > 0) {
                row.style.display = 'flex';
                disp.textContent = 'S/. ' + newTotal.toFixed(2);
            } else {
                row.style.display = 'none';
                disp.textContent = 'S/. 0.00';
            }
        }

        function recalcularMontoWalkin() {
            const tipo = document.getElementById('tipo_llegada').value;
            if (tipo !== 'walkin') return;
            const noches        = parseInt(document.getElementById('noches').value) || 1;
            const precioPrimera = parseFloat(document.getElementById('precio_primera_noche').value) || _walkinPrecioNoche;
            const earlyFee      = parseFloat(document.getElementById('early_checkin_fee').value) || 0;
            const total         = precioPrimera + Math.max(0, noches - 1) * _walkinPrecioNoche + earlyFee;
            document.getElementById('monto_cancelado').value = (total + _desayunoTotal).toFixed(2);
            // nota informativa
            const nota = document.getElementById('precio-primera-nota');
            if (noches > 1 && _walkinPrecioNoche > 0) {
                nota.textContent = `+ ${noches - 1} noche${noches - 1 !== 1 ? 's' : ''} × S/. ${_walkinPrecioNoche.toFixed(2)} = S/. ${total.toFixed(2)} total`;
            } else {
                nota.textContent = '';
            }
        }

        function elegirMetodoComision(metodo) {
            document.getElementById('comision_metodo').value = metodo;
            document.querySelectorAll('.com-metodo-btn').forEach(function (b) {
                const activo = b.dataset.val === metodo;
                b.style.background  = activo ? '#8c2240' : '#fff';
                b.style.color       = activo ? '#fff' : '#8c2240';
                b.style.borderColor = activo ? '#8c2240' : '#f48fb1';
            });
        }
        document.addEventListener('DOMContentLoaded', function () {
            elegirMetodoComision(document.getElementById('comision_metodo').value || 'efectivo');
        });

        function toggleTaxistaPaga() {
            const checked = document.getElementById('taxista-paga-check').checked;
            document.getElementById('taxista_paga').value = checked ? '1' : '0';
            // Si el taxista se queda la comisión, no hay nada que pagarle aparte.
            document.getElementById('bloque-comision-metodo').style.display = checked ? 'none' : 'block';
            document.getElementById('nota-comision-retenida').style.display = checked ? 'block' : 'none';
            document.getElementById('bloque-taxista-selector').style.display = checked ? 'block' : 'none';
            document.getElementById('bloque-descuento-huesped').style.display = checked ? 'none' : 'flex';
            document.getElementById('descuento-nota').style.display = checked ? 'none' : 'block';

            if (checked) {
                /* Se registra lo que pagó el HUÉSPED (bruto), nunca el monto ya
                   descontado: la comisión se registra aparte como gasto. Si se
                   guardara el neto y además el gasto, la comisión se restaría
                   dos veces y la caja quedaría por encima de lo esperado. */
                const neto = Math.max(0, _taxiPrecioBase - _taxiComisionBase);
                document.getElementById('monto_cancelado').value = (_taxiPrecioBase + _desayunoTotal).toFixed(2);
                document.getElementById('comision_taxi').value = _taxiComisionBase.toFixed(2);
                document.getElementById('comision-taxi-display').textContent = 'S/. ' + _taxiComisionBase.toFixed(2);
                document.getElementById('neto-taxista-display').textContent = 'S/. ' + neto.toFixed(2);
                document.getElementById('bruto-taxista-display').textContent = 'S/. ' + _taxiPrecioBase.toFixed(2);
            } else {
                document.getElementById('taxista_id').value = '';
                document.getElementById('taxista_id_select').value = '';
                document.getElementById('descuento-taxi').value = '0';
                actualizarDescuentoTaxi();
            }
        }

        function actualizarDescuentoTaxi() {
            const descuento = Math.max(0, parseFloat(document.getElementById('descuento-taxi').value) || 0);
            const comisionEfectiva = Math.max(0, _taxiComisionBase - descuento);
            const montoEfectivo    = Math.max(0, _taxiPrecioBase   - descuento);
            document.getElementById('comision_taxi').value             = comisionEfectiva.toFixed(2);
            document.getElementById('comision-taxi-display').textContent = 'S/. ' + comisionEfectiva.toFixed(2);
            document.getElementById('monto_cancelado').value           = (montoEfectivo + _desayunoTotal).toFixed(2);
        }

        function fijarMonto(_editable) {
            const input = document.getElementById('monto_cancelado');
            input.readOnly = false;
            input.style.background = '#fff';
            input.style.color      = '#1E1407';
            input.style.cursor     = '';
            document.getElementById('monto-fijo-nota').style.display = 'none';
        }

        function seleccionarPago(metodo) {
            document.getElementById('metodo_pago').value = metodo;
            document.querySelectorAll('.pago-btn').forEach(btn => {
                const activo = btn.dataset.pago === metodo;
                btn.style.borderColor = activo ? '#B8935A' : '#DDD0C0';
                btn.style.background  = activo ? '#FEF9EC' : '#FDFAF5';
                btn.style.color       = activo ? '#A07820' : '#4A3728';
            });
        }

        function actualizarPendiente() {
            const deuda = parseFloat(document.getElementById('monto_deuda').value) || 0;
            const bloque = document.getElementById('resumen-pendiente');
            if (deuda > 0) {
                bloque.style.display = 'flex';
                document.getElementById('pendiente-valor').textContent = 'S/. ' + deuda.toFixed(2);
            } else {
                bloque.style.display = 'none';
            }
        }

        const pagoOld = '{{ old('metodo_pago') }}';
        if (pagoOld) seleccionarPago(pagoOld);

        function seleccionarPago2(metodo) {
            document.getElementById('metodo_pago_2').value = metodo;
            document.querySelectorAll('.pago2-btn').forEach(btn => {
                const activo = btn.dataset.pago === metodo;
                btn.style.borderColor = activo ? '#B8935A' : '#DDD0C0';
                btn.style.background  = activo ? '#FEF9EC' : '#FDFAF5';
                btn.style.color       = activo ? '#A07820' : '#4A3728';
            });
        }
        function toggleSegundoPago(mostrar) {
            document.getElementById('segundo-pago-wrap').style.display = mostrar ? 'block' : 'none';
            document.getElementById('agregar-segundo-pago').style.display = mostrar ? 'none' : 'block';
            if (!mostrar) {
                document.getElementById('metodo_pago_2').value = '';
                document.getElementById('monto_pago_2').value = '';
                document.querySelectorAll('.pago2-btn').forEach(btn => {
                    btn.style.borderColor = '#DDD0C0';
                    btn.style.background  = '#FDFAF5';
                    btn.style.color       = '#4A3728';
                });
            }
        }

        function volver() {
            document.getElementById('paso-1').classList.remove('hidden');
            document.getElementById('paso-2').classList.add('hidden');
            document.getElementById('paso-3').classList.add('hidden');
            document.getElementById('habitacion_id').value = '';
            document.getElementById('tipo_llegada').value = '';
            document.getElementById('campo-comision-taxi').style.display = 'none';
            document.getElementById('comision_taxi').value = '0';
            document.querySelectorAll('.boton-tipo').forEach(b => {
                b.style.opacity = '1';
                b.style.borderWidth = '2px';
                b.style.boxShadow = '';
                b.style.transform = '';
            });
        }

        (function() {
            const tipoOld = '{{ old('tipo_llegada', request('tipo')) }}';
            const habOld  = '{{ old('habitacion_id') }}';
            if (tipoOld) {
                document.getElementById('tipo_llegada').value = tipoOld;
                document.getElementById('etiqueta-tipo').textContent = '· ' + (COLORES[tipoOld]?.label || tipoOld);
                document.getElementById('campo-comision-taxi').style.display = tipoOld === 'taxi' ? 'block' : 'none';
                fijarMonto(tipoOld === 'booking');

                const precioKey = getPrecioKey(tipoOld);
                document.querySelectorAll('.hab-card').forEach(card => {
                    const precios = {
                        precioNoche:     parseFloat(card.dataset.precioNoche)     || 0,
                        precioTaxi:      parseFloat(card.dataset.precioTaxi)      || 0,
                        precioHora:      parseFloat(card.dataset.precioHora)      || 0,
                        precioHoraNoche: parseFloat(card.dataset.precioHoraNoche) || parseFloat(card.dataset.precioHora) || 0,
                    };
                    const precio = precios[precioKey];
                    const label  = tipoOld === 'horas' ? '/ hr' : '/ noche';
                    card.querySelector('.precio-display').textContent = precio.toFixed(2) + ' S/. ' + label;
                });

                document.getElementById('paso-1').classList.add('hidden');
                document.getElementById('paso-2').classList.remove('hidden');

                if (habOld) {
                    document.getElementById('paso-3').classList.remove('hidden');
                    const card = document.querySelector(`.hab-card[data-id="${habOld}"]`);
                    if (card) {
                        card.style.borderColor = '#3E7155';
                        card.style.borderTopColor = '#3E7155';
                        card.style.background = '#e8f7ef';

                        document.getElementById('resumen-hab').textContent = `Habitación ${card.dataset.numero}`;
                        actualizarResumenBadge(card);

                        const hoyDate = new Date();
                        const cy = hoyDate.getFullYear();
                        const cm = String(hoyDate.getMonth() + 1).padStart(2, '0');
                        const cd = String(hoyDate.getDate()).padStart(2, '0');
                        document.getElementById('resumen-checkin').textContent = formatFecha(`${cy}-${cm}-${cd}`);

                        const checkoutVal = document.getElementById('checkout_fecha').value;
                        document.getElementById('resumen-checkout').textContent = checkoutVal ? formatFecha(checkoutVal) : '—';
                    }
                }
            }
        })();

        // ---- País / WhatsApp helpers ----
        function onNacionalidadChange(sel) {
            const opt  = sel.options[sel.selectedIndex];
            const code = opt ? (opt.dataset.code || '+51') : '+51';
            document.getElementById('wa-code').textContent = code;
            syncWhatsapp();

            // Migraciones: el bloque solo aplica a huéspedes no peruanos
            const esExtranjero = sel.value && sel.value !== 'Peruana';
            const panel = document.getElementById('mig-panel');
            panel.style.display = esExtranjero ? 'block' : 'none';

            const otroWrap = document.getElementById('mig-otro-pais-wrap');
            const iso3Hidden = document.getElementById('mig_nacionalidad_iso3');
            if (esExtranjero && sel.value === 'Otra') {
                otroWrap.style.display = 'block';
                // el país exacto se toma del select #mig_otro_pais (ver su onchange)
            } else {
                otroWrap.style.display = 'none';
                iso3Hidden.value = esExtranjero ? (opt.dataset.iso3 || '') : '';
            }

            if (!esExtranjero) {
                // Limpia el motivo de excepción si el huésped resulta peruano
                const chkExc = document.getElementById('mig_excepcion');
                if (chkExc) chkExc.checked = false;
                const wrapExc = document.getElementById('mig-excepcion-wrap');
                if (wrapExc) wrapExc.style.display = 'none';
            }
        }

        function toggleMigExcepcion(chk) {
            const wrap = document.getElementById('mig-excepcion-wrap');
            wrap.style.display = chk.checked ? 'block' : 'none';
        }

        // Prellenar nombres/apellidos del bloque Migraciones a partir del
        // nombre completo del huésped (el recepcionista puede corregirlos).
        function prellenarNombresMigracion() {
            const nombreCompleto = (document.getElementById('nombre')?.value || '').trim();
            if (!nombreCompleto) return;
            if (document.getElementById('mig_nombres').value
                || document.getElementById('mig_apellido_paterno').value) return; // no pisar lo ya escrito
            const partes = nombreCompleto.split(/\s+/);
            if (partes.length >= 3) {
                document.getElementById('mig_apellido_materno').value = partes.pop();
                document.getElementById('mig_apellido_paterno').value = partes.pop();
                document.getElementById('mig_nombres').value = partes.join(' ');
            } else if (partes.length === 2) {
                document.getElementById('mig_apellido_paterno').value = partes.pop();
                document.getElementById('mig_nombres').value = partes.join(' ');
            } else {
                document.getElementById('mig_nombres').value = nombreCompleto;
            }
        }

        function syncWhatsapp() {
            const code   = document.getElementById('wa-code').textContent.trim();
            const numero = document.getElementById('wa-numero').value.trim();
            document.getElementById('whatsapp').value = numero ? (code + ' ' + numero) : '';
        }

        // ---- Reserva que espera a este huésped (DNI / teléfono / nombre) ----
        let _reservaTimer = null;
        function programarBusquedaReserva() {
            clearTimeout(_reservaTimer);
            _reservaTimer = setTimeout(buscarReservaCoincidente, 500);
        }

        function buscarReservaCoincidente() {
            buscarNocheGuardada();
            if (document.getElementById('reserva_id').value) return; // ya vinculada
            const doc    = (document.getElementById('numero_documento').value || '').trim();
            const nombre = (document.getElementById('nombre').value || '').trim();
            const tel    = (document.getElementById('wa-numero').value || '').replace(/\D/g, '');
            const box    = document.getElementById('reserva-match');
            const params = new URLSearchParams();
            if (doc.length >= 8)  params.set('documento', doc);
            if (nombre.length >= 4) params.set('nombre', nombre);
            if (tel.length >= 6)  params.set('telefono', tel);
            if (![...params.keys()].length) { box.style.display = 'none'; box.innerHTML = ''; return; }

            fetch(`{{ route('reservas.coincidencias') }}?${params.toString()}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(r => r.ok ? r.json() : [])
            .then(lista => renderReservaMatch(lista))
            .catch(() => {});
        }

        function renderReservaMatch(lista) {
            const box = document.getElementById('reserva-match');
            const ignorada = document.getElementById('reserva_ignorada_id').value;
            lista = (lista || []).filter(r => String(r.id) !== String(ignorada));
            if (!lista.length) { box.style.display = 'none'; box.innerHTML = ''; return; }

            box.innerHTML = lista.map(r => `
                <div style="background:#FEF9EC;border:1.5px solid #E8D5A0;border-radius:8px;padding:10px 12px;margin-bottom:6px;font-size:0.8rem;color:#4A3728">
                    <div style="font-weight:700;margin-bottom:2px">📋 Este huésped tiene la reserva #${r.id} (${r.nombre})</div>
                    <div>Llega ${r.fecha_llegada} ${r.hora_llegada} · ${r.noches} noche${r.noches === 1 ? '' : 's'} · ${r.tipo_label}${r.habitacion ? ' · Hab. ' + r.habitacion : ''} · ${r.estado_label}</div>
                    <div style="margin-top:2px">Total S/ ${r.total.toFixed(2)} · <strong style="color:#3E7155">abonado S/ ${r.abonado.toFixed(2)}</strong> · por cobrar S/ ${r.por_pagar.toFixed(2)}</div>
                    <div style="display:flex;gap:8px;margin-top:8px;flex-wrap:wrap">
                        <button type="button" onclick='usarReserva(${JSON.stringify(r).replace(/'/g, "&#39;")})'
                                style="background:#3E7155;color:#fff;border:none;border-radius:6px;padding:7px 12px;font-size:0.78rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif">
                            ✓ Hacer check-in desde la reserva
                        </button>
                        <button type="button" onclick="ignorarReserva(${r.id})"
                                style="background:#EDE3D4;color:#4A3728;border:none;border-radius:6px;padding:7px 12px;font-size:0.78rem;font-weight:600;cursor:pointer;font-family:'DM Sans',sans-serif">
                            Ignorar
                        </button>
                        <a href="${r.url}" target="_blank" rel="noopener" style="font-size:0.78rem;color:#9B8C7A;align-self:center">Ver reserva ↗</a>
                    </div>
                </div>`).join('');
            box.style.display = 'block';
        }

        function usarReserva(r) {
            document.getElementById('reserva_id').value = r.id;
            document.getElementById('reserva_ignorada_id').value = '';

            const nombre = document.getElementById('nombre');
            if (!nombre.value) nombre.value = r.nombre;
            const doc = document.getElementById('numero_documento');
            if (r.documento && !doc.value) doc.value = r.documento;
            // La nacionalidad anotada al tomar la reserva.
            if (r.nacionalidad) {
                const nacSel = document.getElementById('nacionalidad');
                const nacOpt = [...nacSel.options].find(o => o.value.toLowerCase() === String(r.nacionalidad).toLowerCase());
                if (nacOpt) { nacSel.value = nacOpt.value; onNacionalidadChange(nacSel); }
            }
            const wa = document.getElementById('wa-numero');
            if (r.telefono && !wa.value) {
                const m = String(r.telefono).match(/^\+51(\d{9})$/);
                wa.value = m ? m[1] : String(r.telefono).replace(/^\+/, '');
                syncWhatsapp();
            }

            const nochesInput = document.getElementById('noches');
            if (nochesInput) { nochesInput.value = r.noches; const d = document.getElementById('noches_display'); if (d) d.textContent = r.noches; }
            const pax = document.getElementById('num_huespedes');
            if (pax) { pax.value = r.num_pax; const d = document.getElementById('num_huespedes_display'); if (d) d.textContent = r.num_pax; }
            const co = document.getElementById('checkout_fecha');
            if (co) { const dt = new Date(); dt.setDate(dt.getDate() + r.noches); co.value = dt.toISOString().slice(0, 10); }
            const pp = document.getElementById('precio_primera_noche');
            if (pp && r.precio_primera_noche !== null) pp.value = Number(r.precio_primera_noche).toFixed(2);
            const mc = document.getElementById('monto_cancelado');
            if (mc) mc.value = Number(r.por_pagar).toFixed(2);

            const box = document.getElementById('reserva-match');
            box.innerHTML = `
                <div style="background:#d6f0e2;border:1.5px solid #b0ddc4;border-radius:8px;padding:10px 12px;font-size:0.8rem;color:#1e5c38">
                    ✅ Check-in vinculado a la <strong>reserva #${r.id}</strong>. Los S/ ${r.abonado.toFixed(2)} abonados se aplican como pago previo; cobra ahora el saldo (S/ ${r.por_pagar.toFixed(2)}).
                    <button type="button" onclick="desvincularReserva()" style="margin-left:8px;background:none;border:none;color:#8c2240;font-weight:700;cursor:pointer;font-size:0.75rem">Desvincular</button>
                </div>`;
            box.style.display = 'block';
        }

        function ignorarReserva(id) {
            document.getElementById('reserva_ignorada_id').value = id;
            const box = document.getElementById('reserva-match');
            box.style.display = 'none';
            box.innerHTML = '';
        }

        function desvincularReserva() {
            document.getElementById('reserva_id').value = '';
            buscarReservaCoincidente();
        }

        // ---- El huésped llega con su código de reserva ----
        function buscarPorCodigo() {
            const campo = document.getElementById('buscar-codigo');
            const box   = document.getElementById('codigo-resultado');
            const codigo = (campo.value || '').trim();

            if (!codigo) { box.style.display = 'none'; return; }

            box.style.display = 'block';
            box.innerHTML = '<div style="font-size:0.8rem;color:#9B8C7A">Buscando…</div>';

            fetch(`{{ route('reservas.porCodigo') }}?codigo=${encodeURIComponent(codigo)}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(r => r.ok ? r.json() : { reserva: null, error: 'No se pudo buscar.' })
            .then(d => {
                if (!d.reserva) {
                    box.innerHTML = `
                        <div style="background:#fce4ec;border:1.5px solid #f0b3c7;border-radius:8px;padding:9px 12px;font-size:0.8rem;color:#8c2240">
                            ${d.error || 'No hay ninguna reserva con ese código.'}
                        </div>`;
                    return;
                }

                const r = d.reserva;

                if (!d.usable) {
                    box.innerHTML = `
                        <div style="background:#fce4ec;border:1.5px solid #f0b3c7;border-radius:8px;padding:9px 12px;font-size:0.8rem;color:#8c2240">
                            La reserva <strong>${r.codigo}</strong> de ${r.nombre} está «${r.estado_label}» y ya no admite check-in.
                            <a href="${r.url}" target="_blank" rel="noopener" style="color:#8c2240;font-weight:700">Ver reserva ↗</a>
                        </div>`;
                    return;
                }

                // Reusa el mismo camino que la detección por documento o nombre.
                usarReserva(r);

                box.innerHTML = `
                    <div style="background:#d6f0e2;border:1.5px solid #b0ddc4;border-radius:8px;padding:10px 12px;font-size:0.8rem;color:#1e5c38">
                        <strong>${r.codigo}</strong> — ${r.nombre} · llega ${r.fecha_llegada} · ${r.noches} noche${r.noches === 1 ? '' : 's'} · ${r.num_pax} pax
                        ${r.habitacion ? ' · Hab. ' + r.habitacion : ''}<br>
                        Total S/ ${r.total.toFixed(2)} · abonado S/ ${r.abonado.toFixed(2)} · <strong>por cobrar S/ ${r.por_pagar.toFixed(2)}</strong><br>
                        <span style="color:#3E7155">Datos cargados. Elige el tipo de llegada y la habitación para continuar.</span>
                    </div>`;
            })
            .catch(() => {
                box.innerHTML = '<div style="font-size:0.8rem;color:#8c2240">No se pudo buscar. Revisa la conexión.</div>';
            });
        }

        // ---- Noche que este huésped ya pagó y dejó guardada ----
        function buscarNocheGuardada() {
            if (document.getElementById('noche_guardada_id').value) return; // ya aplicada
            const doc    = (document.getElementById('numero_documento').value || '').trim();
            const nombre = (document.getElementById('nombre').value || '').trim();
            const tel    = (document.getElementById('wa-numero').value || '').replace(/\D/g, '');
            const box    = document.getElementById('noche-guardada-match');
            const params = new URLSearchParams();
            if (doc.length >= 8)    params.set('documento', doc);
            if (nombre.length >= 4) params.set('nombre', nombre);
            if (tel.length >= 6)    params.set('telefono', tel);
            if (![...params.keys()].length) { box.style.display = 'none'; box.innerHTML = ''; return; }

            fetch(`{{ route('noches-guardadas.buscar') }}?${params.toString()}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(r => r.ok ? r.json() : { noches: [] })
            .then(d => renderNocheGuardada(d.noches || []))
            .catch(() => {});
        }

        function renderNocheGuardada(lista) {
            const box = document.getElementById('noche-guardada-match');
            if (!lista.length) { box.style.display = 'none'; box.innerHTML = ''; return; }

            box.innerHTML = lista.map(n => `
                <div style="background:#FEF4CC;border:1.5px solid #D4AA6E;border-radius:8px;padding:10px 12px;margin-bottom:6px;font-size:0.8rem;color:#7a5800">
                    <div style="font-weight:700;margin-bottom:2px">🌙 Tiene ${n.noches} noche${n.noches === 1 ? '' : 's'} guardada${n.noches === 1 ? '' : 's'} por S/ ${n.monto.toFixed(2)}</div>
                    <div>${n.motivo}</div>
                    <div style="margin-top:2px">Vence el ${n.vence} · ${n.dias_restantes <= 0 ? 'vence hoy' : 'quedan ' + n.dias_restantes + ' días'}</div>
                    <div style="display:flex;gap:8px;margin-top:8px;flex-wrap:wrap">
                        <button type="button" onclick='usarNocheGuardada(${JSON.stringify(n).replace(/'/g, "&#39;")})'
                                style="background:#7a5800;color:#fff;border:none;border-radius:6px;padding:7px 12px;font-size:0.78rem;font-weight:700;cursor:pointer;font-family:'DM Sans',sans-serif">
                            ✓ Usar esta noche guardada
                        </button>
                        <button type="button" onclick="ocultarNocheGuardada()"
                                style="background:#EDE3D4;color:#4A3728;border:none;border-radius:6px;padding:7px 12px;font-size:0.78rem;font-weight:600;cursor:pointer;font-family:'DM Sans',sans-serif">
                            No ahora
                        </button>
                    </div>
                </div>`).join('');
            box.style.display = 'block';
        }

        /* Al aplicarla, el monto se descuenta de lo que hay que cobrar ahora:
           esa plata ya entró a caja cuando se cobró la estadía original. */
        function usarNocheGuardada(n) {
            document.getElementById('noche_guardada_id').value = n.id;

            const mc = document.getElementById('monto_cancelado');
            if (mc) {
                const actual = parseFloat(mc.value || '0');
                mc.value = Math.max(0, actual - n.monto).toFixed(2);
            }

            const box = document.getElementById('noche-guardada-match');
            box.innerHTML = `
                <div style="background:#d6f0e2;border:1.5px solid #b0ddc4;border-radius:8px;padding:10px 12px;font-size:0.8rem;color:#1e5c38">
                    ✅ Se aplican S/ ${n.monto.toFixed(2)} de su noche guardada. No los cobres de nuevo: ese dinero ya entró a caja antes.
                    <button type="button" onclick="quitarNocheGuardada(${n.monto})" style="margin-left:8px;background:none;border:none;color:#8c2240;font-weight:700;cursor:pointer;font-size:0.75rem">Quitar</button>
                </div>`;
            box.style.display = 'block';
        }

        function quitarNocheGuardada(monto) {
            document.getElementById('noche_guardada_id').value = '';
            const mc = document.getElementById('monto_cancelado');
            if (mc) mc.value = (parseFloat(mc.value || '0') + monto).toFixed(2);
            buscarNocheGuardada();
        }

        function ocultarNocheGuardada() {
            const box = document.getElementById('noche-guardada-match');
            box.style.display = 'none';
            box.innerHTML = '';
        }

        // Init on page load
        document.addEventListener('DOMContentLoaded', function () {
            onNacionalidadChange(document.getElementById('nacionalidad'));
            // Restore desayuno state on validation error
            if ('{{ old('desayuno') }}' === '1') toggleDesayuno();
        });

        // ---- Desayuno ----
        function toggleDesayuno() {
            const panel  = document.getElementById('desayuno-panel');
            const badge  = document.getElementById('desayuno-badge');
            const hidden = document.getElementById('desayuno');
            const activo = panel.style.display === 'none';
            panel.style.display = activo ? 'block' : 'none';
            hidden.value = activo ? '1' : '0';
            if (activo) {
                badge.textContent = '✓ Incluye';
                badge.style.background = '#d6f0e2';
                badge.style.color = '#1e5c38';
                // Sync cantidad with num_huespedes
                const n = parseInt(document.getElementById('num_huespedes').value) || 1;
                document.getElementById('desayuno_cantidad').value = n;
                document.getElementById('desayuno_cantidad_display').textContent = n;
            } else {
                badge.textContent = 'No incluye';
                badge.style.background = '#EDE3D4';
                badge.style.color = '#9B8C7A';
            }
            actualizarDesayunoTotal();
        }

        function cambiarDesayuno(campo, delta) {
            const input   = document.getElementById(campo);
            const display = document.getElementById(campo + '_display');
            const min     = campo === 'desayuno_agrandado' ? 0 : 1;
            const max     = campo === 'desayuno_agrandado'
                ? (parseInt(document.getElementById('desayuno_cantidad').value) || 10)
                : 20;
            let val = (parseInt(input.value) || 0) + delta;
            val = Math.max(min, Math.min(max, val));
            input.value = val;
            display.textContent = val;
            actualizarDesayunoTotal();
        }
    </script>

</x-app-layout>
