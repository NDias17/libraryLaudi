@component('mail::message')
# Compra criada

Olá, {{ $name }}!

Recebemos a tua compra do Ebook **{{ $ebookTitle }}**.

**Código de referência:** {{ $referenceCode }}

{{ $instructions }}

Depois de pagares, anexa o comprovativo na página da compra.

@component('mail::button', ['url' => $url])
Ver a compra
@endcomponent

Obrigado,<br>
{{ config('app.name') }}
@endcomponent
