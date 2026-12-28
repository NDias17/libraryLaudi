@component('mail::message')
# Compra rejeitada

Olá, {{ $name }}.

A compra de **{{ $ebookTitle }}** não foi aprovada.

**Motivo:** {{ $reason }}

Podes submeter um novo comprovativo sem criar outra compra.

@component('mail::button', ['url' => $url])
Ver a compra
@endcomponent

Obrigado,<br>
Laudi Maison
@endcomponent
