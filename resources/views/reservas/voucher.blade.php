{{--
    Voucher de reserva en PDF (dompdf).

    Restricciones de dompdf a tener en cuenta si se edita:
    - No hay flexbox ni grid: la maquetación va con <table> y float.
    - Solo las fuentes embebidas (DejaVu Sans / DejaVu Serif). Nada de
      Google Fonts ni emojis: los emojis salen como cuadrados.
    - Los <a href> sí quedan clicables en el PDF.
--}}
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Reserva {{ $codigo }} — Mi Hostal Hostel</title>
<style>
    @page { margin: 0; }
    body {
        margin: 0;
        font-family: 'DejaVu Sans', sans-serif;
        font-size: 10px;
        color: #1E1407;
        line-height: 1.5;
    }
    .wrap { padding: 0 38px 28px; }

    /* Cabecera */
    .head { background: #6F7D5C; color: #fff; padding: 20px 38px 16px; }
    .head__logo { width: 42px; vertical-align: middle; }
    .head__name { font-family: 'DejaVu Serif', serif; font-size: 19px; font-weight: bold; letter-spacing: .5px; }
    .head__sub { font-size: 9px; color: #E4E9DC; letter-spacing: 1.6px; text-transform: uppercase; }
    .head__doc { font-size: 9px; color: #E4E9DC; letter-spacing: 1.6px; text-transform: uppercase; text-align: right; }
    .head__date { font-size: 11px; color: #fff; text-align: right; }

    /* Código */
    .code { background: #F5EFE6; border: 2px solid #B8935A; border-radius: 10px; padding: 13px 18px; margin: 20px 0 18px; }
    .code__l { font-size: 8px; letter-spacing: 1.8px; text-transform: uppercase; color: #8a7a62; }
    .code__v { font-family: 'DejaVu Serif', serif; font-size: 30px; font-weight: bold; color: #1E1407; letter-spacing: 3px; line-height: 1.1; }
    .code__h { font-size: 9px; color: #6b5c47; }

    /* Bloques */
    .sec { margin-bottom: 16px; }
    .sec__t { font-size: 8.5px; font-weight: bold; letter-spacing: 1.6px; text-transform: uppercase; color: #9B8C7A;
              border-bottom: 1px solid #DDD0C0; padding-bottom: 4px; margin-bottom: 8px; }

    table.data { width: 100%; border-collapse: collapse; }
    table.data td { padding: 4px 0; vertical-align: top; }
    .k { color: #9B8C7A; width: 86px; font-size: 9px; }
    .v { font-weight: bold; }
    .big { font-size: 13px; font-family: 'DejaVu Serif', serif; }

    /* Dinero */
    .pay { width: 100%; border-collapse: collapse; background: #FDFAF5; border: 1px solid #DDD0C0; border-radius: 8px; }
    .pay td { padding: 7px 12px; border-bottom: 1px solid #EDE3D4; }
    .pay tr:last-child td { border-bottom: none; }
    .pay .lbl { color: #4A3728; }
    .pay .amt { text-align: right; font-weight: bold; }
    .due { background: #FEF4CC; }
    .due .lbl, .due .amt { color: #7a5800; font-size: 12px; }
    .paid .lbl, .paid .amt { color: #1e5c38; }

    /* Cómo llegar */
    .go { background: #FDFAF5; border: 1px solid #DDD0C0; border-radius: 8px; padding: 11px 14px; }
    .go__a { font-size: 12px; font-weight: bold; }
    .btn { display: inline-block; padding: 6px 14px; border-radius: 6px; font-size: 10px; font-weight: bold;
           text-decoration: none; margin-right: 7px; }
    .btn--maps { background: #3E7155; color: #fff; }
    .btn--waze { background: #1a3d6e; color: #fff; }
    .url { font-size: 7.5px; color: #9B8C7A; word-break: break-all; }

    .note { font-size: 9px; color: #6b5c47; }
    .warn { background: #fce4ec; border: 1px solid #f0b3c7; border-radius: 8px; padding: 9px 13px; color: #8c2240; font-size: 9px; }
    .refund { background: #fce4ec; border: 2px solid #8c2240; border-radius: 8px; padding: 10px 14px; color: #8c2240; margin-bottom: 12px; }
    .refund__t { font-size: 12px; font-weight: bold; text-transform: uppercase; letter-spacing: .4px; margin-bottom: 4px; }
    .refund__d { font-size: 10.5px; }
    .refund__n { font-size: 9.5px; margin-top: 3px; }
    .foot { border-top: 1px solid #DDD0C0; margin-top: 16px; padding-top: 9px; font-size: 8px; color: #9B8C7A; }
    .col { width: 50%; vertical-align: top; }
</style>
</head>
<body>

<div class="head">
    <table style="width:100%;border-collapse:collapse">
        <tr>
            <td>
                <div class="head__name">Mi Hostal Hostel</div>
                <div class="head__sub">Lima &middot; Perú</div>
            </td>
            <td>
                <div class="head__doc">Confirmación de reserva</div>
                <div class="head__date">Llegada: {{ $reserva->fecha_llegada->locale('es')->isoFormat('D [de] MMMM [de] YYYY') }}</div>
            </td>
        </tr>
    </table>
</div>

<div class="wrap">

    {{-- Lo único que el huésped necesita recordar --}}
    <div class="code">
        <table style="width:100%;border-collapse:collapse">
            <tr>
                <td>
                    <div class="code__l">Código de reserva</div>
                    <div class="code__v">{{ $codigo }}</div>
                </td>
                <td style="text-align:right;width:52%">
                    <div class="code__h">
                        Al llegar solo diga este código en recepción.<br>
                        Presente su documento de identidad.
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <table style="width:100%;border-collapse:collapse">
        <tr>
            <td class="col" style="padding-right:16px">
                <div class="sec">
                    <div class="sec__t">Huésped</div>
                    <table class="data">
                        <tr><td class="k">Nombre</td><td class="v">{{ $reserva->nombre_huesped }}</td></tr>
                        @if($reserva->documento_huesped)
                        <tr><td class="k">Documento</td><td class="v">{{ $reserva->documento_huesped }}</td></tr>
                        @endif
                        @if($reserva->telefono_huesped)
                        <tr><td class="k">Teléfono</td><td class="v">{{ $reserva->telefono_huesped }}</td></tr>
                        @endif
                        <tr><td class="k">Personas</td><td class="v">{{ $reserva->num_pax }}</td></tr>
                    </table>
                </div>
            </td>
            <td class="col" style="padding-left:16px">
                <div class="sec">
                    <div class="sec__t">Estadía</div>
                    <table class="data">
                        <tr>
                            <td class="k">Llegada</td>
                            <td class="v big">{{ $reserva->fecha_llegada->locale('es')->isoFormat('ddd D MMM') }}
                                <span style="font-size:10px;font-family:'DejaVu Sans',sans-serif">desde {{ $horaCheckin }}</span>
                            </td>
                        </tr>
                        <tr>
                            <td class="k">Salida</td>
                            <td class="v big">{{ $salida->locale('es')->isoFormat('ddd D MMM') }}
                                <span style="font-size:10px;font-family:'DejaVu Sans',sans-serif">hasta {{ $horaCheckout }}</span>
                            </td>
                        </tr>
                        <tr><td class="k">Noches</td><td class="v">{{ $reserva->noches }}</td></tr>
                        <tr><td class="k">Habitación</td><td class="v">{{ $tipoLabel }}</td></tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <div class="sec">
        <div class="sec__t">Importe</div>
        <table class="pay">
            <tr>
                <td class="lbl">Total de la estadía</td>
                <td class="amt">S/ {{ number_format($total, 2) }}</td>
            </tr>
            @if($pagado > 0)
            <tr class="paid">
                <td class="lbl">Adelanto recibido</td>
                <td class="amt">&minus; S/ {{ number_format($pagado, 2) }}</td>
            </tr>
            @endif
            @if($porPagar > 0)
            <tr class="due">
                <td class="lbl">Por pagar al llegar</td>
                <td class="amt">S/ {{ number_format($porPagar, 2) }}</td>
            </tr>
            @else
            <tr class="paid">
                <td class="lbl">Estado</td>
                <td class="amt">PAGADO</td>
            </tr>
            @endif
        </table>
    </div>

    <div class="sec">
        <div class="sec__t">Cómo llegar</div>
        <div class="go">
            <div class="go__a">{{ $direccion }}</div>
            @if($referencia)
            <div class="note" style="margin-bottom:6px">{{ $referencia }}</div>
            @endif
            <div style="margin:9px 0 2px">
                <a href="{{ $mapsUrl }}" class="btn btn--maps">Abrir en Google Maps</a>
                <a href="{{ $wazeUrl }}" class="btn btn--waze">Abrir en Waze</a>
                <span class="note">&nbsp;Toque el botón desde el celular</span>
            </div>
            @if($telefono)
            <div class="note" style="margin-top:7px">¿Dudas al llegar? Escríbanos o llámenos: <strong>{{ $telefono }}</strong></div>
            @endif
        </div>
    </div>

    @if($reserva->notas_huesped)
    <div class="sec">
        <div class="sec__t">Pedido del huésped</div>
        <div class="note">{{ $reserva->notas_huesped }}</div>
    </div>
    @endif

    {{-- La regla de devoluciones va sola y a todo el ancho: es lo que más
         reclamos evita, no puede perderse entre las normas. --}}
    <div class="refund">
        <div class="refund__t">Devoluciones: solo hasta 24 horas antes del check-in</div>
        @if($enPlazoDevolucion)
        <div class="refund__d">
            Puede cancelar con devolución de su dinero únicamente hasta el
            <strong>{{ $cancelaHasta->format('d/m/Y') }} a las {{ $cancelaHasta->format('H:i') }} hrs</strong>.
        </div>
        <div class="refund__n">
            Pasada esa fecha y hora, o si no se presenta, <strong>NO SE DEVUELVE el dinero abonado</strong>. Sin excepciones.
        </div>
        @else
        <div class="refund__d">
            Su llegada es en menos de 24 horas:
            <strong>el dinero abonado por esta reserva YA NO TIENE DEVOLUCIÓN</strong>,
            aunque cancele o no se presente. Sin excepciones.
        </div>
        @endif
        <div class="refund__n">Postergar la reserva tiene un costo adicional de S/ 20.00.</div>
    </div>

    <div class="sec__t">Normas del hostel</div>
    <div class="note">
        No se permite el ingreso de mascotas. &middot; Prohibido fumar en áreas interiores.<br>
        Respetar el orden y la limpieza de habitaciones y zonas comunes. &middot;
        Trato respetuoso con otros huéspedes y con el personal.
    </div>

    <div class="foot">
        <table style="width:100%;border-collapse:collapse">
            <tr>
                <td>
                    Reserva <strong>{{ $codigo }}</strong> &middot; emitida el {{ $emitido->format('d/m/Y H:i') }}
                    @if($reserva->atendidoPor) &middot; atendió {{ $reserva->atendidoPor->nombre }} @endif
                </td>
                <td style="text-align:right">Mi Hostal Hostel &middot; {{ $direccion }}</td>
            </tr>
        </table>
    </div>

</div>
</body>
</html>
