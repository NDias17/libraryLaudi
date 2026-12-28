@component('mail::message')
# Tens um novo cupão Laudi Maison

Olá, {{ $name }}.

**{{ $percentage }}%** no Ebook **{{ $ebookTitle }}**, válido até {{ $validUntil }}.

@component('mail::button', ['url' => $url])
Ver os meus cupões
@endcomponent

Obrigado,<br>
Laudi Maison
@endcomponent
