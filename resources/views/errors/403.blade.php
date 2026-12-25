@include('errors.partials.state', [
    'code' => '403',
    'title' => 'Acesso não autorizado',
    'message' => 'Não tens acesso a esta área. Regressa à biblioteca ou à tua conta para continuares.',
    'actionUrl' => route('biblioteca.index'),
    'actionLabel' => 'Voltar à biblioteca',
])
