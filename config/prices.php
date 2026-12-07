<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Tipo de cambio EUR -> USD
    |--------------------------------------------------------------------------
    |
    | Dólares que vale 1 euro. El 1.10 es un valor de ejemplo, no una cotización
    | real: se puede cambiar con la variable EUR_TO_USD_RATE del archivo .env.
    |
    */

    'eur_to_usd' => (float) env('EUR_TO_USD_RATE', 1.10),

];
