# Noches guardadas

Una noche guardada es una estadía que el hotel le debe a un huésped que ya pagó
y no durmió: se fue antes de su fecha de salida, se le compensó algo, o Booking
le cobró una noche que no usó.

## Por qué existe esta sección

Hasta ahora recepción las anotaba como "reservas" con llegada en 2030 para que
nadie las borrara. Eso traía tres problemas:

1. **Sin caducidad.** El hotel quedaba debiendo una noche para siempre.
2. **Sin dueño claro.** El dinero figuraba como adelanto de una reserva que
   nunca iba a existir, así que no se sabía a quién se le debía qué.
3. **Bloqueaba cupo.** Una reserva confirmada en 2030 ocupa inventario en una
   fecha imposible y el motor de disponibilidad la respeta.

## Regla de plata

**El dinero de una noche guardada ya entró a caja el día que se cobró.**

Al canjearla no vuelve a entrar. Se crea un pago de tipo `noche_guardada` en la
estancia, que suma en la cuenta del huésped y en `monto_cancelado`, pero queda
fuera del scope `caja` de `Pago`, así que no aparece en el reporte de turno ni
en los ingresos del panel. Es el mismo mecanismo que los adelantos de reserva
(`abono_reserva`).

Esos pagos no se pueden borrar desde la estancia: el crédito quedaría consumido
sin estar acreditado. Se deshacen desde esta sección.

## Vigencia

Máximo **45 días** (`NocheGuardada::DIAS_MAXIMOS`). El servicio recorta cualquier
fecha o plazo que pase de ahí, venga del formulario o de un comando. A los 7
días del vencimiento (`DIAS_AVISO`) aparece un aviso en **Hoy**, un contador en
el menú y una pestaña propia en la sección.

## Estados

| Estado | Qué significa |
|---|---|
| `disponible` | Vigente, se puede canjear |
| `usada` | Se aplicó a una estancia (queda el `pago_id` y la estancia) |
| `vencida` | Se pasó la fecha. El barrido nocturno la marca, no la borra |
| `anulada` | Se cerró de común acuerdo (devolución, error), con motivo obligatorio |

Nada se borra nunca: el monto se conserva para poder auditarlo.

## Cómo se usa en la UI

**Crear desde un check-out.** En el modal de check-out, si al huésped le quedan
noches pagadas sin usar, aparece el bloque «Se va antes — guardarle la noche».
Pide noches, monto, vigencia y motivo. No deja guardar más plata de la que el
huésped pagó, y si la validación falla la estancia no se cierra.

**Crear a mano.** Botón «Guardar una noche» en `/noches-guardadas`, para
compensaciones y noches de Booking.

**Canjear en el check-in.** El formulario de check-in busca créditos vigentes
por documento, teléfono y nombre mientras se teclea, igual que con las reservas.
Al aplicar uno, descuenta el monto de lo que hay que cobrar ahora.

**Anular.** Desde la sección, con motivo obligatorio.

## Comandos

```bash
# Vence las que pasaron su fecha (programado a diario, 00:45 hora de Lima)
php artisan noches:expirar
php artisan noches:expirar --seco      # solo lista

# Convierte las reservas con fecha imposible en noches guardadas de verdad
php artisan noches:migrar-reservas                       # simula
php artisan noches:migrar-reservas --aplicar             # exige backup < 24 h
php artisan noches:migrar-reservas --aplicar --reserva=51 --reserva=71
```

La migración no regala 45 días nuevos: los cuenta desde que se creó la reserva
original. Si ese plazo ya se agotó, da una ventana de gracia (`--gracia`,
14 días por omisión) para poder contactar al huésped en lugar de vencerle el
crédito el mismo día.

Al migrar, la reserva pasa a `cancelada_sin_cargo` y sus abonos quedan con
destino `noche_guardada`. **No se registra una devolución**: el dinero sigue
siendo del hotel, con una deuda en servicio encima.
