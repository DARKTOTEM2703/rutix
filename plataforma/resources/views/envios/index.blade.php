<x-plantilla titulo="Envíos">
    <search><form class="tarjeta acciones" method="get">
        <div class="campo"><label for="buscar">Rastreo o contacto</label><input id="buscar" type="search" name="buscar" value="{{ request('buscar') }}" maxlength="50"></div>
        <div class="campo"><label for="estado">Estado</label><select id="estado" name="estado"><option value="">Todos</option>
            @foreach($estados as $e)<option value="{{ $e->value }}" @selected(request('estado') === $e->value)>{{ $e->etiqueta() }}</option>@endforeach
        </select></div>
        <button type="submit">Filtrar</button>
    </form></search>
    <div class="tabla" tabindex="0" role="region" aria-labelledby="t-envios"><table>
        <caption id="t-envios">{{ $envios->total() }} envíos</caption>
        <thead><tr><th scope="col">Rastreo</th><th scope="col">Contacto</th><th scope="col">Estado</th><th scope="col">Pago</th><th scope="col">Repartidor</th><th scope="col">Costo</th></tr></thead>
        <tbody>
        @foreach($envios as $envio)
            <tr>
                <th scope="row"><a href="{{ route('envios.show', $envio) }}">{{ $envio->numero_rastreo }}</a></th>
                <td data-t="Contacto">{{ $envio->contacto_nombre }}</td>
                <td data-t="Estado">{{ $envio->estado->etiqueta() }}@if($envio->urgente) · Urgente @endif</td>
                <td data-t="Pago">{{ ucfirst($envio->estado_pago->value) }}</td>
                <td data-t="Repartidor">{{ $envio->repartidor?->name ?? 'Sin asignar' }}</td>
                <td data-t="Costo">{{ $envio->costoFormateado() }}</td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    <nav class="paginas" aria-label="Páginas">
        @if($envios->previousPageUrl())<a href="{{ $envios->previousPageUrl() }}" rel="prev">Anterior</a>@endif
        <span>Página {{ $envios->currentPage() }} de {{ $envios->lastPage() }}</span>
        @if($envios->nextPageUrl())<a href="{{ $envios->nextPageUrl() }}" rel="next">Siguiente</a>@endif
    </nav>
</x-plantilla>
