<?php
$servername = getenv('TWO_STEP_DB_HOST') ?: 'localhost';
$username = getenv('TWO_STEP_DB_USER');
$password = getenv('TWO_STEP_DB_PASSWORD');
$dbname = getenv('TWO_STEP_DB_NAME');

$missingSettings = [];
foreach ([
  'TWO_STEP_DB_USER' => $username,
  'TWO_STEP_DB_PASSWORD' => $password,
  'TWO_STEP_DB_NAME' => $dbname,
] as $setting => $value) {
  if ($value === false || $value === '') {
    $missingSettings[] = $setting;
  }
}

if ($missingSettings !== []) {
  throw new RuntimeException(
    'Missing required database environment variable(s): ' . implode(', ', $missingSettings)
  );
}

$conn = mysqli_connect($servername, $username, $password, $dbname);
if (!$conn) {
  throw new RuntimeException('Database connection failed: ' . mysqli_connect_error());
}

mysqli_set_charset($conn, 'utf8mb4');
?>