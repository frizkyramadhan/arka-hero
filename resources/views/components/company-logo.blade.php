@props([
    'document' => null,
    'fallback' => 'assets/dist/img/logo.png',
])
@php
    $adikaraLogo = \App\Support\CompanyBrand::isAdikara(\App\Support\CompanyBrand::from($document));
    $attrs = $adikaraLogo
        ? $attributes->except('style')->merge(['style' => 'height: auto; width: auto; max-width: 302px; max-height: 48px; object-fit: contain;'])
        : $attributes;
@endphp
<img src="{{ \App\Support\CompanyBrand::logoUrl($document, $fallback) }}"
    alt="{{ \App\Support\CompanyBrand::logoAlt($document) }}"
    {{ $attrs }}>
