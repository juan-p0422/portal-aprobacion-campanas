<?php

return [
    'password' => env('DEMO_PASSWORD'),
    'embedded' => (bool) env('DEMO_EMBEDDED_DATABASE', false),
    'agency_password' => env('DEMO_AGENCY_PASSWORD'),
    'aurora_password' => env('DEMO_AURORA_PASSWORD'),
    'nube_password' => env('DEMO_NUBE_PASSWORD'),
];
