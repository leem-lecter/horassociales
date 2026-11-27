{{-- Plantilla propia del módulo. Se usa cuando config('horas-sociales.layout') es null. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titulo', 'Horas sociales') · ITCA-FEPADE</title>
    {{-- Solo para esta plantilla: con la del profesor, el cuerpo de la página lo controla su aplicación. --}}
    <style>html,body{margin:0;background:#ffffff}</style>
</head>
<body>
    @yield(config('horas-sociales.seccion', 'content'))
</body>
</html>
