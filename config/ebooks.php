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

];
