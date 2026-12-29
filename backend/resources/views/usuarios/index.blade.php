<x-plantilla titulo="Cuentas">
    <div class="tabla" tabindex="0" role="region" aria-labelledby="t-cuentas"><table>
        <caption id="t-cuentas">{{ $usuarios->total() }} clientes y repartidores</caption>
        <thead><tr><th scope="col">Nombre</th><th scope="col">Correo</th><th scope="col">Rol</th><th scope="col">Estado</th><th scope="col">Acción</th></tr></thead>
        <tbody>
        @foreach($usuarios as $u)
            @php $activo = $u->estado === App\Enums\EstadoCuenta::Activo && (! $u->repartidor || $u->repartidor->estado === App\Enums\EstadoCuenta::Activo); @endphp
            <tr>
                <th scope="row">{{ $u->name }}</th>
                <td data-t="Correo">{{ $u->email }}</td>
                <td data-t="Rol">{{ $u->rol_id->etiqueta() }}</td>
                <td data-t="Estado">{{ $activo ? 'Activo' : ucfirst(($u->repartidor->estado ?? $u->estado)->value) }}</td>
                <td data-t="Acción"><form method="post" action="{{ route('usuarios.estado', $u) }}">@csrf
                    <input type="hidden" name="estado" value="{{ $activo ? 'suspendido' : 'activo' }}">
                    <button class="secundario" type="submit" aria-label="{{ $activo ? 'Suspender' : 'Activar' }} a {{ $u->name }}">{{ $activo ? 'Suspender' : 'Activar' }}</button>
                </form></td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    <nav class="paginas" aria-label="Páginas">
        @if($usuarios->previousPageUrl())<a href="{{ $usuarios->previousPageUrl() }}">Anterior</a>@endif
        <span>Página {{ $usuarios->currentPage() }} de {{ $usuarios->lastPage() }}</span>
        @if($usuarios->nextPageUrl())<a href="{{ $usuarios->nextPageUrl() }}">Siguiente</a>@endif
    </nav>
</x-plantilla>
