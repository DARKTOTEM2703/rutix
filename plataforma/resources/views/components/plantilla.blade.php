@props(['titulo'])
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>{{ $titulo }} · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="barra"><div>
    <a class="logo" href="{{ route('inicio') }}"><img src="{{ asset('logo.png') }}" alt="{{ config('app.name') }}"></a>
    @auth
        <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>Panel</a>
        <a href="{{ route('envios.index') }}" @if(request()->routeIs('envios.index')) aria-current="page" @endif>Envíos</a>
        @can('envios.crear')<a href="{{ route('envios.create') }}" @if(request()->routeIs('envios.create')) aria-current="page" @endif>Nuevo envío</a>@endcan
        @if(auth()->user()->can('clientes.ver') || auth()->user()->can('repartidores.ver'))
            <a href="{{ route('usuarios.index') }}" @if(request()->routeIs('usuarios.*')) aria-current="page" @endif>Cuentas</a>
        @endif
        <form method="post" action="{{ route('logout') }}">@csrf<button class="secundario" type="submit">Salir</button></form>
    @else
        <a href="{{ route('login') }}">Entrar</a>
        <a href="{{ route('registro') }}">Crear cuenta</a>
    @endauth
</div></header>
<main>
    <h1>{{ $titulo }}</h1>
    @if(session('ok'))<p class="tarjeta aviso" role="status">{{ session('ok') }}</p>@endif
    @error('operacion')<p class="tarjeta aviso error" role="alert">{{ $message }}</p>@enderror
    {{ $slot }}
</main>
</body>
</html>
