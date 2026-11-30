# Voucher de reserva

El archivo PDF que recepción le manda al huésped por WhatsApp cuando toma la
reserva. Lleva el código que el huésped dicta al llegar y los enlaces para
llegar al hostel.

## El código

Cada reserva nace con un código corto tipo `LL-4K7Q`, sin importar por dónde
entró (WhatsApp, teléfono, la web, Booking por iCal o la API). Se asigna en el
modelo `Reserva`, en el evento `creating`, porque las reservas nacen por varios
caminos y todas tienen que poder entregar un voucher.

El alfabeto evita los caracteres que se confunden al dictarlos o al leerlos de
una captura: no hay `O`, `I`, `L`, `S`, `B`, `Z`, ni `0`, `1`, `2`, `5`, `8`.

Es distinto de `token_confirmacion`, que es largo porque va en la URL pública
de la confirmación web y no puede ser adivinable. El código es para decirlo en
voz alta; el token es para la URL.

Recepción puede teclearlo como quiera: `LL-4K7Q`, `ll-4k7q`, `4K7Q` o
`LL 4k7q`. Lo que **no** hace el sistema es adivinar letras mal tecleadas: si
alguien escribe una `O` donde iba una `Q`, no encuentra nada y vuelve a
teclear. Es preferible a traerle la reserva de otro huésped.

## Cómo se usa

**Enviar el voucher.** En la ficha de la reserva, botón «Voucher PDF». Descarga
un archivo llamado `Reserva-LL-4K7Q-Nombre-Del-Huesped.pdf` listo para adjuntar
en WhatsApp. El código también sale en las plantillas de WhatsApp de
confirmación y de recordatorio, por si se prefiere mandar solo texto.

**Recibir al huésped.** En la pantalla de check-in, arriba del todo, hay un
campo «¿Trae código de reserva?». Se teclea el código y se trae la reserva
completa: nombre, documento, teléfono, noches, pax, fecha de salida, precio y
lo que queda por cobrar. Si la reserva ya se usó o se canceló, avisa en lugar
de dejar que el check-in choque contra la validación más adelante.

Si el huésped no trae el código no cambia nada: la reserva sigue apareciendo
sola al escribir su documento o su nombre, como antes.

**Buscar.** El buscador de `/reservas` también acepta el código. No lo confunde
con un documento ni con un teléfono: si lo tecleado son solo dígitos, no es un
código.

## Qué sale en el PDF

Código, datos del huésped, fechas de llegada y salida con las horas de check-in
y check-out, tipo de habitación, importe con lo adelantado y lo que queda por
pagar, dirección con botones de Google Maps y Waze, teléfono del hostel,
política de cancelación con la fecha límite real de esa reserva, y las normas
del hostel.

## Configuración

En `/ajustes`, bloque **Datos del hostel (voucher)**: dirección, referencia
para llegar, teléfono, enlaces de mapas y horas de check-in y check-out. Esa
dirección es la misma que usan las plantillas de WhatsApp, así que se corrige
en un solo sitio.

Para los mapas conviene pegar el enlace real: abrir el hostel en Google Maps,
usar «Compartir» y pegar ese enlace, que apunta al punto exacto. Si se deja
vacío, el voucher arma una búsqueda por dirección, que es lo que haría el
huésped a mano.

## Notas técnicas

El PDF se arma con dompdf (`barryvdh/laravel-dompdf`, ya instalado). Al editar
`resources/views/reservas/voucher.blade.php` hay que recordar que dompdf no
soporta flexbox ni grid (la maquetación va con tablas), solo usa las fuentes
embebidas DejaVu, y no dibuja emojis: salen como cuadrados. Los `<a href>` sí
quedan clicables en el PDF.

El voucher no usa `public/images/logo.svg`: ese archivo es un wordmark de
202×21 px que a tamaño de cabecera sale ilegible y pixelado. Se usa el nombre
tipográfico. Si en algún momento hay un logo en alta resolución, se puede
embeber en base64 y recuperar la imagen.
