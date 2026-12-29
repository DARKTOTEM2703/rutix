<x-plantilla titulo="Crear cuenta">
    <form class="tarjeta angosta" method="post" action="{{ route('registro') }}">
        @csrf
        <x-campo nombre="name" etiqueta="Nombre completo" autocomplete="name" maxlength="100" required />
        <x-campo nombre="email" etiqueta="Correo" tipo="email" autocomplete="username" autocapitalize="none" spellcheck="false" required />
        <x-campo nombre="password" etiqueta="Contraseña" tipo="password" autocomplete="new-password" minlength="10" ayuda="Al menos 10 caracteres, con letras y números." required />
        <x-campo nombre="password_confirmation" etiqueta="Repite la contraseña" tipo="password" autocomplete="new-password" required />
        <button type="submit">Crear cuenta</button>
    </form>
</x-plantilla>
