<x-plantilla titulo="Panel">
    <div class="cifras">
        @if($ingresosMes !== null)
            <div class="tarjeta"><b>${{ number_format($ingresosMes / 100, 2) }}</b>Cobrado en línea este mes (MXN)</div>
        @endif
        @foreach($estados as $estado)
            <div class="tarjeta"><b>{{ $conteos[$estado->value] ?? 0 }}</b><a href="{{ route('envios.index', ['estado' => $estado->value]) }}">{{ $estado->etiqueta() }}</a></div>
        @endforeach
    </div>
</x-plantilla>
