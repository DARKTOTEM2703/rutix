<x-plantilla :titulo="$envio->numero_rastreo">
    <div class="rejilla">
        <section class="tarjeta"><h2>{{ $envio->estado->etiqueta() }}</h2>
            <dl>
                <dt>Contacto</dt><dd>{{ $envio->contacto_nombre }}<br>{{ $envio->contacto_telefono }}</dd>
                <dt>Origen</dt><dd>{{ $envio->origen }}</dd>
                <dt>Destino</dt><dd>{{ $envio->destino }}</dd>
                <dt>Paquete</dt><dd>{{ $envio->tipo_paquete->etiqueta() }}, {{ $envio->peso_kg }} kg</dd>
                <dt>Repartidor</dt><dd>{{ $envio->repartidor?->name ?? 'Sin asignar' }}</dd>
                <dt>Costo</dt><dd>{{ $envio->costoFormateado() }} · {{ $envio->estado_pago->value }}</dd>
            </dl>
            @if($envio->imagen)<p><img class="paquete" src="{{ route('envios.imagen', $envio) }}" alt="Foto del paquete"></p>@endif
            @if($envio->estado_pago === App\Enums\EstadoPago::Pendiente && $envio->estado !== App\Enums\EstadoEnvio::Cancelado)
                @can('pagar', $envio)
                    <form method="post" action="{{ route('envios.pagar', $envio) }}">@csrf<p><button type="submit">Pagar {{ $envio->costoFormateado() }}</button></p></form>
                @endcan
            @endif
        </section>
        <div>
            @if($repartidores->isNotEmpty())
                <form class="tarjeta" method="post" action="{{ route('envios.asignar', $envio) }}">@csrf
                    <x-campo nombre="repartidor_id" etiqueta="Repartidor" required>
                        @foreach($repartidores as $r)<option value="{{ $r->id }}" @selected($r->id === $envio->repartidor_id)>{{ $r->name }}</option>@endforeach
                    </x-campo>
                    <button type="submit">Asignar repartidor</button>
                </form>
            @endif
            @if($destinos)
                <form class="tarjeta" method="post" action="{{ route('envios.estado', $envio) }}">@csrf
                    <x-campo nombre="estado" etiqueta="Nuevo estado" required>
                        @foreach($destinos as $d)<option value="{{ $d->value }}">{{ $d->etiqueta() }}</option>@endforeach
                    </x-campo>
                    <x-campo nombre="nota" etiqueta="Nota" maxlength="500" />
                    <button type="submit">Actualizar estado</button>
                </form>
            @endif
            @if($envio->estado === App\Enums\EstadoEnvio::EnRuta)
                @can('entregar', $envio)
                    <form class="tarjeta" method="post" action="{{ route('envios.entregar', $envio) }}">@csrf
                        <x-campo nombre="pin" etiqueta="PIN del destinatario (6 dígitos)" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="off" required />
                        <button type="submit">Confirmar entrega</button>
                    </form>
                @endcan
            @endif
            <section class="tarjeta"><h2>Historial</h2>
                <ol class="historial">
                    @foreach($envio->eventos as $ev)
                        <li><strong>{{ $ev->estado->etiqueta() }}</strong> <span class="tenue">{{ $ev->created_at->timezone('America/Mexico_City')->format('d/m/Y H:i') }}@if($ev->usuario) · {{ $ev->usuario->name }}@endif</span>@if($ev->nota)<br>{{ $ev->nota }}@endif</li>
                    @endforeach
                </ol>
            </section>
        </div>
    </div>
</x-plantilla>
