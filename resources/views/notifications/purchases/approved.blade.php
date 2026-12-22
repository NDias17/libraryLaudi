@component('mail::message')
# Compra aprovada

Olá, {{ $name }}!

A tua compra do Ebook **{{ $ebookTitle }}** foi aprovada. Já podes ler o livro na tua biblioteca.

**Código de referência:** {{ $referenceCode }}

@component('mail::button', ['url' => $url])
Ver a compra
@endcomponent

Obrigado,<br>
{{ config('app.name') }}
@endcomponent
