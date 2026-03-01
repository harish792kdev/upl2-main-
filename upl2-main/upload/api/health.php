<?php
require __DIR__ . '/includes/common.php';

require_method(['GET']);
json_response([
    'status' => 'ok',
    'time' => gmdate('c'),
]);

