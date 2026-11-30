{{--
    Barra superior al estilo del extranet de Booking: arriba la marca, la
    fecha, las notificaciones y el usuario; abajo los apartados, cada uno con
    su desplegable. Qué ve cada rol lo decide App\Support\MenuPrincipal.
--}}
@php
    $menu     = app(\App\Support\MenuPrincipal::class)->para(Auth::user());
    $nombre   = Auth::user()->nombre ?? Auth::user()->name ?? 'Usuario';
    $iniciales = collect(preg_split('/\s+/', trim($nombre)))->filter()->take(2)
        ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    $caret = '<svg class="ms-caret" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.06l3.71-3.83a.75.75 0 1 1 1.08 1.04l-4.25 4.39a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd"/></svg>';
@endphp

<header id="menu-superior">
    <div class="ms-fila1">
        <div style="display:flex;align-items:center;gap:0.75rem;min-width:0">
            <button type="button" class="ms-hamb" onclick="msMenuMovil()" aria-label="Abrir menú" aria-controls="ms-nav">
                <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5"/></svg>
            </button>
            <a href="{{ Auth::user()->rol === 'limpieza' ? route('limpieza.hoy') : route('hoy.index') }}" class="ms-marca">
                Mi Hostal <span>Hotel Management</span>
            </a>
        </div>

        <div class="ms-derecha">
            <div class="ms-fecha">{{ now()->locale('es')->isoFormat('dddd, D [de] MMMM') }}</div>

            @if(Auth::user()->rol !== 'limpieza')
            <div style="position:relative" id="notif-wrap">
                <button id="notif-btn" type="button" onclick="toggleNotifDropdown()" class="ms-icono-btn" aria-label="Notificaciones">
                    <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/>
                    </svg>
                    <span id="notif-badge"
                          style="display:none;position:absolute;top:2px;right:2px;background:#C0392B;color:#fff;font-size:0.55rem;font-weight:800;border-radius:999px;min-width:15px;height:15px;line-height:15px;text-align:center;padding:0 3px;pointer-events:none;border:1.5px solid #5E6B4D">
                    </span>
                </button>
                <div id="notif-dropdown"
                     style="display:none;position:absolute;top:calc(100% + 8px);right:0;width:320px;background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.75rem;box-shadow:0 8px 24px rgba(30,20,7,0.14);z-index:200;overflow:hidden">
                    <div style="display:flex;align-items:center;justify-content:space-between;padding:0.75rem 1rem;border-bottom:1px solid #EDE3D4">
                        <span style="font-size:0.8rem;font-weight:700;color:#1E1407">Notificaciones</span>
                        <button type="button" onclick="marcarLeidas()" style="font-size:0.68rem;color:#B8935A;background:none;border:none;cursor:pointer;font-family:'DM Sans',sans-serif;font-weight:600;padding:0">
                            Marcar leídas
                        </button>
                    </div>
                    <div id="notif-list" style="max-height:320px;overflow-y:auto">
                        <div style="padding:1.5rem;text-align:center;color:#9B8C7A;font-size:0.82rem">Cargando...</div>
                    </div>
                </div>
            </div>
            @endif

            <div class="ms-grupo ms-usuario" data-desplegable>
                <button type="button" class="ms-usuario-btn" aria-haspopup="true" aria-expanded="false">
                    <span class="ms-avatar">{{ $iniciales }}</span>
                    <span class="ms-usuario-nombre">{{ $nombre }}</span>
                    {!! $caret !!}
                </button>
                <div class="ms-drop ms-drop-derecha" role="menu">
                    <div style="padding:8px 12px 10px;border-bottom:1px solid #EDE3D4;margin-bottom:4px">
                        <div style="font-size:0.85rem;font-weight:700;color:#1E1407">{{ $nombre }}</div>
                        <div style="font-size:0.7rem;color:#9B8C7A;text-transform:uppercase;letter-spacing:.08em">{{ ucfirst(Auth::user()->rol ?? 'usuario') }}</div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="ms-drop-btn">
                            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M12 9l-3 3m0 0 3 3m-3-3h12.75"/></svg>
                            Cerrar sesión
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <nav class="ms-nav" id="ms-nav" aria-label="Menú principal">
        @foreach($menu as $item)
            @if($item['ruta'])
                <a href="{{ $item['url'] }}" class="ms-item {{ $item['activo'] ? 'activo' : '' }}" @if($item['activo']) aria-current="page" @endif>
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icono'] }}"/></svg>
                    <span class="ms-label">{{ $item['label'] }}</span>
                </a>
            @else
                <div class="ms-grupo" data-desplegable data-nav>
                    <button type="button" class="ms-item {{ $item['activo'] ? 'activo' : '' }}" aria-haspopup="true" aria-expanded="false">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icono'] }}"/></svg>
                        <span class="ms-label">{{ $item['label'] }} {!! $caret !!}</span>
                        @if($item['alertas'] > 0)
                            <span class="ms-alerta" title="{{ $item['alertas'] }} pendiente(s)">{{ $item['alertas'] > 99 ? '99+' : $item['alertas'] }}</span>
                        @endif
                    </button>
                    <div class="ms-drop" role="menu">
                        @foreach($item['hijos'] as $h)
                            <a href="{{ $h['url'] }}" role="menuitem" class="{{ $h['activo'] ? 'activo' : '' }}">
                                <span>{{ $h['label'] }}</span>
                                @if($h['badge'] > 0)
                                    <span class="ms-badge {{ $h['alerta'] ? 'alerta' : '' }}">{{ $h['badge'] > 99 ? '99+' : $h['badge'] }}</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    </nav>
</header>
