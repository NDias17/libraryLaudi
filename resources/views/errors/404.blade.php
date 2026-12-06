@include('errors.partials.state', [
    'code' => '404',
    'title' => 'Página não encontrada',
    'message' => 'Não encontrámos o que procurava. Regresse à biblioteca para continuar.',
    'actionUrl' => route('biblioteca.index'),
    'actionLabel' => 'Voltar à biblioteca',
])
