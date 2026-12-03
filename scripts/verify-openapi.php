<?php

$configured = getenv('SC_EXTERNAL_OPENAPI');
$path = $configured !== false && $configured !== ''
    ? $configured
    : dirname(__DIR__, 2) . '/modern-simply-connect-api/contracts/openapi/v1/external-api.json';

if (!is_file($path)) {
    fwrite(STDOUT, "Canonical External API contract is unavailable; set SC_EXTERNAL_OPENAPI to enable the cross-repository check.\n");
    exit(0);
}

$document = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
$required = [
    'get /api/external/v1/endpoints',
    'post /api/external/v1/messages',
    'get /api/external/v1/messages/{messageId}',
];

foreach ($required as $operation) {
    [$method, $route] = explode(' ', $operation, 2);
    if (!isset($document['paths'][$route][$method])) {
        fwrite(STDERR, "Missing required External API operation: {$operation}\n");
        exit(1);
    }
}

echo "Canonical External API operations verified.\n";
