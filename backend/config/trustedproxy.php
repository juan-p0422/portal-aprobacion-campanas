<?php

return [
    // Laravel lee esta clave desde su middleware TrustProxies, al procesar la petición.
    'proxies' => env('TRUSTED_PROXIES', []),
];
