@component('mail::message')
# Compra rejeitada

Olá, {{ $name }}!

A tua compra do Ebook **{{ $ebookTitle }}** foi rejeitada.

**Código de referência:** {{ $referenceCode }}

**Motivo:** {{ $reason }}

Podes submeter um novo comprovativo sem criar outra compra — o código mantém-se.

@component('mail::button', ['url' => $url])
Ver a compra
@endcomponent

{{ config('app.name') }}
@endcomponent
