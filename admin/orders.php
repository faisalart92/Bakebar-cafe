<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config.php';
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
$msg = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !admin_csrf_valid()) $error = 'Security check failed. Refresh and try again.';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_csrf_valid()) {
  $id = (int)($_POST['order_id'] ?? 0);
  $status = (string)($_POST['status'] ?? '');
  if ($id < 1 || !in_array($status, ['Pending','Preparing','Ready'], true)) $error = 'Invalid order status.';
  else {
    $st = $pdo->prepare('UPDATE customer_orders SET status=? WHERE id=?');
    $st->execute([$status,$id]);
    $msg = 'Order status updated.';
  }
}
$filter = (string)($_GET['status'] ?? '');
$allowed = ['Pending','Preparing','Ready'];
if (!in_array($filter, $allowed, true)) $filter = '';
$counts = ['Pending'=>0,'Preparing'=>0,'Ready'=>0];
foreach ($pdo->query('SELECT status,COUNT(*) AS total FROM customer_orders GROUP BY status')->fetchAll() as $r) $counts[$r['status']] = (int)$r['total'];
if ($filter !== '') {
  $st = $pdo->prepare('SELECT * FROM customer_orders WHERE status=? ORDER BY created_at DESC LIMIT 150');
  $st->execute([$filter]);
  $orders = $st->fetchAll();
} else {
  $orders = $pdo->query('SELECT * FROM customer_orders ORDER BY created_at DESC LIMIT 150')->fetchAll();
}
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function orderItems($json) { $v=json_decode((string)$json,true); return is_array($v)?$v:[]; }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Orders | Bakebar Admin</title>
<link rel="stylesheet" href="admin-pro.css?v=20261224"><link rel="stylesheet" href="../assets/style.css?v=20261213">
<style>
.orders-wrap{max-width:1180px;margin:auto;padding:24px 16px 50px}.orders-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}.orders-head h1{margin:0}.orders-head p{color:#88776e}.orders-nav{display:flex;gap:8px;flex-wrap:wrap;margin:18px 0}.orders-nav a{padding:9px 13px;border:1px solid #eadfd4;border-radius:9px;text-decoration:none;color:#493326;background:#fff;font-size:13px}.orders-nav a.active{background:#714633;color:#fff;border-color:#714633}.order-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin:18px 0}.order-stat{background:#fff;border:1px solid #eadfd4;border-radius:13px;padding:15px}.order-stat span{display:block;color:#88776e;font-size:12px}.order-stat strong{font-size:25px;display:block;margin-top:5px}.order-card{background:#fff;border:1px solid #eadfd4;border-radius:15px;padding:17px;margin:13px 0}.order-top{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;border-bottom:1px solid #f0e9e2;padding-bottom:12px}.order-top strong{font-size:15px}.order-top small{display:block;color:#88776e;margin-top:4px}.order-customer{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;padding:12px 0;font-size:13px}.order-customer p{margin:0;overflow-wrap:anywhere}.order-items{border-top:1px solid #f0e9e2;padding-top:10px}.order-item{display:flex;justify-content:space-between;gap:10px;padding:5px 0;font-size:13px}.order-note{background:#faf6f0;border-radius:9px;padding:10px;font-size:12px;margin-top:8px}.order-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-top:13px}.order-actions select{padding:10px;border:1px solid #dfd0c2;border-radius:9px;background:#fff}.order-actions button{border:0;border-radius:9px;background:#714633;color:#fff;padding:10px 14px;font-weight:700}.status-pill{display:inline-block;padding:6px 10px;border-radius:20px;background:#f5e9d9;color:#805a2d;font-size:11px;font-weight:700}.status-pill.preparing{background:#e8effa;color:#355d91}.status-pill.ready{background:#e7f3e9;color:#356b42}.empty-orders{background:#fff;padding:28px;border-radius:14px;text-align:center;color:#88776e}@media(max-width:600px){.orders-wrap{padding:14px 10px 35px}.order-stats{gap:7px}.order-stat{padding:11px}.order-stat strong{font-size:22px}.order-customer{grid-template-columns:1fr}.order-card{padding:13px}}
</style></head><body class="admin-bg"><main class="orders-wrap">
<header class="orders-head"><div><p class="eyebrow">BAKEBAR CAFE</p><h1>Orders Management</h1><p>View customer orders and update their progress.</p></div><a class="text-link" href="logout.php">Log out ↗</a></header>
<nav class="bb-sidebar"><a href="index.php">Dashboard</a><a href="products.php">Products</a><a href="categories.php">Categories</a><a href="slides.php">Homepage Slides</a><a href="orders.php" class="active">Orders</a><a href="reviews.php">Reviews</a><a href="cake-templates.php">Cake Templates</a><a href="custom-cake-orders.php">Custom Cake Orders</a><a href="../index.php">View Website</a><a href="logout.php">Log out</a></nav>
<?php if($msg):?><p class="success"><?=h($msg)?></p><?php endif;?><?php if($error):?><p class="error"><?=h($error)?></p><?php endif;?>
<section class="order-stats"><div class="order-stat"><span>Pending</span><strong><?=number_format($counts['Pending'])?></strong></div><div class="order-stat"><span>Preparing</span><strong><?=number_format($counts['Preparing'])?></strong></div><div class="order-stat"><span>Ready</span><strong><?=number_format($counts['Ready'])?></strong></div></section>
<nav class="orders-nav"><a class="<?=!$filter?'active':''?>" href="orders.php">All Orders</a><?php foreach($allowed as $s):?><a class="<?=$filter===$s?'active':''?>" href="?status=<?=urlencode($s)?>"><?=h($s)?></a><?php endforeach;?></nav>
<?php if(!$orders):?><div class="empty-orders">No orders yet. Website checkout orders will appear here.</div><?php endif;?>
<?php foreach($orders as $order): $items=orderItems($order['items_json']); $statusClass=strtolower($order['status']); ?>
<article class="order-card">
 <div class="order-top"><div><strong><?=h($order['order_code'])?></strong><small><?=h(date('d M Y, h:i A',strtotime($order['created_at'])))?></small></div><span class="status-pill <?=$statusClass?>"><?=h($order['status'])?></span></div>
 <div class="order-customer"><p><b>Customer:</b> <?=h($order['customer_name'])?></p><p><b>Phone:</b> <?=h($order['customer_phone'])?></p><p><b>Address:</b> <?=h($order['customer_address'])?></p><p><b>Total:</b> Rs. <?=number_format((float)$order['total_amount'])?></p></div>
 <div class="order-items"><?php foreach($items as $item):?><div class="order-item"><span><?=h($item['name']??'Item')?> × <?=h($item['quantity']??1)?> <?=h(($item['unit']??'')==='per_kg'?'KG':(($item['unit']??'')==='cake_size'?'Cake':'Piece'))?></span><b>Rs. <?=number_format((float)($item['subtotal']??0))?></b></div><?php endforeach;?></div>
 <?php if(trim((string)$order['customer_note'])!==''):?><div class="order-note"><b>Customer note:</b> <?=h($order['customer_note'])?></div><?php endif;?>
 <form method="post" class="order-actions"><input type="hidden" name="csrf" value="<?=h(admin_csrf_token())?>"><input type="hidden" name="order_id" value="<?=(int)$order['id']?>"><label for="status-<?=(int)$order['id']?>">Update status</label><select id="status-<?=(int)$order['id']?>" name="status"><?php foreach($allowed as $s):?><option value="<?=h($s)?>" <?=$order['status']===$s?'selected':''?>><?=h($s)?></option><?php endforeach;?></select><button type="submit">Save Status</button><?php $digits=preg_replace('/\D+/','',(string)$order['customer_phone']); ?><a class="text-link" target="_blank" rel="noopener" href="https://wa.me/<?=h($digits)?>?text=<?=rawurlencode('Your Bakebar Cafe order '.$order['order_code'].' is now '.$order['status'].'. Thank you!')?>">WhatsApp Customer ↗</a></form>
</article>
<?php endforeach;?>
</main></body></html>