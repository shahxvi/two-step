<?php
require_once __DIR__ . '/../config/authorization.php';
require_role(2);
header('Location: /two-step/customer/account.php');
exit;
