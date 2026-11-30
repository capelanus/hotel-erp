{{-- Accesos de la administración de Sala de Eventos. El rol casallama ya los
     tiene en el menú; el admin del hostal los necesita aquí. --}}
<style>
    /* Sala de Eventos se gestiona desde el móvil: todo lo ancho se apila o se desliza. */
    .cl-nav { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:1.25rem; align-items:center }
    .cl-nav .nueva { margin-left:auto }
    @media (max-width: 700px) {
        .cl-nav { flex-wrap:nowrap; overflow-x:auto; -webkit-overflow-scrolling:touch; padding-bottom:4px; margin-left:-16px; margin-right:-16px; padding-left:16px; padding-right:16px; scrollbar-width:none }
        .cl-nav::-webkit-scrollbar { display:none }
        .cl-nav a { flex:0 0 auto; padding:9px 16px !important; font-size:0.82rem !important }
        .cl-table, .cl-t { display:block; overflow-x:auto; -webkit-overflow-scrolling:touch; white-space:nowrap }
        .cl-table thead, .cl-table tbody, .cl-table tr { display:table; width:100%; table-layout:auto }
        .cl-table tbody td, .cl-table thead th { padding:8px 9px !important; font-size:0.78rem !important }
        .cl-kpi { padding:11px 13px !important }
        .cl-kpi .val { font-size:1.4rem !important }
        .cl-form { padding:16px 14px !important }
        input, select, textarea { font-size:16px !important } /* iOS no hace zoom */
        h1 { font-size:1.5rem !important }
    }
</style>
<div class="cl-nav">
    @foreach([
        ['casallama.index',    'Agenda',   ['casallama.index','casallama.create','casallama.edit']],
        ['casallama.cotizar',  'Cotizar',  ['casallama.cotizar']],
        ['casallama.cobros',   'Cobros',   ['casallama.cobros']],
        ['casallama.reportes', 'Reportes', ['casallama.reportes']],
        ['casallama.respuestas', 'Respuestas', ['casallama.respuestas']],
    ] as [$ruta, $label, $activas])
        @php $activa = request()->routeIs(...$activas); @endphp
        <a href="{{ route($ruta) }}"
           style="padding:7px 14px;border-radius:999px;font-size:0.76rem;font-weight:700;text-decoration:none;border:1.5px solid #3E7155;background:{{ $activa ? '#3E7155' : '#fff' }};color:{{ $activa ? '#fff' : '#3E7155' }}">{{ $label }}</a>
    @endforeach
    <a href="{{ route('casallama.create') }}" class="nueva" style="padding:7px 14px;border-radius:999px;font-size:0.76rem;font-weight:700;text-decoration:none;background:#B8935A;color:#fff">+ Nueva reserva</a>
</div>
@if(session('error'))
<div style="background:#FBEDEB;border:1px solid #B5473C;border-radius:10px;padding:10px 16px;font-size:0.82rem;color:#8a2318;margin-bottom:1.25rem">{{ session('error') }}</div>
@endif
