{{-- Horario de la sala en 24 h: hora de inicio + duración; la salida se calcula sola.
     Variables: $inicio ('HH:MM'), $fin ('HH:MM'), $required (bool). --}}
@php
    $apertura = substr(config('casallama.horario.apertura'), 0, 5);
    $cierre   = substr(config('casallama.horario.cierre'), 0, 5);
    $aMin = fn ($h) => ((int) substr($h, 0, 2)) * 60 + (int) substr($h, 3, 2);
    $aHora = fn ($m) => sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
    $minA = $aMin($apertura); $minC = $aMin($cierre);
    $iniMin = $aMin($inicio ?: '09:00');
    $finMin = $aMin($fin ?: $aHora($iniMin + 120));
    $durMin = max(30, $finMin - $iniMin);
    $durLbl = fn ($m) => intdiv($m, 60) . ' h' . ($m % 60 ? ' 30' : '');
@endphp
<div>
    <label for="hora_inicio">Desde</label>
    <select id="hora_inicio" name="hora_inicio" @if($required ?? false) required @endif>
        @for($m = $minA; $m < $minC; $m += 30)
            <option value="{{ $aHora($m) }}" @selected($m === $iniMin)>{{ $aHora($m) }}</option>
        @endfor
    </select>
</div>
<div>
    <label for="duracion">Cuántas horas</label>
    <select id="duracion" @if($required ?? false) required @endif>
        @for($m = 60; $m <= $minC - $minA; $m += 30)
            <option value="{{ $m }}" @selected($m === $durMin)>{{ $durLbl($m) }}</option>
        @endfor
    </select>
</div>
<div>
    <label for="hora_fin_vista">Hasta</label>
    <input type="text" id="hora_fin_vista" value="{{ $aHora($iniMin + $durMin) }}" readonly tabindex="-1"
           style="background:#FAF7F1;color:#3E5B2F;font-weight:700;font-variant-numeric:tabular-nums">
    <input type="hidden" id="hora_fin" name="hora_fin" value="{{ $aHora($iniMin + $durMin) }}">
    <p class="cl-nota" id="hora_fin_nota">Se calcula sola · la sala cierra a las {{ $cierre }}</p>
</div>
<script>
(function () {
    const ini = document.getElementById('hora_inicio'), dur = document.getElementById('duracion'),
          fin = document.getElementById('hora_fin'), vista = document.getElementById('hora_fin_vista'),
          nota = document.getElementById('hora_fin_nota'), cierre = {{ $minC }};
    const aMin = h => parseInt(h.slice(0, 2)) * 60 + parseInt(h.slice(3, 5));
    const aHora = m => String(Math.floor(m / 60)).padStart(2, '0') + ':' + String(m % 60).padStart(2, '0');
    function recalcular() {
        const i = aMin(ini.value);
        // No se puede pasar del cierre: las duraciones que se salen quedan deshabilitadas.
        let primeraValida = null;
        [...dur.options].forEach(o => {
            o.disabled = i + parseInt(o.value) > cierre;
            if (!o.disabled) primeraValida = primeraValida ?? o;
        });
        if (dur.selectedOptions[0]?.disabled) {
            const ultima = [...dur.options].filter(o => !o.disabled).pop();
            if (ultima) dur.value = ultima.value;
        }
        const f = i + parseInt(dur.value);
        fin.value = aHora(f); vista.value = aHora(f);
        nota.textContent = f >= cierre ? 'Termina justo al cierre (' + aHora(cierre) + ')' : 'Se calcula sola · la sala cierra a las ' + aHora(cierre);
        fin.dispatchEvent(new Event('input', {bubbles: true}));
        fin.dispatchEvent(new Event('change', {bubbles: true}));
    }
    ini.addEventListener('change', recalcular);
    dur.addEventListener('change', recalcular);
    recalcular();
})();
</script>
