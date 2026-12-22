@include('errors.partials.state', [
    'code' => '403',
    'title' => 'Acesso não autorizado',
    'message' => 'Não tem acesso a esta compra ou comprovativo. Regresse à biblioteca para continuar.',
    'actionUrl' => route('biblioteca.index'),
    'actionLabel' => 'Voltar à biblioteca',
])
