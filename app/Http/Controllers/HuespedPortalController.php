<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Models\Estancia;
use App\Models\SolicitudHuesped;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HuespedPortalController extends Controller
{
    const TIPOS = [
        'limpieza'     => ['label' => 'Limpieza',              'icon' => 'mop',      'color' => '#E8F5EE', 'color_icon' => '#3E7155'],
        'toallas'      => ['label' => 'Más toallas',           'icon' => 'towel',    'color' => '#EEF3FD', 'color_icon' => '#2c5bb5'],
        'almohadas'    => ['label' => 'Más almohadas',         'icon' => 'pillow',   'color' => '#F3EEFF', 'color_icon' => '#6b33c9'],
        'room_service' => ['label' => 'Servicio al cuarto',    'icon' => 'food',     'color' => '#FEF9E7', 'color_icon' => '#b97b00'],
        'taxi'         => ['label' => 'Pedir taxi',            'icon' => 'taxi',     'color' => '#FDF0F4', 'color_icon' => '#A6375A'],
        'despertador'  => ['label' => 'Despertador',           'icon' => 'alarm',    'color' => '#FFF3EC', 'color_icon' => '#c25e00'],
        'recepcion'    => ['label' => 'Contactar recepción',   'icon' => 'bell',     'color' => '#F5EFE6', 'color_icon' => '#4A3728'],
        'otro'         => ['label' => 'Otro pedido',           'icon' => 'dots',     'color' => '#F5F5F5', 'color_icon' => '#6B7280'],
    ];

    // ── Sesión helpers ─────────────────────────────────────────────────────
    private function sessionKey(): string { return 'huesped_estancia_id'; }

    private function estanciaActiva(): ?Estancia
    {
        $id = session($this->sessionKey());
        if (!$id) return null;
        $e = Estancia::with(['habitacion', 'cliente'])->find($id);
        if (!$e || $e->estado !== 'ocupada') {
            session()->forget([$this->sessionKey(), 'huesped_empresa_id']);
            return null;
        }
        return $e;
    }

    // ── Login (un único QR por hotel) ──────────────────────────────────────
    public function loginForm(Empresa $empresa)
    {
        $e = $this->estanciaActiva();
        if ($e && $e->empresa_id === $empresa->id) {
            return redirect()->route('huesped.portal');
        }
        return view('huesped.login', compact('empresa'));
    }

    public function login(Request $request, Empresa $empresa)
    {
        $request->validate([
            'numero_documento' => 'required|string|max:20',
        ], ['numero_documento.required' => 'Por favor ingresa tu número de documento.']);

        $dni = trim(strtolower($request->numero_documento));

        $estancia = Estancia::with(['habitacion', 'cliente'])
            ->where('empresa_id', $empresa->id)
            ->where('estado', 'ocupada')
            ->whereHas('cliente', fn ($q) => $q->whereRaw('LOWER(numero_documento) = ?', [$dni]))
            ->latest()
            ->first();

        if (!$estancia) {
            return back()
                ->withInput()
                ->withErrors(['numero_documento' => 'No encontramos un huésped activo con ese documento. Verifica el número o consulta en recepción.']);
        }

        session([
            $this->sessionKey()    => $estancia->id,
            'huesped_empresa_id'   => $empresa->id,
        ]);

        return redirect()->route('huesped.portal');
    }

    public function logout()
    {
        $empresaId = session('huesped_empresa_id', 1);
        session()->forget([$this->sessionKey(), 'huesped_empresa_id']);
        return redirect()->route('huesped.loginForm', $empresaId);
    }

    // ── Portal principal ───────────────────────────────────────────────────
    public function portal()
    {
        $estancia = $this->estanciaActiva();
        if (!$estancia) {
            return redirect()->back()->withErrors(['session' => 'Tu sesión expiró. Escanea el QR nuevamente.']);
        }

        $solicitudes = SolicitudHuesped::where('estancia_id', $estancia->id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $tipoLabels = [
            'estandar'             => 'Estándar',
            'doble_2_1'            => 'Doble 2+1',
            'doble_2_2'            => 'Doble 2+2',
            // Denominaciones anteriores: solo para estancias históricas
            'matrimonial_estandar' => 'Matrimonial Estándar',
            'matrimonial_superior' => 'Matrimonial Superior',
            'queen'                => 'Queen',
            'king'                 => 'King',
            'doble'                => 'Doble',
        ];

        return view('huesped.portal', [
            'estancia'    => $estancia,
            'habitacion'  => $estancia->habitacion,
            'cliente'     => $estancia->cliente,
            'solicitudes' => $solicitudes,
            'tipos'       => self::TIPOS,
            'tipoLabels'  => $tipoLabels,
        ]);
    }

    // ── Enviar solicitud ───────────────────────────────────────────────────
    public function solicitud(Request $request)
    {
        $estancia = $this->estanciaActiva();
        if (!$estancia) {
            return response()->json(['error' => 'Sesión expirada'], 401);
        }

        $request->validate([
            'tipo'        => 'required|in:' . implode(',', array_keys(self::TIPOS)),
            'descripcion' => 'nullable|string|max:300',
        ]);

        SolicitudHuesped::create([
            'empresa_id'   => $estancia->empresa_id,
            'estancia_id'  => $estancia->id,
            'habitacion_id'=> $estancia->habitacion_id,
            'tipo'         => $request->tipo,
            'descripcion'  => $request->descripcion,
            'estado'       => 'pendiente',
        ]);

        return redirect()->route('huesped.portal')->with('solicitud_ok', self::TIPOS[$request->tipo]['label']);
    }

    // ── Mi cuenta ──────────────────────────────────────────────────────────
    public function cuenta()
    {
        $estancia = $this->estanciaActiva();
        if (!$estancia) {
            return redirect()->route('huesped.portal');
        }

        $pagos = $estancia->pagos ?? collect();

        return view('huesped.cuenta', [
            'estancia'   => $estancia,
            'habitacion' => $estancia->habitacion,
            'pagos'      => $pagos,
        ]);
    }

    // ── Admin: solicitudes ─────────────────────────────────────────────────
    public function adminSolicitudes()
    {
        $empresaId = Auth::user()->empresa_id;

        $pendientes = SolicitudHuesped::where('empresa_id', $empresaId)
            ->where('estado', 'pendiente')
            ->with(['habitacion', 'estancia.cliente'])
            ->orderBy('created_at')
            ->get();

        $recientes = SolicitudHuesped::where('empresa_id', $empresaId)
            ->where('estado', 'atendida')
            ->with(['habitacion', 'estancia.cliente'])
            ->orderByDesc('atendida_at')
            ->limit(30)
            ->get();

        return view('huesped.solicitudes-admin', [
            'pendientes' => $pendientes,
            'recientes'  => $recientes,
            'tipos'      => self::TIPOS,
        ]);
    }

    public function atender(SolicitudHuesped $solicitudHuesped)
    {
        abort_if($solicitudHuesped->empresa_id !== Auth::user()->empresa_id, 403);
        $solicitudHuesped->update(['estado' => 'atendida', 'atendida_at' => now()]);
        return back()->with('success', 'Solicitud marcada como atendida.');
    }

    // ── Admin: QR sheet ────────────────────────────────────────────────────
    public function qrSheet()
    {
        $empresa = Empresa::findOrFail(Auth::user()->empresa_id);
        $url     = route('huesped.loginForm', $empresa);
        return view('huesped.qr-sheet', compact('empresa', 'url'));
    }

    // ── Tablet recepción ───────────────────────────────────────────────────
    private function empresaPorTabletToken(string $token): Empresa
    {
        return Empresa::where('tablet_token', $token)->firstOrFail();
    }

    private function tabletAuthed(string $token): bool
    {
        return session('tablet_authed_' . $token) === true;
    }

    public function tablet(string $token)
    {
        $empresa = $this->empresaPorTabletToken($token);
        if (!$this->tabletAuthed($token)) {
            return view('huesped.tablet-login', compact('empresa', 'token'));
        }
        return view('huesped.tablet', compact('empresa', 'token'));
    }

    public function tabletLogin(Request $request, string $token)
    {
        $empresa = $this->empresaPorTabletToken($token);
        $pin     = $request->input('pin', '');

        if ($pin !== $empresa->tablet_pin) {
            return response()->json(['ok' => false, 'error' => 'PIN incorrecto']);
        }

        session(['tablet_authed_' . $token => true]);
        return response()->json(['ok' => true]);
    }

    public function tabletLogout(string $token)
    {
        $this->empresaPorTabletToken($token); // valida que el token exista
        session()->forget('tablet_authed_' . $token);
        return redirect()->route('huesped.tablet', $token);
    }

    public function tabletCambiarPin(Request $request)
    {
        $request->validate(['pin' => 'required|digits:4']);
        Empresa::where('id', Auth::user()->empresa_id)
            ->update(['tablet_pin' => $request->pin]);
        return back()->with('success', 'PIN de tablet actualizado.');
    }

    public function tabletJson(string $token)
    {
        $empresa = $this->empresaPorTabletToken($token);

        $pendientes = SolicitudHuesped::where('empresa_id', $empresa->id)
            ->where('estado', 'pendiente')
            ->with(['habitacion:id,numero', 'estancia.cliente:id,nombre'])
            ->orderBy('created_at')
            ->get()
            ->map(fn ($s) => [
                'id'          => $s->id,
                'hab'         => $s->habitacion->numero ?? '?',
                'cliente'     => explode(' ', $s->estancia->cliente->nombre ?? '')[0],
                'tipo'        => $s->tipo,
                'label'       => self::TIPOS[$s->tipo]['label'] ?? $s->tipo,
                'color'       => self::TIPOS[$s->tipo]['color'] ?? '#F5F5F5',
                'color_icon'  => self::TIPOS[$s->tipo]['color_icon'] ?? '#9B8C7A',
                'descripcion' => $s->descripcion,
                'minutos'     => $s->created_at->diffInMinutes(now()),
                'hora'        => $s->created_at->format('H:i'),
            ]);

        return response()->json(['pendientes' => $pendientes]);
    }

    public function tabletAtender(string $token, SolicitudHuesped $solicitudHuesped)
    {
        $empresa = $this->empresaPorTabletToken($token);
        abort_if($solicitudHuesped->empresa_id !== $empresa->id, 403);
        $solicitudHuesped->update(['estado' => 'atendida', 'atendida_at' => now()]);
        return response()->json(['ok' => true]);
    }
}
