<x-app-layout>
<x-slot name="header">Migraciones</x-slot>

<style>
    .env-wrap { max-width:720px }
    .env-card { background:#fff; border:1px solid #EDE3D4; border-radius:14px; padding:1.5rem; margin-bottom:1.25rem }
    .env-title { font-size:0.8rem; font-weight:700; letter-spacing:0.03em; text-transform:uppercase; color:#59694A; margin-bottom:14px }
    .campo-row { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:9px 0; border-top:1px solid #EDE3D4 }
    .campo-row:first-child { border-top:none }
    .campo-k { font-size:0.68rem; font-weight:700; letter-spacing:0.05em; text-transform:uppercase; color:#9B8C7A; flex:0 0 170px }
    .campo-v { font-size:0.9rem; font-weight:600; color:#1E1407; flex:1 }
    .btn-copy { flex:0 0 auto; background:#F5EFE6; border:1px solid #DDD0C0; color:#4A3728; font-size:0.68rem; font-weight:700; padding:5px 10px; border-radius:6px; cursor:pointer }
    .btn-copy.copied { background:#d6f0e2; border-color:#3E7155; color:#1e5c38 }

    .field { margin-bottom:0.9rem }
    .field label { display:block; font-size:0.72rem; font-weight:700; color:#4A3728; text-transform:uppercase; letter-spacing:0.06em; margin-bottom:5px }
    .field input, .field select, .field textarea {
        width:100%; border:1.5px solid #DDD0C0; border-radius:6px; padding:8px 10px; font-size:0.82rem;
        color:#1E1407; font-family:'DM Sans',sans-serif; background:#fff; box-sizing:border-box;
    }
    .grid2 { display:grid; grid-template-columns:1fr 1fr; gap:0.75rem }
    .grid3 { display:grid; grid-template-columns:1fr 1fr 1fr; gap:0.75rem }
</style>

<div class="env-wrap">
    <a href="{{ route('migraciones.panel') }}" style="font-size:0.8rem;color:#9B8C7A;text-decoration:none;display:inline-block;margin-bottom:1rem">← Volver al panel</a>

    @if($errors->any())
        <div class="flash-error" style="margin-bottom:1rem">
            <ul style="margin:0;padding-left:1.1rem">
                @foreach($errors->all() as $error)<li style="font-size:0.82rem">{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    @if(!$registro->estaCompleto())
        {{-- ═══ Completar registro (stub de excepción de supervisor) ═══ --}}
        <div class="env-card">
            <div class="env-title">Completar registro migratorio</div>
            <p style="font-size:0.8rem;color:#9B8C7A;margin-bottom:1.25rem">
                Hab. {{ $registro->estancia?->habitacion?->numero }} · {{ $registro->cliente?->nombre }}
                @if($registro->observaciones)<br><span style="color:#B5473C">{{ $registro->observaciones }}</span>@endif
            </p>

            <form method="POST" action="{{ route('migraciones.completar', $registro) }}" enctype="multipart/form-data">
                @csrf
                <div class="grid2 field">
                    <div>
                        <label>Tipo de documento</label>
                        <select name="tipo_documento">
                            <option value="">Selecciona...</option>
                            @foreach(\App\Models\MigTipoDocumento::where('activo',true)->get() as $t)
                                <option value="{{ $t->codigo }}" {{ old('tipo_documento')===$t->codigo?'selected':'' }}>{{ $t->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label>N° de documento</label>
                        <input type="text" name="numero_documento" value="{{ old('numero_documento') }}">
                    </div>
                </div>

                <div class="grid2 field">
                    <div>
                        <label>Nacionalidad</label>
                        <select name="nacionalidad_iso3">
                            <option value="">Selecciona...</option>
                            @foreach(\App\Models\MigNacionalidad::where('activo',true)->orderBy('nombre_es')->get() as $n)
                                <option value="{{ $n->iso3 }}" {{ old('nacionalidad_iso3')===$n->iso3?'selected':'' }}>{{ $n->nombre_es }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label>Fecha de caducidad del documento</label>
                        <input type="date" name="fecha_caducidad_doc" value="{{ old('fecha_caducidad_doc') }}">
                    </div>
                </div>

                <div class="grid3 field">
                    <div>
                        <label>Nombres</label>
                        <input type="text" name="nombres" value="{{ old('nombres') }}">
                    </div>
                    <div>
                        <label>Apellido paterno</label>
                        <input type="text" name="apellido_paterno" value="{{ old('apellido_paterno') }}">
                    </div>
                    <div>
                        <label>Apellido materno</label>
                        <input type="text" name="apellido_materno" value="{{ old('apellido_materno') }}">
                    </div>
                </div>

                <div class="grid2 field">
                    <div>
                        <label>Sexo</label>
                        <select name="sexo">
                            <option value="">Selecciona...</option>
                            <option value="M" {{ old('sexo')==='M'?'selected':'' }}>Masculino</option>
                            <option value="F" {{ old('sexo')==='F'?'selected':'' }}>Femenino</option>
                        </select>
                    </div>
                    <div>
                        <label>Fecha de nacimiento</label>
                        <input type="date" name="fecha_nacimiento" value="{{ old('fecha_nacimiento') }}">
                    </div>
                </div>

                <div class="grid2 field">
                    <div>
                        <label>Teléfono</label>
                        <input type="text" name="telefono" value="{{ old('telefono') }}">
                    </div>
                    <div>
                        <label>Email</label>
                        <input type="email" name="email" value="{{ old('email') }}">
                    </div>
                </div>

                <div class="grid2 field">
                    <div>
                        <label>Fecha de ingreso</label>
                        <input type="date" name="fecha_ingreso" value="{{ old('fecha_ingreso', $registro->fecha_ingreso?->toDateString()) }}">
                    </div>
                    <div>
                        <label>Fecha de salida prevista</label>
                        <input type="date" name="fecha_salida_prevista" value="{{ old('fecha_salida_prevista', $registro->fecha_salida_prevista?->toDateString()) }}">
                    </div>
                </div>

                <div class="grid2 field">
                    <div>
                        <label>Habitación</label>
                        <input type="text" name="habitacion" value="{{ old('habitacion', $registro->habitacion) }}">
                    </div>
                    <div>
                        <label>Tarifa total (S/)</label>
                        <input type="number" step="0.01" name="tarifa_total" value="{{ old('tarifa_total', $registro->tarifa_total) }}">
                    </div>
                </div>

                <div class="field">
                    <label>Foto o PDF del documento</label>
                    <input type="file" name="documento" accept="image/jpeg,image/png,image/webp,application/pdf">
                </div>

                <label style="display:flex;align-items:flex-start;gap:7px;font-size:0.78rem;color:#4A3728;margin-bottom:1rem;cursor:pointer">
                    <input type="checkbox" name="confirmo_legible" value="1" style="margin-top:2px">
                    Confirmo que el documento se lee correctamente.
                </label>

                <button type="submit" style="width:100%;padding:11px;background:#3E7155;color:#fff;border:none;border-radius:8px;font-weight:700;font-size:0.9rem;cursor:pointer">
                    Guardar registro completo
                </button>
            </form>
        </div>
    @else
        {{-- ═══ Listo para el portal ═══ --}}
        <div class="env-card">
            <div class="env-title">Campos para el portal SIGRHE — en orden</div>
            @php
                /* El orden es el del formulario real «Registro de Huéspedes»
                   de SIGRHE, verificado contra el portal el 21-10-2026. Los
                   cuatro primeros son la clave de búsqueda: al pulsar
                   «Buscar», el portal trae solos el resto de los datos desde
                   Migraciones, y solo hay que teclearlos a mano si el huésped
                   no aparece. Por eso van juntos y primero.

                   SIGRHE NO pide la TAM Virtual: esa columna del listado la
                   rellena Migraciones al cruzar el documento con su registro
                   de entradas al país. No hay que capturarla en recepción.

                   Las horas salen de la estancia (checkin_hora / checkout_hora
                   no tienen cast en el modelo: llegan como "18:28:00"). */
                $hora = function (?string $h) {
                    return $h ? \Carbon\Carbon::parse($h)->format('h:i') . ' ' .
                        (\Carbon\Carbon::parse($h)->format('A') === 'AM' ? 'a.m.' : 'p.m.') : '—';
                };

                $campos = [
                    ['Tipo de documento', $registro->tipoDocumento?->nombre],
                    ['N° de documento', $registro->numero_documento],
                    ['Fecha de nacimiento', $registro->fecha_nacimiento?->format('d/m/Y')],
                    ['Nacionalidad', $registro->nacionalidad?->etiqueta_portal],
                    ['Apellido paterno', $registro->apellido_paterno],
                    ['Apellido materno', $registro->apellido_materno ?: '—'],
                    ['Nombres', $registro->nombres],
                    ['Sexo', $registro->sexo === 'M' ? 'Masculino' : 'Femenino'],
                    ['Fecha de ingreso', $registro->fecha_ingreso?->format('d/m/Y')],
                    ['Probable salida del hospedaje', $registro->fecha_salida_prevista?->format('d/m/Y')],
                    ['Check in', $hora($registro->estancia?->checkin_hora)],
                    ['Check out', $hora($registro->estancia?->checkout_hora)],
                ];

                /* Estos el portal no los pide. Se guardan igual porque son del
                   registro de huéspedes de MINCETUR (ver reporteMincetur). */
                $soloErp = [
                    ['Fecha de caducidad', $registro->fecha_caducidad_doc?->format('d/m/Y') ?: '—'],
                    ['Teléfono', $registro->telefono ?: '—'],
                    ['Email', $registro->email ?: '—'],
                    ['Habitación', $registro->habitacion],
                    ['Tarifa', 'S/ ' . number_format($registro->tarifa_total, 2)],
                ];
            @endphp
            @php
                /* Un dato mal transcrito al portal se sanciona igual que no
                   registrar (D.S. 011-2024-IN). La edad es el error que mas
                   se cuela: el 21-10-2026 habia un registro con fecha de
                   nacimiento 2025, es decir un huesped de 1 ano alojado solo.
                   La validacion del formulario no lo ve porque solo exige que
                   la fecha no sea futura ni de hace mas de 120 anos. Un menor
                   SI puede hospedarse acompanado, asi que esto avisa, no
                   bloquea. */
                $edad = $registro->fecha_nacimiento && $registro->fecha_ingreso
                    ? $registro->fecha_nacimiento->diffInYears($registro->fecha_ingreso)
                    : null;
            @endphp
            @if($edad !== null && $edad < 18)
            <div style="margin:0 0 .9rem;padding:11px 14px;border-radius:8px;background:#FFF4E5;
                        border:1.5px solid #E8A33D;color:#7a4b00;font-size:0.85rem;line-height:1.45">
                <strong>Revisa la fecha de nacimiento antes de enviar.</strong>
                Segun lo registrado, el huesped tenia <strong>{{ $edad }} ano{{ $edad == 1 ? '' : 's' }}</strong>
                al entrar. Si es un error de tecleo, corrigelo arriba y guarda: enviar un dato equivocado
                al portal se sanciona igual que no enviarlo. Si de verdad es un menor, tiene que figurar
                el adulto responsable y sus documentos.
            </div>
            @endif

            @foreach($campos as $i => [$label, $valor])
            <div class="campo-row">
                <span class="campo-k">{{ $label }}</span>
                <span class="campo-v" id="campo-v-{{ $i }}">{{ $valor }}</span>
                <button type="button" class="btn-copy" onclick="copiarCampo({{ $i }}, this)">Copiar</button>
            </div>
            @endforeach

            <div style="margin-top:.9rem;padding:9px 12px;border-radius:8px;background:#F4F7FA;
                        border:1px solid #D7E0E8;color:#4A5A66;font-size:0.78rem;line-height:1.45">
                Las dos listas del portal (tipo de documento y nacionalidad) tienen buscador: escribe
                las primeras letras en vez de bajar por toda la lista. La escritura puede no ser
                idéntica a la de aquí — el portal, por ejemplo, pone <em>AFGHANISTAN</em>, no
                <em>AFGANISTAN</em>. Si no la encuentras, prueba con menos letras o con el nombre en inglés.
            </div>

            <div class="env-title" style="margin-top:1.1rem;font-size:0.78rem;color:#9B8C7A">
                El portal no pide estos — quedan en el ERP
            </div>
            @foreach($soloErp as $j => [$label, $valor])
            <div class="campo-row" style="opacity:.62">
                <span class="campo-k">{{ $label }}</span>
                <span class="campo-v">{{ $valor }}</span>
            </div>
            @endforeach

            <div style="display:flex;gap:10px;margin-top:1.25rem;flex-wrap:wrap">
                <a href="{{ route('migraciones.documento', $registro) }}" target="_blank"
                   style="flex:1;text-align:center;padding:10px;background:#fff;border:1.5px solid #3E7155;color:#3E7155;border-radius:8px;font-weight:700;font-size:0.85rem;text-decoration:none;min-width:180px">
                    📄 Descargar documento (PDF)
                </a>
                <a href="https://registrohuespedes.migraciones.gob.pe/web_sigrhe/ResponsableHospedaje/Index" target="_blank" rel="noopener"
                   style="flex:1;text-align:center;padding:10px;background:#1E1407;color:#fff;border-radius:8px;font-weight:700;font-size:0.85rem;text-decoration:none;min-width:180px">
                    Abrir portal de Migraciones ↗
                </a>
            </div>
        </div>

        <div class="env-card">
            <div class="env-title">Marcar como enviado</div>
            <p style="font-size:0.8rem;color:#9B8C7A;margin-bottom:1rem">Adjunta la constancia o captura del acuse del portal (recomendado, no obligatorio).</p>
            <form method="POST" action="{{ route('migraciones.marcarEnviado', $registro) }}" enctype="multipart/form-data">
                @csrf
                <div class="field">
                    <input type="file" name="constancia" accept="image/jpeg,image/png,application/pdf">
                </div>
                <button type="submit" style="width:100%;padding:11px;background:#3E7155;color:#fff;border:none;border-radius:8px;font-weight:700;font-size:0.9rem;cursor:pointer">
                    ✓ Marcar como enviado a Migraciones
                </button>
            </form>
        </div>
    @endif
</div>

<script>
function copiarCampo(i, btn) {
    const texto = document.getElementById('campo-v-' + i).textContent;
    navigator.clipboard.writeText(texto).then(() => {
        const original = btn.textContent;
        btn.textContent = '✓ Copiado';
        btn.classList.add('copied');
        setTimeout(() => { btn.textContent = original; btn.classList.remove('copied'); }, 1500);
    });
}
</script>

</x-app-layout>
