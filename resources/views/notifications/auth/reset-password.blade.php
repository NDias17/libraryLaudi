@component('mail::message')
# Define uma nova palavra-passe

Olá, {{ $name }}.

Recebemos um pedido para redefinir a tua palavra-passe.

Se não foste tu, ignora este email.

@component('mail::button', ['url' => $url])
Definir palavra-passe
@endcomponent

Obrigado,<br>
Laudi Maison
@endcomponent
