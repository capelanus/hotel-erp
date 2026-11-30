<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800 leading-tight">
            Editar Cliente y estancia
        </h2>
    </x-slot>

    <div class="max-w-4xl mx-auto py-10 sm:px-6 lg:px-8">
        <div class="bg-white p-6 rounded shadow">

            @if ($errors->any())
                <div class="mb-4 p-4 bg-red-100 text-red-700 rounded">
                    <strong>Errores en el formulario:</strong>
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('clientes.update', $cliente->id) }}">
                @csrf
                @method('PUT')

                <h3 class="text-lg font-semibold mb-4">Datos del Cliente</h3>

                <div class="mb-4">
                    <label class="block font-medium text-sm text-gray-700">Nombre</label>
                    <input type="text" name="nombre" value="{{ old('nombre', $cliente->nombre) }}" required
                        class="form-input rounded-md shadow-sm mt-1 block w-full border-gray-300" />
                </div>

                <div class="mb-4">
                    <label class="block font-medium text-sm text-gray-700">Email</label>
                    <input type="email" name="email" value="{{ old('email', $cliente->email) }}"
                        class="form-input rounded-md shadow-sm mt-1 block w-full border-gray-300" />
                </div>

                <div class="mb-4">
                    <label class="block font-medium text-sm text-gray-700">Teléfono</label>
                    <input type="text" name="telefono" value="{{ old('telefono', $cliente->telefono) }}"
                        class="form-input rounded-md shadow-sm mt-1 block w-full border-gray-300" />
                </div>

                <div class="mb-4">
                    <label class="block font-medium text-sm text-gray-700">Nacionalidad</label>
                    @php
                    $paisesEdit = [
                        ['nac'=>'Peruana','code'=>'+51','flag'=>'🇵🇪','pais'=>'Perú'],
                        ['nac'=>'Argentina','code'=>'+54','flag'=>'🇦🇷','pais'=>'Argentina'],
                        ['nac'=>'Boliviana','code'=>'+591','flag'=>'🇧🇴','pais'=>'Bolivia'],
                        ['nac'=>'Brasileña','code'=>'+55','flag'=>'🇧🇷','pais'=>'Brasil'],
                        ['nac'=>'Chilena','code'=>'+56','flag'=>'🇨🇱','pais'=>'Chile'],
                        ['nac'=>'Colombiana','code'=>'+57','flag'=>'🇨🇴','pais'=>'Colombia'],
                        ['nac'=>'Cubana','code'=>'+53','flag'=>'🇨🇺','pais'=>'Cuba'],
                        ['nac'=>'Ecuatoriana','code'=>'+593','flag'=>'🇪🇨','pais'=>'Ecuador'],
                        ['nac'=>'Salvadoreña','code'=>'+503','flag'=>'🇸🇻','pais'=>'El Salvador'],
                        ['nac'=>'Guatemalteca','code'=>'+502','flag'=>'🇬🇹','pais'=>'Guatemala'],
                        ['nac'=>'Hondureña','code'=>'+504','flag'=>'🇭🇳','pais'=>'Honduras'],
                        ['nac'=>'Mexicana','code'=>'+52','flag'=>'🇲🇽','pais'=>'México'],
                        ['nac'=>'Nicaragüense','code'=>'+505','flag'=>'🇳🇮','pais'=>'Nicaragua'],
                        ['nac'=>'Panameña','code'=>'+507','flag'=>'🇵🇦','pais'=>'Panamá'],
                        ['nac'=>'Paraguaya','code'=>'+595','flag'=>'🇵🇾','pais'=>'Paraguay'],
                        ['nac'=>'Dominicana','code'=>'+1','flag'=>'🇩🇴','pais'=>'Rep. Dominicana'],
                        ['nac'=>'Costarricense','code'=>'+506','flag'=>'🇨🇷','pais'=>'Costa Rica'],
                        ['nac'=>'Uruguaya','code'=>'+598','flag'=>'🇺🇾','pais'=>'Uruguay'],
                        ['nac'=>'Venezolana','code'=>'+58','flag'=>'🇻🇪','pais'=>'Venezuela'],
                        ['nac'=>'Canadiense','code'=>'+1','flag'=>'🇨🇦','pais'=>'Canadá'],
                        ['nac'=>'Estadounidense','code'=>'+1','flag'=>'🇺🇸','pais'=>'Estados Unidos'],
                        ['nac'=>'Alemana','code'=>'+49','flag'=>'🇩🇪','pais'=>'Alemania'],
                        ['nac'=>'Española','code'=>'+34','flag'=>'🇪🇸','pais'=>'España'],
                        ['nac'=>'Francesa','code'=>'+33','flag'=>'🇫🇷','pais'=>'Francia'],
                        ['nac'=>'Italiana','code'=>'+39','flag'=>'🇮🇹','pais'=>'Italia'],
                        ['nac'=>'Holandesa','code'=>'+31','flag'=>'🇳🇱','pais'=>'Países Bajos'],
                        ['nac'=>'Británica','code'=>'+44','flag'=>'🇬🇧','pais'=>'Reino Unido'],
                        ['nac'=>'Suiza','code'=>'+41','flag'=>'🇨🇭','pais'=>'Suiza'],
                        ['nac'=>'Australiana','code'=>'+61','flag'=>'🇦🇺','pais'=>'Australia'],
                        ['nac'=>'China','code'=>'+86','flag'=>'🇨🇳','pais'=>'China'],
                        ['nac'=>'Coreana','code'=>'+82','flag'=>'🇰🇷','pais'=>'Corea del Sur'],
                        ['nac'=>'Japonesa','code'=>'+81','flag'=>'🇯🇵','pais'=>'Japón'],
                        ['nac'=>'Israel','code'=>'+972','flag'=>'🇮🇱','pais'=>'Israel'],
                        ['nac'=>'Otra','code'=>'+','flag'=>'🌍','pais'=>'Otro país'],
                    ];
                    $nacEdit = old('nacionalidad', $cliente->nacionalidad ?? 'Peruana');
                    @endphp
                    <select name="nacionalidad" id="edit-nacionalidad"
                            onchange="editOnNacChange(this)"
                            class="form-select rounded-md shadow-sm mt-1 block w-full border-gray-300">
                        @foreach($paisesEdit as $p)
                            <option value="{{ $p['nac'] }}" data-code="{{ $p['code'] }}"
                                    {{ $nacEdit === $p['nac'] ? 'selected' : '' }}>
                                {{ $p['flag'] }} {{ $p['pais'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-4">
                    <label class="block font-medium text-sm text-gray-700">Tipo de Documento</label>
                    <select name="tipo_documento"
                        class="form-select rounded-md shadow-sm mt-1 block w-full border-gray-300">
                        <option value="">-- Seleccionar --</option>
                        <option value="dni" {{ old('tipo_documento', $cliente->tipo_documento) == 'dni' ? 'selected' : '' }}>DNI</option>
                        <option value="pasaporte" {{ old('tipo_documento', $cliente->tipo_documento) == 'pasaporte' ? 'selected' : '' }}>Pasaporte</option>
                        <option value="otro" {{ old('tipo_documento', $cliente->tipo_documento) == 'otro' ? 'selected' : '' }}>Otro</option>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="block font-medium text-sm text-gray-700">Número de Documento</label>
                    <input type="text" name="numero_documento" value="{{ old('numero_documento', $cliente->numero_documento) }}"
                        class="form-input rounded-md shadow-sm mt-1 block w-full border-gray-300" />
                </div>

                <div class="mb-4">
                    <label class="block font-medium text-sm text-gray-700">WhatsApp</label>
                    @php
                        $waFull  = old('whatsapp', $cliente->whatsapp ?? '');
                        $waMatch = preg_match('/^(\+\d+)\s*(.*)/', $waFull, $waParts);
                        $waNum   = $waMatch ? $waParts[2] : $waFull;
                    @endphp
                    <div class="flex mt-1 rounded-md shadow-sm border border-gray-300 overflow-hidden" id="edit-wa-wrap">
                        <span id="edit-wa-code"
                              style="padding:7px 10px;font-size:0.88rem;font-weight:700;color:#B8935A;background:#F5EFE6;border-right:1px solid #DDD0C0;white-space:nowrap;display:flex;align-items:center;min-width:52px;justify-content:center;font-family:'DM Sans',sans-serif"></span>
                        <input type="tel" id="edit-wa-numero"
                               class="flex-1 border-none outline-none px-3 py-2 text-sm"
                               placeholder="999 999 999"
                               value="{{ $waNum }}"
                               oninput="editSyncWhatsapp()">
                    </div>
                    <input type="hidden" name="whatsapp" id="edit-whatsapp" value="{{ $waFull }}">
                </div>

                <h3 class="text-lg font-semibold mb-4 mt-8">estancia</h3>

                <div class="mb-4">
                    <label class="block font-medium text-sm text-gray-700">Habitación</label>
                    <select name="habitacion_id" required
                        class="form-select rounded-md shadow-sm mt-1 block w-full border-gray-300">
                        @foreach ($habitaciones as $habitacion)
                            <option value="{{ $habitacion->id }}"
                                {{ old('habitacion_id', optional($estancia)->habitacion_id) == $habitacion->id ? 'selected' : '' }}>
                                {{ $habitacion->numero }} - {{ ucfirst($habitacion->tipo) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-4">
                    <label class="block font-medium text-sm text-gray-700">Noches</label>
                    <input type="number" name="noches" value="{{ old('noches', optional($estancia)->noches) }}"
                        class="form-input rounded-md shadow-sm mt-1 block w-full border-gray-300" />
                </div>

                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block font-medium text-sm text-gray-700">Check-in Fecha</label>
                        <input type="date" name="checkin_fecha" required
                            value="{{ old('checkin_fecha', optional($estancia)->checkin_fecha ? optional($estancia)->checkin_fecha->format('Y-m-d') : '') }}"
                            class="form-input rounded-md shadow-sm mt-1 block w-full border-gray-300" />
                    </div>
                    <div>
                        <label class="block font-medium text-sm text-gray-700">Hora de Check-in</label>
                        <input type="time" name="checkin_hora" required
                            value="{{ old('checkin_hora', isset($estancia) && $estancia->checkin_hora ? \Carbon\Carbon::parse($estancia->checkin_hora)->format('H:i') : '12:00') }}"
                            class="form-input rounded-md shadow-sm mt-1 block w-full border-gray-300" />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block font-medium text-sm text-gray-700">Check-out Fecha</label>
                        <input type="date" name="checkout_fecha" required
                            value="{{ old('checkout_fecha', optional($estancia)->checkout_fecha ? optional($estancia)->checkout_fecha->format('Y-m-d') : '') }}"
                            class="form-input rounded-md shadow-sm mt-1 block w-full border-gray-300" />
                    </div>
                    <div>
                        <label class="block font-medium text-sm text-gray-700">Hora de Check-out</label>
                        <input type="time" name="checkout_hora" required
                            value="{{ old('checkout_hora', isset($estancia) && $estancia->checkout_hora ? \Carbon\Carbon::parse($estancia->checkout_hora)->format('H:i') : '12:00') }}"
                            class="form-input rounded-md shadow-sm mt-1 block w-full border-gray-300" />
                    </div>
                </div>

                <div class="mb-4">
                    <label class="block font-medium text-sm text-gray-700">Método de Pago</label>
                    <select name="metodo_pago"
                        class="form-select rounded-md shadow-sm mt-1 block w-full border-gray-300">
                        <option value="">-- Seleccionar --</option>
                        <option value="efectivo" {{ old('metodo_pago', optional($estancia)->metodo_pago) == 'efectivo' ? 'selected' : '' }}>Efectivo</option>
                        <option value="tarjeta" {{ old('metodo_pago', optional($estancia)->metodo_pago) == 'tarjeta' ? 'selected' : '' }}>Tarjeta</option>
                        <option value="transferencia" {{ old('metodo_pago', optional($estancia)->metodo_pago) == 'transferencia' ? 'selected' : '' }}>Transferencia</option>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="block font-medium text-sm text-gray-700">Monto Cancelado (S/.)</label>
                    <input type="number" step="0.01" name="monto_cancelado"
                        value="{{ old('monto_cancelado', optional($estancia)->monto_cancelado) }}"
                        class="form-input rounded-md shadow-sm mt-1 block w-full border-gray-300" />
                </div>

                <div class="mb-4">
                    <label class="block font-medium text-sm text-gray-700">Estado de la estancia</label>
                    <select name="estado_reserva" required
                        class="form-select rounded-md shadow-sm mt-1 block w-full border-gray-300">
                        @foreach (['pendiente', 'confirmada', 'cancelada', 'finalizada'] as $estado)
                            <option value="{{ $estado }}"
                                {{ old('estado_reserva', optional($estancia)->estado) == $estado ? 'selected' : '' }}>
                                {{ ucfirst($estado) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex justify-end mt-6">
                    <button type="submit"
                        class="bg-green-600 hover:bg-green-700 text-white font-semibold py-2 px-4 rounded shadow">
                        Guardar Cambios
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function editOnNacChange(sel) {
            const opt  = sel.options[sel.selectedIndex];
            const code = opt ? (opt.dataset.code || '+51') : '+51';
            document.getElementById('edit-wa-code').textContent = code;
            editSyncWhatsapp();
        }
        function editSyncWhatsapp() {
            const code   = document.getElementById('edit-wa-code').textContent.trim();
            const numero = document.getElementById('edit-wa-numero').value.trim();
            document.getElementById('edit-whatsapp').value = numero ? (code + ' ' + numero) : '';
        }
        document.addEventListener('DOMContentLoaded', function () {
            editOnNacChange(document.getElementById('edit-nacionalidad'));
        });
    </script>
</x-app-layout>
