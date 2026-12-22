<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Uploads temporários
    |--------------------------------------------------------------------------
    |
    | O default do Livewire é 12 MB, o que impediria o PDF de 100 MB de
    | chegar à validação do Filament. O limite máximo segue a configuração
    | do Ebook para que os dois níveis não divirjam.
    |
    */

    'temporary_file_upload' => [
        'rules' => ['required', 'file', 'max:'.(int) env('EBOOK_PDF_MAX_KB', 102400)],
    ],

];
