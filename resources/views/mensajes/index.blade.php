<x-app-layout>
    <x-slot name="header">Mensajes</x-slot>

    <div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:1.25rem">
        <div>
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Mensajes del equipo</h1>
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">Notas e información entre recepcionistas</p>
        </div>
        @if($mensajes->count() > 0)
            <span style="font-size:0.78rem;font-weight:600;background:#EDE3D4;color:#4A3728;padding:4px 12px;border-radius:999px;border:1px solid #DDD0C0">
                {{ $mensajes->count() }} {{ $mensajes->count() === 1 ? 'mensaje' : 'mensajes' }}
            </span>
        @endif
    </div>

    <div style="display:flex;flex-direction:column;height:calc(100vh - 17rem);max-height:680px">

        {{-- ===== LISTA DE MENSAJES ===== --}}
        <div id="msg-lista"
             style="flex:1;overflow-y:auto;background:#FDFAF5;border:1.5px solid #DDD0C0;border-radius:0.875rem 0.875rem 0 0;padding:1.25rem;display:flex;flex-direction:column;gap:0.875rem">

            @if($mensajes->isEmpty())
                <div id="msg-vacio" style="display:flex;flex-direction:column;align-items:center;justify-content:center;flex:1;color:#9B8C7A">
                    <svg width="40" height="40" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.2" style="opacity:0.4;margin-bottom:0.75rem">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 0 1 .865-.501 48.172 48.172 0 0 0 3.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z"/>
                    </svg>
                    <p style="font-size:0.9rem">Aún no hay mensajes. Sé el primero en escribir.</p>
                </div>
            @else
                @php $lastId = $mensajes->last()->id; @endphp
                @foreach($mensajes as $m)
                    @php
                        $esMio = $m->usuario_id === Auth::id();
                        $colores = ['#3E7155','#2D5F8A','#A07820','#A6375A','#6B4FA0','#B8935A'];
                        $color = $colores[$m->usuario_id % count($colores)];
                        $initials = mb_strtoupper(mb_substr($m->usuario->nombre, 0, 2));
                    @endphp
                    <div class="msg-item" data-id="{{ $m->id }}"
                         style="display:flex;gap:0.625rem;align-items:flex-start;{{ $esMio ? 'flex-direction:row-reverse' : '' }}">

                        {{-- Avatar --}}
                        <div style="width:32px;height:32px;border-radius:50%;background:{{ $color }};color:#fff;font-size:0.65rem;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                            {{ $initials }}
                        </div>

                        {{-- Burbuja --}}
                        <div style="max-width:70%;{{ $esMio ? 'align-items:flex-end' : '' }};display:flex;flex-direction:column;gap:3px">
                            <div style="display:flex;align-items:center;gap:6px;{{ $esMio ? 'flex-direction:row-reverse' : '' }}">
                                <span style="font-size:0.72rem;font-weight:700;color:#4A3728">{{ $m->usuario->nombre }}</span>
                                <span style="font-size:0.65rem;color:#9B8C7A">{{ $m->created_at->format('d/m H:i') }}</span>
                                @if($esMio || Auth::user()->rol === 'admin')
                                    <form action="{{ route('mensajes.destroy', $m) }}" method="POST" style="display:inline">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                                style="background:none;border:none;cursor:pointer;color:#DDD0C0;font-size:0.85rem;line-height:1;padding:0 2px;transition:color 0.1s"
                                                onmouseover="this.style.color='#A6375A'" onmouseout="this.style.color='#DDD0C0'"
                                                title="Eliminar">×</button>
                                    </form>
                                @endif
                            </div>
                            <div style="background:{{ $esMio ? '#3E7155' : '#fff' }};color:{{ $esMio ? '#fff' : '#1E1407' }};border:1.5px solid {{ $esMio ? '#3E7155' : '#EDE3D4' }};border-radius:{{ $esMio ? '1rem 0.25rem 1rem 1rem' : '0.25rem 1rem 1rem 1rem' }};padding:0.625rem 0.875rem;font-size:0.85rem;line-height:1.5;white-space:pre-wrap;word-break:break-word">{{ $m->contenido }}</div>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>

        {{-- ===== INPUT ===== --}}
        <div style="background:#F5EFE6;border:1.5px solid #DDD0C0;border-top:none;border-radius:0 0 0.875rem 0.875rem;padding:0.875rem">
            <div style="display:flex;gap:0.625rem;align-items:flex-end">
                <textarea id="msg-input" placeholder="Escribe un mensaje... (Ctrl+Enter para enviar)"
                          style="flex:1;border:1.5px solid #DDD0C0;border-radius:0.625rem;padding:0.625rem 0.875rem;font-size:0.85rem;font-family:'DM Sans',sans-serif;color:#1E1407;background:#fff;resize:none;height:60px;max-height:160px;outline:none;transition:border-color 0.15s;line-height:1.5"
                          onfocus="this.style.borderColor='#3E7155'" onblur="this.style.borderColor='#DDD0C0'"
                          oninput="autoResize(this)"></textarea>
                <button id="msg-send"
                        onclick="enviarMensaje()"
                        style="padding:0 1.1rem;height:60px;background:#3E7155;color:#fff;border:none;border-radius:0.625rem;cursor:pointer;font-family:'DM Sans',sans-serif;font-size:0.82rem;font-weight:700;flex-shrink:0;transition:background 0.15s;display:flex;align-items:center;gap:5px"
                        onmouseover="this.style.background='#2e5540'" onmouseout="this.style.background='#3E7155'">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5"/>
                    </svg>
                    Enviar
                </button>
            </div>
            <p style="font-size:0.65rem;color:#9B8C7A;margin-top:5px">Los mensajes son visibles para todo el equipo · Se actualiza automáticamente</p>
        </div>
    </div>

    <script>
        const CSRF = document.querySelector('meta[name="csrf-token"]')?.content ?? '{{ csrf_token() }}';
        let lastId = {{ isset($lastId) ? $lastId : 0 }};
        const lista = document.getElementById('msg-lista');
        const input = document.getElementById('msg-input');

        const AVATARCOLORS = ['#3E7155','#2D5F8A','#A07820','#A6375A','#6B4FA0','#B8935A'];
        const ME_ID = {{ Auth::id() }};

        function scrollBottom(smooth = false) {
            lista.scrollTo({ top: lista.scrollHeight, behavior: smooth ? 'smooth' : 'instant' });
        }

        function autoResize(el) {
            el.style.height = '60px';
            el.style.height = Math.min(el.scrollHeight, 160) + 'px';
        }

        function colorForId(id) {
            return AVATARCOLORS[id % AVATARCOLORS.length];
        }

        function buildBurbuja(m) {
            const color = colorForId(ME_ID); // will be overridden per message
            const c = colorForId(m.usuario_id ?? ME_ID);
            const esMio = m.es_mio;
            const dir = esMio ? 'row-reverse' : 'row';
            const bubbleBg = esMio ? '#3E7155' : '#fff';
            const bubbleColor = esMio ? '#fff' : '#1E1407';
            const bubbleBorder = esMio ? '#3E7155' : '#EDE3D4';
            const bubbleRadius = esMio ? '1rem 0.25rem 1rem 1rem' : '0.25rem 1rem 1rem 1rem';

            const deleteBtn = m.can_delete
                ? `<form action="${m.delete_url}" method="POST" style="display:inline">
                       <input type="hidden" name="_token" value="${CSRF}">
                       <input type="hidden" name="_method" value="DELETE">
                       <button type="submit" style="background:none;border:none;cursor:pointer;color:#DDD0C0;font-size:0.85rem;line-height:1;padding:0 2px;transition:color 0.1s"
                               onmouseover="this.style.color='#A6375A'" onmouseout="this.style.color='#DDD0C0'" title="Eliminar">×</button>
                   </form>` : '';

            return `<div class="msg-item" data-id="${m.id}"
                         style="display:flex;gap:0.625rem;align-items:flex-start;flex-direction:${dir}">
                        <div style="width:32px;height:32px;border-radius:50%;background:${c};color:#fff;font-size:0.65rem;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                            ${m.initials}
                        </div>
                        <div style="max-width:70%;${esMio ? 'align-items:flex-end' : ''};display:flex;flex-direction:column;gap:3px">
                            <div style="display:flex;align-items:center;gap:6px;${esMio ? 'flex-direction:row-reverse' : ''}">
                                <span style="font-size:0.72rem;font-weight:700;color:#4A3728">${m.nombre}</span>
                                <span style="font-size:0.65rem;color:#9B8C7A">${m.tiempo}</span>
                                ${deleteBtn}
                            </div>
                            <div style="background:${bubbleBg};color:${bubbleColor};border:1.5px solid ${bubbleBorder};border-radius:${bubbleRadius};padding:0.625rem 0.875rem;font-size:0.85rem;line-height:1.5;white-space:pre-wrap;word-break:break-word">${escHtml(m.contenido)}</div>
                        </div>
                    </div>`;
        }

        function escHtml(str) {
            return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
        }

        async function enviarMensaje() {
            const texto = input.value.trim();
            if (!texto) return;

            const btn = document.getElementById('msg-send');
            btn.disabled = true;

            try {
                const res = await fetch('{{ route('mensajes.store') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                    body: JSON.stringify({ contenido: texto }),
                });
                const data = await res.json();
                if (!res.ok) throw new Error('Error al enviar');

                const vacio = document.getElementById('msg-vacio');
                if (vacio) vacio.remove();

                lista.insertAdjacentHTML('beforeend', buildBurbuja(data));
                lastId = data.id;
                input.value = '';
                input.style.height = '60px';
                scrollBottom(true);
            } catch(e) {
                alert('No se pudo enviar el mensaje. Intenta de nuevo.');
            } finally {
                btn.disabled = false;
                input.focus();
            }
        }

        // Poll cada 10s para nuevos mensajes de otros
        async function pollNuevos() {
            try {
                const res = await fetch(`{{ route('mensajes.nuevos') }}?desde=${lastId}`, {
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                });
                const msgs = await res.json();
                if (msgs.length > 0) {
                    const vacio = document.getElementById('msg-vacio');
                    if (vacio) vacio.remove();
                    const atBottom = lista.scrollHeight - lista.scrollTop - lista.clientHeight < 60;
                    msgs.forEach(m => {
                        if (!document.querySelector(`.msg-item[data-id="${m.id}"]`)) {
                            lista.insertAdjacentHTML('beforeend', buildBurbuja(m));
                            lastId = Math.max(lastId, m.id);
                        }
                    });
                    if (atBottom) scrollBottom(true);
                }
            } catch(e) { /* silencioso */ }
        }

        // Ctrl+Enter para enviar
        input.addEventListener('keydown', e => {
            if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) {
                e.preventDefault();
                enviarMensaje();
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
            scrollBottom();
            setInterval(pollNuevos, 10000);
        });
    </script>

</x-app-layout>
