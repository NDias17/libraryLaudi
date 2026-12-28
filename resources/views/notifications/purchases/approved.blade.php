@component('mail::message')
# Compra aprovada

Olá, {{ $name }}.

A compra de **{{ $ebookTitle }}** foi aprovada.

Já podes ler o livro.

@component('mail::button', ['url' => $url])
Ver a compra
@endcomponent

Obrigado,<br>
Laudi Maison
@endcomponent
