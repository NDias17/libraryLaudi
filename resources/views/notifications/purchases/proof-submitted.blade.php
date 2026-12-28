@component('mail::message')
# Novo comprovativo para revisão

Olá, {{ $name }}.

Há um comprovativo por rever para o Ebook **{{ $ebookTitle }}**.

**Código de referência:** {{ $referenceCode }}

@component('mail::button', ['url' => $url])
Rever compra
@endcomponent

Obrigado,<br>
Laudi Maison
@endcomponent
