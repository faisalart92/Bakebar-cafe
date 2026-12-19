<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function respond(int $status, array $data): void {
  http_response_code($status);
  echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') respond(405, ['success'=>false,'message'=>'Method not allowed.']);
$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) respond(400, ['success'=>false,'message'=>'Invalid order data.']);
$name = trim((string)($input['customerName'] ?? ''));
$phone = trim((string)($input['customerPhone'] ?? ''));
$address = trim((string)($input['customerAddress'] ?? ''));
$note = trim((string)($input['customerNote'] ?? ''));
$itemsInput = $input['items'] ?? [];
if ($name === '' || mb_strlen($name) > 70 || $phone === '' || mb_strlen($phone) > 20 || $address === '' || mb_strlen($address) > 220 || mb_strlen($note) > 250) {
  respond(422, ['success'=>false,'message'=>'Please check your name, phone number and address.']);
}
if (!is_array($itemsInput) || count($itemsInput) < 1 || count($itemsInput) > 40) respond(422, ['success'=>false,'message'=>'Your cart is empty or contains too many items.']);
try {
  $pdo = db();
  $pdo->exec("CREATE TABLE IF NOT EXISTS customer_orders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_code VARCHAR(20) NOT NULL UNIQUE,
    customer_name VARCHAR(70) NOT NULL,
    customer_phone VARCHAR(20) NOT NULL,
    customer_address VARCHAR(220) NOT NULL,
    customer_note VARCHAR(250) DEFAULT NULL,
    items_json LONGTEXT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('Pending','Preparing','Ready') NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_order_phone (customer_phone),
    INDEX idx_order_status_created (status, created_at)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $ids = [];
  foreach ($itemsInput as $row) {
    $id = (int)($row['product_id'] ?? 0);
    if ($id > 0) $ids[$id] = true;
  }
  if (!$ids) respond(422, ['success'=>false,'message'=>'No valid products were found in your cart.']);
  $marks = implode(',', array_fill(0, count($ids), '?'));
  $stmt = $pdo->prepare("SELECT id,name,category,price,unit,image FROM products WHERE active=1 AND id IN ($marks)");
  $stmt->execute(array_keys($ids));
  $products = [];
  foreach ($stmt->fetchAll() as $p) $products[(int)$p['id']] = $p;
  $snapshot = [];
  $total = 0.0;
  foreach ($itemsInput as $row) {
    $id = (int)($row['product_id'] ?? 0);
    $qty = (float)($row['quantity'] ?? 0);
    if (!isset($products[$id]) || !is_finite($qty) || $qty <= 0 || $qty > 100) continue;
    $p = $products[$id];
    $unit = $p['unit'] ?? 'per_piece';
    if ($unit === 'per_kg') $qty = round($qty * 4) / 4;
    else $qty = (float)(int)round($qty);
    if ($qty <= 0) continue;
    $price = (float)$p['price'];
    $subtotal = round($price * $qty, 2);
    $total += $subtotal;
    $snapshot[] = [
      'product_id'=>(int)$p['id'],
      'name'=>$p['name'],
      'category'=>$p['category'],
      'quantity'=>$qty,
      'unit'=>$unit,
      'price'=>$price,
      'subtotal'=>$subtotal,
      'image'=>$p['image'] ?? ''
    ];
  }
  if (!$snapshot) respond(422, ['success'=>false,'message'=>'The selected products are no longer available. Please refresh your menu.']);
  $code = 'BB-' . strtoupper(bin2hex(random_bytes(4)));
  $insert = $pdo->prepare("INSERT INTO customer_orders(order_code,customer_name,customer_phone,customer_address,customer_note,items_json,total_amount,status) VALUES(?,?,?,?,?,?,?,'Pending')");
  $insert->execute([$code,$name,$phone,$address,$note,json_encode($snapshot,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),$total]);
  respond(200, ['success'=>true,'order_code'=>$code,'status'=>'Pending','total'=>round($total,2),'items'=>$snapshot]);
} catch (Throwable $e) {
  error_log('Bakebar order save failed: '.$e->getMessage());
  respond(500, ['success'=>false,'message'=>'We could not save your order right now. Please try WhatsApp again.']);
}
