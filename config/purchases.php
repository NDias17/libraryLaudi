<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Comprovativos de compra
    |--------------------------------------------------------------------------
    |
    | O comprovativo é guardado no disco privado `proofs`. O limite é em
    | quilobytes e o tipo é validado pelo conteúdo, não pela extensão.
    |
    */

    'proof_max_kb' => (int) env('PURCHASE_PROOF_MAX_KB', 10240),

    'proof_mime_types' => [
        'application/pdf',
        'image/jpeg',
        'image/jpg',
        'image/png',
    ],

];
