<x-plantilla titulo="Rastrea tu envío">
    <search><form class="tarjeta" method="get" action="{{ route('rastreo') }}">
        <div class="acciones">
            <div class="campo">
                <label for="numero">Número de rastreo</label>
                <input id="numero" name="numero" value="{{ $numero ?? '' }}" maxlength="20" autocapitalize="characters" autocomplete="off" spellcheck="false" required>
            </div>
            <button type="submit">Rastrear</button>
        </div>
    </form></search>
    @isset($numero)
        <section class="tarjeta" aria-live="polite">
            @if($envio)
                <h2>{{ $envio->numero_rastreo }}: {{ $envio->estado->etiqueta() }}</h2>
                <ol class="historial">
                    @foreach($envio->eventos as $evento)
                        <li>{{ $evento->estado->etiqueta() }} <span class="tenue">{{ $evento->created_at->timezone('America/Mexico_City')->format('d/m/Y H:i') }}</span></li>
                    @endforeach
                </ol>
            @else
                <p>No encontramos ese número. Revisa que esté completo.</p>
            @endif
        </section>
    @endisset
</x-plantilla>
