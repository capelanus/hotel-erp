<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Insertar Cliente</title>
  <link rel="stylesheet" href="{{ asset('css/formulario.css') }}">
</head>
<body>
  <div class="container">
    <h1>Insertar Cliente</h1>

    @if(session('success'))
      <p class="success">{{ session('success') }}</p>
    @endif

    <form method="POST" action="{{ route('cliente.guardar') }}">
      @csrf
      <label for="dni">DNI:</label>
      <input type="text" name="dni" id="dni" required>

      <label for="nombre">Nombre:</label>
      <input type="text" name="nombre" id="nombre" required>

      <label for="pais_origen">País de Origen:</label>
      <input type="text" name="pais_origen" id="pais_origen" required>

      <label for="numero_habitacion">Número de Habitación:</label>
      <input type="text" name="numero_habitacion" id="numero_habitacion">

      <button type="submit">Guardar</button>
    </form>

    <a href="{{ url('/dashboard') }}" class="volver">← Volver al Dashboard</a>
  </div>
</body>
</html>
