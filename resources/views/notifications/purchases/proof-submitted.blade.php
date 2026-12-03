@component('mail::message')
# Novo comprovativo para revisão

A compra **{{ $referenceCode }}** do Ebook **{{ $ebookTitle }}** tem um comprovativo novo.

O ficheiro fica no painel, em armazenamento privado.

@component('mail::button', ['url' => $url])
Rever compra
@endcomponent

{{ config('app.name') }}
@endcomponent
