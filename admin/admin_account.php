<?php
require_once __DIR__ . '/../config/authorization.php';
require_role(1);
header('Location: /two-step/customer/account.php');
exit;
