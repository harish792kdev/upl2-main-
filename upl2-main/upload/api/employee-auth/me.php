<?php
require __DIR__ . '/../includes/employee_auth.php';

require_method(['GET']);

$employee = require_employee_auth();
json_response($employee);

