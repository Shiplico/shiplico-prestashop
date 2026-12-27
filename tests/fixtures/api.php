<?php

/**
 * Answers in place of Shiplico: php -S localhost:8123 api.php. The tests write the modes in a file.
 */
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$body = json_decode(file_get_contents('php://input'), true);
header('Content-Type: application/ld+json');

if ('Bearer test-key' !== ($_SERVER['HTTP_AUTHORIZATION'] ?? '')) {
    http_response_code(401);
    echo json_encode(['detail' => 'The API key is unknown.']);
} elseif ('/delivery-modes' === $path) {
    echo json_encode(['member' => json_decode(file_get_contents('/tmp/shiplico-modes.json'), true)]);
} elseif ('POST' === $_SERVER['REQUEST_METHOD']) {
    file_put_contents('/tmp/shiplico-webhook.json', json_encode($body));
    echo json_encode(['id' => 'endpoint', 'secret' => 'whsec_MfKQ9r8GKYqrTwjUPD8ILPZIo2LaLaSw'] + $body);
} else {
    http_response_code(204);
}
