@props(['name', 'size' => 20])

<img src="{{ asset('vendor/Iconly/Line/' . rawurlencode($name) . '.svg') }}" alt="" width="{{ $size }}" height="{{ $size }}" {{ $attributes->merge(['class' => 'portal-icon']) }}>
