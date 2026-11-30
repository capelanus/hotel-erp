# Webhooks y API para n8n

Integración entre el ERP de Mi Hostal Hostel (`https://mihostal.example.com`)
y n8n. Dos caminos:

- **Webhooks**: el ERP avisa a n8n cuando pasa algo con una reserva.
- **API con token**: n8n consulta el ERP y deja constancia de lo que envió.

Todo se configura en **Ajustes** (solo admin): URL del webhook, secreto de
firma y tokens de API.

---

## 1. Webhooks salientes

### Cómo se entregan

Cada evento se guarda en la tabla `webhook_entregas` y lo despacha una tarea
programada **cada minuto** (`webhooks:enviar`). Por eso el aviso puede tardar
hasta un minuto: es a propósito, así una caída de n8n no frena el ERP ni se
pierde el evento.

Si n8n no responde `2xx`, se reintenta con espera creciente:

| Intento | Espera desde el anterior |
|--------:|--------------------------|
| 1 | inmediato |
| 2 | 1 minuto |
| 3 | 5 minutos |
| 4 | 15 minutos |
| 5 | 1 hora |
| 6 | 6 horas |

Agotados los reintentos la entrega queda como `fallido` y salta un aviso en la
campana del ERP. Los últimos diez envíos se ven en Ajustes.

### Cabeceras

```
Content-Type: application/json
X-Llama-Event: reserva.confirmada
X-Llama-Delivery: 9f1c0f5a-3b7e-4c11-9a02-7d3b6e5f1a44
X-Llama-Signature: sha256=<hmac>
```

- `X-Llama-Delivery` es único por entrega y **no cambia entre reintentos**:
  úsalo para descartar duplicados si n8n procesa dos veces.
- `X-Llama-Signature` es `hash_hmac('sha256', <cuerpo crudo>, <secreto>)`.

### Verificar la firma en n8n

En un nodo *Code* antes de tu lógica:

```js
const crypto = require('crypto');

const secreto = $env.LLAMA_WEBHOOK_SECRET;          // guárdalo en las variables de n8n
const cuerpo  = JSON.stringify($json.body);          // el cuerpo tal como llegó
const firma   = $input.first().headers['x-llama-signature'];

const esperada = 'sha256=' + crypto.createHmac('sha256', secreto).update(cuerpo).digest('hex');

if (firma !== esperada) {
  throw new Error('Firma inválida: el aviso no viene del ERP');
}

return $input.all();
```

> Si n8n vuelve a serializar el JSON puede reordenar claves y la firma no
> cuadrará. Activa **"Raw body"** en el Webhook node y firma sobre ese texto
> exacto.

### Eventos

| Evento | Cuándo se dispara |
|---|---|
| `reserva.creada` | Se crea una reserva (recepción, web pública o iCal de Booking) |
| `reserva.confirmada` | Pasa a confirmada (normalmente al registrar el primer adelanto) |
| `reserva.adelanto_registrado` | Se registra un abono. Puede llegar junto con `reserva.confirmada` |
| `reserva.llego` | El huésped hizo check-in y la reserva quedó vinculada a la estancia |
| `reserva.no_show` | No llegó: lo marca recepción o la tarea nocturna de las 00:30 |
| `reserva.cancelada` | Cancelada con o sin cargo (mira `detalle.con_cargo`) |

Además, el botón "Enviar evento de prueba" manda un `prueba` con la misma
firma y cabeceras, pero con un cuerpo mínimo.

### Cuerpo

Todos los eventos comparten la misma forma. `detalle` cambia según el evento
y puede no venir.

```json
{
  "evento": "reserva.adelanto_registrado",
  "ocurrio_en": "2026-09-28T14:32:07-05:00",
  "hotel": "Mi Hostal Hostel",
  "reserva": {
    "id": 128,
    "estado": "confirmada",
    "estado_label": "Confirmada",
    "origen": "whatsapp",
    "origen_label": "WhatsApp",
    "de_canal_externo": false,
    "huesped": {
      "nombre": "Inés Navarro",
      "telefono": "+51987654321",
      "whatsapp": "51987654321",
      "email": "lucila@example.com",
      "documento": "12345678",
      "pax": 2
    },
    "estadia": {
      "fecha_llegada": "2026-10-12",
      "hora_llegada": "14:00",
      "llegada_at": "2026-10-12T14:00:00-05:00",
      "fecha_salida": "2026-10-15",
      "noches": 3,
      "tipo": "estandar",
      "habitacion": null
    },
    "dinero": {
      "total": 260.0,
      "abonado": 100.0,
      "por_pagar": 160.0,
      "moneda": "PEN",
      "fecha_limite_adelanto": null
    },
    "seguimiento": {
      "recordada_at": null,
      "proximo_seguimiento_at": null,
      "no_show_at": null,
      "cancelada_at": null,
      "motivo_cancelacion": null
    },
    "notas": "Llega en taxi del aeropuerto",
    "atendio": "Andrés",
    "creada_en": "2026-09-28T11:02:44-05:00",
    "url": "https://mihostal.example.com/reservas/128"
  },
  "detalle": {
    "monto": 100.0,
    "metodo_pago": "yape_plin",
    "por": "Andrés"
  }
}
```

`detalle` por evento:

| Evento | Campos de `detalle` |
|---|---|
| `reserva.creada` | `registrada_por`, `meta` (incluye `sobreventa_motivo` si se forzó) |
| `reserva.confirmada` | `estado_anterior`, `motivo`, `por` |
| `reserva.adelanto_registrado` | `monto`, `metodo_pago`, `notas`, `por` |
| `reserva.llego` | `estado_anterior`, `por` |
| `reserva.no_show` | `estado_anterior`, `motivo` (la tarea nocturna manda el suyo) |
| `reserva.cancelada` | `estado_anterior`, `motivo`, `con_cargo` (solo si es `true`) |

Notas útiles:

- `huesped.whatsapp` viene sin `+` ni espacios, listo para `https://wa.me/<valor>`.
- `estadia.habitacion` es `null` mientras no se asigne una habitación.
- Las reservas que entran por el calendario de Booking traen
  `de_canal_externo: true`, no tienen teléfono y su importe es el **precio de
  lista** (el real lo liquida el canal). No les mandes WhatsApp.

---

## 2. API

Base: `https://mihostal.example.com/api`
Autenticación: `Authorization: Bearer <token>` (se crea en Ajustes → Tokens de API).
Límite: 120 peticiones por minuto.

Sin token o con uno revocado devuelve `401`.

### `GET /reservas/seguimiento`

Las listas que alimentan los flujos. Parámetros opcionales: `lista` (una sola)
y `limite` (1–200, por defecto 50).

```
GET /api/reservas/seguimiento?lista=manana_sin_recordar
```

| Lista | Para qué sirve |
|---|---|
| `llegan_hoy` | Llegadas del día (incluye las que ya hicieron check-in) |
| `sin_adelanto` | Activas sin un sol cobrado |
| `sin_adelanto_vencido` | Las anteriores con el plazo ya vencido → avisar o cancelar |
| `manana_sin_recordar` | Llegan mañana y nadie les escribió → recordatorio |
| `paso_la_hora` | Pasó su hora de llegada y siguen sin check-in → «¿sigue en pie?» |
| `seguimientos_hoy` | Con un seguimiento programado para hoy o atrasado |

Las de Booking no salen en `sin_adelanto` ni en `manana_sin_recordar`: no hay
a quién cobrarle ni a quién escribirle.

```json
{
  "generado_en": "2026-09-28T14:40:00-05:00",
  "contadores": {
    "llegadas_hoy": 3,
    "sin_adelanto": 2,
    "sin_adelanto_vencido": 1,
    "manana_sin_recordar": 4,
    "por_cerrar": 0,
    "seguimientos_hoy": 1,
    "activas": 11
  },
  "listas": {
    "manana_sin_recordar": [ { "id": 128, "...": "igual que reserva del webhook" } ]
  }
}
```

### `GET /reservas/{id}`

```json
{ "reserva": { "id": 128, "...": "igual que reserva del webhook" } }
```

Una reserva que no existe devuelve `404`.

### `POST /reservas/{id}/bitacora`

Deja constancia de lo que n8n envió. Devuelve `201`.

```json
{
  "canal": "whatsapp",
  "nota": "Recordatorio de llegada enviado automáticamente",
  "proximo_seguimiento_at": "2026-10-11T18:00:00-05:00",
  "marcar_recordada": true
}
```

- `canal`: `whatsapp`, `llamada`, `email`, `otro` o `sistema`.
- `nota`: obligatoria, hasta 1000 caracteres.
- `proximo_seguimiento_at`: opcional; aparece en la bandeja de Hoy.
- `marcar_recordada`: opcional. Si es `true` y la reserva lo admite, pasa a
  estado *recordada* y deja de salir en `manana_sin_recordar`.

```json
{
  "ok": true,
  "seguimiento_id": 57,
  "marcada_recordada": true,
  "reserva": { "id": 128, "estado": "recordada", "...": "" }
}
```

---

## 3. Flujos sugeridos en n8n

**Recordatorio del día anterior** — Cron 10:00 → `GET /reservas/seguimiento?lista=manana_sin_recordar`
→ por cada una, WhatsApp a `huesped.whatsapp` → `POST /reservas/{id}/bitacora`
con `marcar_recordada: true`. Al marcarla, mañana ya no vuelve a salir.

**Aviso de adelanto sin pagar** — Cron cada 2 h → `?lista=sin_adelanto_vencido`
→ mensaje con los datos de cobro → `POST .../bitacora` con
`proximo_seguimiento_at` dentro de 24 h para que recepción lo vea en Hoy.

**«No llegó»** — Cron cada hora → `?lista=paso_la_hora` → WhatsApp preguntando
si sigue en pie → bitácora. La tarea de las 00:30 cerrará como no-show lo que
siga sin check-in, y eso disparará `reserva.no_show` por webhook.

**Aviso interno de reserva nueva** — Webhook `reserva.creada` → filtra
`reserva.origen === 'web'` → mensaje al grupo del equipo.

---

## 4. Problemas frecuentes

| Síntoma | Qué mirar |
|---|---|
| No llega ningún webhook | Ajustes: ¿hay URL **guardada** y secreto generado? El botón "Enviar evento de prueba" lo confirma al instante |
| Llega pero la firma no cuadra | n8n está re-serializando el JSON; firma sobre el cuerpo crudo |
| Llegan duplicados | Usa `X-Llama-Delivery` para descartar repetidos (es el mismo en los reintentos) |
| `401` en la API | Token revocado o mal copiado; el valor se muestra solo al crearlo |
| Los envíos quedan en `pendiente` | El cron del servidor (`schedule:run`) debe estar activo; se ve en Ajustes → Últimos envíos |
