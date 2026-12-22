<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Regras de leitura
    |--------------------------------------------------------------------------
    |
    | Valores por omissão do PLANO 3.6. A #107 passa a permitir editá-los no
    | painel; esta configuração mantém o fallback e os testes previsíveis.
    |
    */

    'pages_per_day' => (int) env('READING_PAGES_PER_DAY', 5),

    'seconds_per_page' => (int) env('READING_SECONDS_PER_PAGE', 5),

    'weekly_grace_enabled' => (bool) env('READING_WEEKLY_GRACE_ENABLED', true),

    'show_grace' => (bool) env('READING_SHOW_GRACE', true),

];
