<?php
// InfinityFree database settings are created by setup.php.
function db(): PDO {
  static $pdo = null;
  if ($pdo instanceof PDO) return $pdo;
  $file = __DIR__ . '/config.local.php';
  if (!is_file($file)) throw new RuntimeException('Please complete setup.php first.');
  require $file;
  $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false
  ]);
  return $pdo;
}
