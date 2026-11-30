<?php

namespace App\Http\Controllers;

use App\Models\Reclamacion;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Libro de Reclamaciones virtual.
 * D.S. 011-2011-PCM (mod. D.S. 006-2014-PCM, 058-2017-PCM y 101-2022-PCM),
 * Ley 29571 arts. 150 y 151 (mod. Ley 32495).
 */
class LibroReclamacionesController extends Controller
{
    /** Datos del proveedor: se COPIAN en cada hoja (art. 5). */
    private const PROVEEDOR = [
        // Persona natural con negocio (confirmado por el dueño el 20/10/2026;
        // es la misma cuenta y RUC del registro de huéspedes en SIGRHE).
        'razon_social' => 'Nombre del Titular',
        'ruc'          => '10000000001',
        'direccion'    => 'Av. Ejemplo 123, Lima, Perú',
    ];

    /** Plazo de respuesta del proveedor, en días calendario (art. 6). */
    private const DIAS_RESPUESTA = 15;

    public function create()
    {
        return view('reclamaciones.form', ['proveedor' => self::PROVEEDOR]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tipo'                  => 'required|in:reclamo,queja',
            'consumidor_nombre'     => 'required|string|max:150',
            'consumidor_doc_tipo'   => 'required|in:DNI,CE,Pasaporte,Otro',
            'consumidor_doc_numero' => 'required|string|max:30',
            'consumidor_email'      => 'required|email|max:150',
            'consumidor_domicilio'  => 'nullable|string|max:200',
            'consumidor_telefono'   => 'nullable|string|max:30',
            'consumidor_medio_respuesta' => 'required|in:email,domicilio,ambos',
            'menor_de_edad'         => 'nullable|boolean',
            'apoderado_nombre'      => 'required_if:menor_de_edad,1|nullable|string|max:150',
            'apoderado_domicilio'   => 'nullable|string|max:200',
            'apoderado_telefono'    => 'nullable|string|max:30',
            'apoderado_email'       => 'nullable|email|max:150',
            'bien_tipo'             => 'required|in:producto,servicio',
            'bien_descripcion'      => 'nullable|string|max:255',
            'bien_monto'            => 'nullable|numeric|min:0|max:99999999',
            'reserva_codigo'        => 'nullable|string|max:30',
            'detalle'               => 'required|string|max:4000',
            'pedido'                => 'nullable|string|max:2000',
            'conformidad'           => 'accepted',
        ], [
            'conformidad.accepted'  => 'Debes confirmar que la información es correcta y que estás conforme con los términos de tu reclamo o queja.',
            'apoderado_nombre.required_if' => 'Si el consumidor es menor de edad, la ley exige los datos de uno de sus padres o representante.',
        ]);

        $ahora = Carbon::now('America/Lima');

        /* El correlativo se genera dentro de una transacción con bloqueo para
           que dos envíos simultáneos no reciban el mismo número (art. 5: la hoja
           debe llevar numeración correlativa). */
        $reclamacion = DB::transaction(function () use ($data, $request, $ahora) {
            $ultimo = Reclamacion::where('correlativo', 'like', 'LL-' . $ahora->year . '-%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->value('correlativo');
            $n = $ultimo ? ((int) substr($ultimo, -6)) + 1 : 1;

            return Reclamacion::create($data + [
                'correlativo'            => sprintf('LL-%d-%06d', $ahora->year, $n),
                'token'                  => bin2hex(random_bytes(32)),
                'presentado_en'          => $ahora,
                'origen'                 => 'virtual',
                'proveedor_razon_social' => self::PROVEEDOR['razon_social'],
                'proveedor_ruc'          => self::PROVEEDOR['ruc'],
                'proveedor_direccion'    => self::PROVEEDOR['direccion'],
                'menor_de_edad'          => (bool) ($data['menor_de_edad'] ?? false),
                'conformidad'            => true,
                'vence_en'               => $ahora->copy()->addDays(self::DIAS_RESPUESTA),
                'ip'                     => $request->ip(),
                'user_agent'             => Str::limit((string) $request->userAgent(), 250, ''),
            ]);
        });

        return redirect()
            ->route('reclamaciones.hoja', $reclamacion->token)
            ->with('recien_creada', true);
    }

    /** Hoja imprimible. Token de 64 hex, sin listado público, sin indexar. */
    public function hoja(string $token)
    {
        $r = Reclamacion::where('token', $token)->firstOrFail();

        return response()
            ->view('reclamaciones.hoja', [
                'r'      => $r,
                'recien' => session('recien_creada', false),
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, private');
    }
}
