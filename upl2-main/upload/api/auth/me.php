<?php
require __DIR__ . '/../includes/common.php';

require_method(['GET']);
$user = require_auth();
json_response($user);
