@include('errors.partials.state', [
    'code' => '404',
    'icon' => 'search',
    'title' => 'Não encontrámos esta página',
    'message' => 'A ligação pode estar errada ou a página já não existe.',
    'actions' => [
        [
            'url' => route('biblioteca.index'),
            'label' => 'Explorar biblioteca',
            'variant' => 'primary',
            'icon' => 'book',
        ],
        [
            'url' => route('home'),
            'label' => 'Ir para o início',
            'variant' => 'secondary',
            'icon' => 'home',
        ],
    ],
])
