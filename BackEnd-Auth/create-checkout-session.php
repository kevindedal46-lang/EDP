<?php

http_response_code(410);
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'ok' => false,
    'message' => 'This checkout endpoint has been replaced. Start checkout from the cart page.',
]);
