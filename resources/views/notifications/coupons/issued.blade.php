@component('mail::message')
# Um benefício para a tua próxima leitura

Olá, {{ $name }}!

Foi emitido um cupão de **{{ $percentage }}%** para **{{ $ebookTitle }}**.

Podes utilizá-lo até **{{ $validUntil }}** (hora de Luanda).

@component('mail::button', ['url' => $url])
Ver os meus cupões
@endcomponent

A percentagem e a validade são as do teu cupão; consulta os detalhes na tua
carteira.

Obrigado,<br>
{{ config('app.name') }}
@endcomponent
