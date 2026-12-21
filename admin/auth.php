<?php
require_once __DIR__ . '/session.php';
if (empty($_SESSION['admin_id'])) {
  header('Location: login.php');
  exit;
}

if (empty($_SESSION['admin_csrf'])) {
  $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
}
function admin_csrf_token(): string {
  return (string)$_SESSION['admin_csrf'];
}
function admin_csrf_valid(): bool {
  return isset($_POST['csrf']) && is_string($_POST['csrf'])
    && hash_equals(admin_csrf_token(), $_POST['csrf']);
}
