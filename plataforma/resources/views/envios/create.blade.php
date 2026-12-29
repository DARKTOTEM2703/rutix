<x-plantilla titulo="Nuevo envío">
    @if(session('cotizacion'))<p class="tarjeta aviso" role="status">Costo estimado: <strong>{{ session('cotizacion') }}</strong>. Si adjuntaste una foto, vuelve a elegirla.</p>@endif
    <form method="post" action="{{ route('envios.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="rejilla">
            <fieldset class="tarjeta"><legend>Contacto y ruta</legend>
                <x-campo nombre="contacto_nombre" etiqueta="Nombre" autocomplete="name" required />
                <x-campo nombre="contacto_email" etiqueta="Correo (recibirá el PIN de entrega)" tipo="email" autocomplete="email" required />
                <x-campo nombre="contacto_telefono" etiqueta="Teléfono" tipo="tel" autocomplete="tel" required />
                <x-campo nombre="origen" etiqueta="Dirección de origen" area maxlength="500" ayuda="Calle, número, colonia, C.P., ciudad y estado." required />
                <x-campo nombre="destino" etiqueta="Dirección de destino" area maxlength="500" ayuda="Calle, número, colonia, C.P., ciudad y estado." required />
            </fieldset>
            <fieldset class="tarjeta"><legend>Paquete</legend>
                <x-campo nombre="tipo_paquete" etiqueta="Tipo" required>
                    <option value="">Elige una opción</option>
                    @foreach($tipos as $t)<option value="{{ $t->value }}" @selected(old('tipo_paquete') === $t->value)>{{ $t->etiqueta() }}</option>@endforeach
                </x-campo>
                <x-campo nombre="peso_kg" etiqueta="Peso (kg)" tipo="number" min="0.1" step="0.1" required />
                <x-campo nombre="valor_declarado" etiqueta="Valor declarado (MXN)" tipo="number" min="0" step="0.01" required />
                <x-campo nombre="descripcion" etiqueta="Contenido" area maxlength="1000" required />
                <x-campo nombre="fecha_entrega" etiqueta="Fecha de entrega deseada" tipo="date" />
                <x-campo nombre="notas" etiqueta="Notas" area maxlength="1000" />
                <x-campo nombre="imagen" etiqueta="Foto del paquete" tipo="file" accept="image/jpeg,image/png,image/webp" ayuda="JPG, PNG o WebP de hasta 2 MB." />
                <div class="campo-check"><input type="checkbox" id="asegurado" name="asegurado" value="1" @checked(old('asegurado'))><label for="asegurado">Asegurar (5% del valor declarado)</label></div>
                <div class="campo-check"><input type="checkbox" id="urgente" name="urgente" value="1" @checked(old('urgente'))><label for="urgente">Urgente (25% adicional)</label></div>
            </fieldset>
        </div>
        <div class="acciones">
            <button type="submit">Registrar envío</button>
            <button type="submit" class="secundario" formaction="{{ route('envios.cotizar') }}">Calcular costo</button>
        </div>
    </form>
</x-plantilla>
