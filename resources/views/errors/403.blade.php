@php
    $routeEbook = request()->route('ebook');
    $accessEbook = $routeEbook instanceof \App\Models\Ebook ? $routeEbook : null;

    if ($accessEbook === null && is_string($routeEbook) && $routeEbook !== '') {
        $accessEbook = \App\Models\Ebook::query()->where('slug', $routeEbook)->first();
    }

    $isBookAccess = $accessEbook !== null && request()->routeIs('leitor.*');
@endphp

@if ($isBookAccess)
    @php
        $hasPreview = $accessEbook->preview_pages > 0;
        $bookActions = [
            [
                'url' => route('biblioteca.show', $accessEbook),
                'label' => 'Comprar',
                'variant' => 'primary',
                'icon' => 'bag',
            ],
        ];

        if ($hasPreview) {
            $bookActions[] = [
                'url' => route('leitor.show', [$accessEbook, 1]),
                'label' => 'Ler degustação',
                'variant' => 'secondary',
                'icon' => 'eye',
            ];
        }
    @endphp
    @include('errors.partials.state', [
        'code' => '403',
        'icon' => 'book',
        'title' => 'Ainda não tens este livro',
        'message' => $hasPreview
            ? 'Podes ler a degustação ou comprar o livro.'
            : 'Podes comprar o livro.',
        'actions' => $bookActions,
    ])
@else
    @include('errors.partials.state', [
        'code' => '403',
        'icon' => 'lock',
        'title' => 'Não tens acesso a esta página',
        'message' => 'Entra com outra conta ou volta ao início.',
        'actions' => [
            [
                'url' => route('home'),
                'label' => 'Ir para o início',
                'variant' => 'primary',
                'icon' => 'home',
            ],
        ],
    ])
@endif
