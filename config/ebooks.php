<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Binários de processamento de PDF
    |--------------------------------------------------------------------------
    |
    | O ambiente local usa os binários do sistema. Em testes ou num host sem
    | PATH configurado, podem ser apontados para caminhos absolutos.
    |
    */

    'qpdf_binary' => env('QPDF_BINARY', 'qpdf'),

    'pdfinfo_binary' => env('PDFINFO_BINARY', 'pdfinfo'),

    /*
    |--------------------------------------------------------------------------
    | Limites de upload no painel
    |--------------------------------------------------------------------------
    |
    | Valores em quilobytes, porque é a unidade usada pelo FileUpload do
    | Filament. Os limites por omissão são 5 MB para a capa e 100 MB para
    | o PDF original.
    |
    */

    'cover_max_kb' => (int) env('EBOOK_COVER_MAX_KB', 5120),

    'pdf_max_kb' => (int) env('EBOOK_PDF_MAX_KB', 102400),

];
