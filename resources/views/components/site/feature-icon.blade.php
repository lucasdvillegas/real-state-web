@props(['icon' => null])

@php
    // El ícono se guarda en property_features.icon_code con una clave de
    // config/feature-icons.php. Si no hay ícono o no es válido, mostramos
    // el ícono genérico "circle-dot".
    $name = $icon && array_key_exists($icon, config('feature-icons'))
        ? $icon
        : 'circle-dot';
@endphp

<x-dynamic-component :component="'lucide-'.$name" {{ $attributes }} />
