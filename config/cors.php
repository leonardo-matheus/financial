<?php

return [
    'paths' => ['api/pluggy-bridge/*'],

    'allowed_methods' => ['POST', 'OPTIONS'],

    'allowed_origins' => [],

    'allowed_origins_patterns' => ['#^chrome-extension://.*#'],

    'allowed_headers' => ['Content-Type', 'X-Pluggy-Bridge-Secret'],

    'exposed_headers' => [],

    'max_age' => 3600,

    'supports_credentials' => false,
];
