@props(['nombre', 'etiqueta', 'tipo' => 'text', 'ayuda' => null, 'area' => false])
@php
    $desc = trim(($ayuda ? "$nombre-ayuda " : '').($errors->has($nombre) ? "$nombre-error" : ''));
    $atributos = $attributes->merge(array_filter(['id' => $nombre, 'name' => $nombre, 'aria-describedby' => $desc, 'aria-invalid' => $errors->has($nombre) ? 'true' : null]));
@endphp
<div class="campo">
    <label for="{{ $nombre }}">{{ $etiqueta }}@if($attributes->has('required')) <span aria-hidden="true">*</span>@endif</label>
    @if($area)
        <textarea rows="3" {{ $atributos }}>{{ old($nombre) }}</textarea>
    @elseif($slot->isNotEmpty())
        <select {{ $atributos }}>{{ $slot }}</select>
    @else
        <input type="{{ $tipo }}" @unless(in_array($tipo, ['password', 'file'])) value="{{ old($nombre) }}" @endunless {{ $atributos }}>
    @endif
    @if($ayuda)<span class="tenue" id="{{ $nombre }}-ayuda">{{ $ayuda }}</span>@endif
    @error($nombre)<span class="error" id="{{ $nombre }}-error">{{ $message }}</span>@enderror
</div>
