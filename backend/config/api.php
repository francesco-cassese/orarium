<?php

declare(strict_types=1);

return [

    // Con true l'API risponde solo alle letture (GET e HEAD): ogni altra richiesta riceve 405.
    'read_only' => env('API_READ_ONLY', false),

];
