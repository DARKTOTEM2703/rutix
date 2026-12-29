<x-plantilla titulo="Entrar">
    <form class="tarjeta angosta" method="post" action="{{ route('login') }}">
        @csrf
        <x-campo nombre="email" etiqueta="Correo" tipo="email" autocomplete="username" autocapitalize="none" spellcheck="false" required />
        <x-campo nombre="password" etiqueta="Contraseña" tipo="password" autocomplete="current-password" required />
        <button type="submit">Entrar</button>
    </form>
</x-plantilla>
