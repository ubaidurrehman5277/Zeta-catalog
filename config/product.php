<?php

return [
    'cache_ttl' => env('PRODUCT_CACHE_TTL', 300), // 5 minutes
    'per_page_options' => [10, 25, 50, 100],
    'default_per_page' => 10,
    'batch_size' => 1000, // For chunked operations
];
