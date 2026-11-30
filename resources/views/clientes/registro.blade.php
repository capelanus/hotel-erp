<x-app-layout>

    <div style="display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:1.5rem">
        <div>
            <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:1.85rem;font-weight:600;color:#1E1407;line-height:1.15">Registro de huéspedes</h1>
            <p style="font-size:0.82rem;color:#9B8C7A;margin-top:3px">Historial de todos los huéspedes del hotel</p>
        </div>
    </div>

    @if(session('success'))
        <div class="flash-success">{{ session('success') }}</div>
    @endif

    <div style="margin-bottom:1rem">
        <input type="text" id="buscadorClientes" placeholder="Buscar por nombre, documento o email..."
               style="width:100%;border:1.5px solid #DDD0C0;border-radius:8px;padding:9px 14px;font-size:0.85rem;font-family:'DM Sans',sans-serif;color:#1E1407;background:#FDFAF5;box-sizing:border-box;max-width:400px"
               onfocus="this.style.borderColor='#B8935A';this.style.boxShadow='0 0 0 3px rgba(184,147,90,0.12)'"
               onblur="this.style.borderColor='#DDD0C0';this.style.boxShadow=''"
               onkeyup="filtrarClientes()">
    </div>

    <div class="g-card" style="overflow:hidden">
        <table class="g-table" id="tablaClientes">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Documento</th>
                    <th>Email</th>
                    <th>Teléfono</th>
                    <th>Registrado por</th>
                    <th style="text-align:right">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($clientes as $cliente)
                    @php
                        $primeraEstancia = $cliente->estancias->first();
                        $registradoPor   = $primeraEstancia?->recepcionista?->nombre;
                        $fechaRegistro   = $primeraEstancia?->created_at;
                    @endphp
                    <tr>
                        <td style="font-weight:600;color:#1E1407"><a href="{{ route('clientes.historial', $cliente) }}" style="color:#1E1407;text-decoration:none" onmouseover="this.style.color='#B8935A'" onmouseout="this.style.color='#1E1407'">{{ $cliente->nombre }}</a></td>
                        <td style="color:#9B8C7A;font-size:0.82rem">{{ $cliente->numero_documento ?? '-' }}</td>
                        <td style="color:#9B8C7A;font-size:0.82rem">{{ $cliente->email ?? '-' }}</td>
                        <td style="color:#9B8C7A;font-size:0.82rem">{{ $cliente->whatsapp ?? $cliente->telefono ?? '-' }}</td>
                        <td style="font-size:0.82rem">
                            @if($registradoPor)
                                <span style="color:#4A3728;font-weight:500">{{ $registradoPor }}</span>
                                @if($fechaRegistro)
                                <div style="font-size:0.68rem;color:#9B8C7A">{{ $fechaRegistro->format('d/m/Y') }}</div>
                                @endif
                            @else
                                <span style="color:#C5B8A4">—</span>
                            @endif
                        </td>
                        <td style="text-align:right">
                            <div style="display:flex;justify-content:flex-end;align-items:center;gap:12px">
                                @if(Auth::user()->rol !== 'recepcionista')
                                <a href="{{ route('clientes.edit', $cliente) }}"
                                   style="font-size:0.78rem;font-weight:600;color:#2D5F8A;text-decoration:none"
                                   onmouseover="this.style.color='#1a3d6e'" onmouseout="this.style.color='#2D5F8A'">Editar</a>
                                <form action="{{ route('clientes.destroy', $cliente) }}" method="POST" style="display:inline"
                                      onsubmit="return confirm('¿Eliminar al cliente {{ $cliente->nombre }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            style="font-size:0.78rem;font-weight:600;color:#A6375A;background:none;border:none;cursor:pointer;padding:0;font-family:'DM Sans',sans-serif"
                                            onmouseover="this.style.color='#8c2240'" onmouseout="this.style.color='#A6375A'">
                                        Eliminar
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center;padding:3rem;color:#9B8C7A;font-style:italic">
                            No hay clientes registrados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <script>
        function filtrarClientes() {
            const input = document.getElementById("buscadorClientes").value.toLowerCase();
            const rows = document.querySelectorAll("#tablaClientes tbody tr");
            rows.forEach(row => {
                row.style.display = row.innerText.toLowerCase().includes(input) ? "" : "none";
            });
        }
    </script>

</x-app-layout>
