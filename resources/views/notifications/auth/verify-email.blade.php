@component('mail::message')
# Confirma o teu endereço de email

Olá, {{ $name }}.

Usa o botão para confirmares o endereço da tua conta.

@component('mail::button', ['url' => $url])
Confirmar endereço de email
@endcomponent

Obrigado,<br>
Laudi Maison
@endcomponent
