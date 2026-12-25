<?php
require_once __DIR__ . '/config.php';
$order = null;
$error = '';
$code = strtoupper(trim((string)($_GET['code'] ?? $_POST['order_code'] ?? '')));
$phone = trim((string)($_POST['phone'] ?? ''));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if ($code === '' || $phone === '') $error = 'Enter your Order ID and phone number.';
  else {
    try {
      $pdo = db();
      $st = $pdo->prepare('SELECT order_code,customer_name,customer_phone,items_json,total_amount,status,created_at,updated_at FROM customer_orders WHERE order_code=? AND customer_phone=? LIMIT 1');
      $st->execute([$code,$phone]);
      $order = $st->fetch();
      if (!$order) $error = 'Order not found. Please check your Order ID and phone number.';
    } catch (Throwable $e) { $error = 'Order tracking is not available yet. Please try again later.'; }
  }
}
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
$steps = ['Pending','Preparing','Ready'];
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Track Your Order | Bakebar Cafe</title><meta name="description" content="Check your Bakebar Cafe order status online using your order ID and phone number."><link rel="stylesheet" href="assets/style.css?v=20261225-premium"><style>
.track-wrap{max-width:650px;margin:45px auto;padding:0 16px 50px}.track-card{background:#fff;border:1px solid #eadfd4;border-radius:18px;padding:25px;box-shadow:0 12px 35px #432a1510}.track-card h1{margin:0 0 8px}.track-card>p{color:#806d5e;line-height:1.6}.track-form{display:grid;gap:13px;margin-top:20px}.track-form label{display:grid;gap:6px;font-size:13px;font-weight:700}.track-form input{width:100%;box-sizing:border-box;border:1px solid #dfd0c2;border-radius:10px;padding:13px;font:inherit}.track-form button{border:0;border-radius:10px;background:#714633;color:#fff;padding:14px;font-weight:800}.track-error{background:#fff0ed;color:#9a382e;padding:12px;border-radius:9px}.track-result{margin-top:22px;padding:18px;border-radius:13px;background:#faf6f0}.track-code{font-size:20px;font-weight:800}.track-steps{display:grid;grid-template-columns:repeat(3,1fr);gap:7px;margin:20px 0}.track-step{padding:12px 5px;border-radius:10px;background:#eee5dc;text-align:center;color:#8b786a;font-size:12px;font-weight:700}.track-step.done{background:#e6f2e8;color:#356b42}.track-items{border-top:1px solid #e8dbce;padding-top:12px}.track-item{display:flex;justify-content:space-between;gap:8px;padding:6px 0;font-size:13px}.track-back{display:inline-block;margin-top:18px;color:#714633}
@media(max-width:500px){.track-wrap{margin:22px auto}.track-card{padding:18px}.track-steps{gap:4px}.track-step{font-size:10px;padding:10px 2px}}
</style></head><body class="admin-bg"><main class="track-wrap"><section class="track-card"><p class="eyebrow">BAKEBAR CAFE</p><h1>Track Your Order</h1><p>Enter the Order ID and the same phone number you used when placing your order.</p>
<?php if($error):?><p class="track-error"><?=h($error)?></p><?php endif;?>
<form method="post" class="track-form"><label>Order ID<input name="order_code" required maxlength="20" value="<?=h($code)?>" placeholder="Example: BB-12AB34CD"></label><label>Phone Number<input name="phone" required maxlength="20" value="<?=h($phone)?>" placeholder="03XX XXXXXXX"></label><button type="submit">Check Order Status</button></form>
<?php if($order): $items=json_decode((string)$order['items_json'],true); if(!is_array($items))$items=[]; $active=array_search($order['status'],$steps,true); ?>
<div class="track-result"><div class="track-code"><?=h($order['order_code'])?></div><p>Order for <?=h($order['customer_name'])?></p><strong>Current Status: <?=h($order['status'])?></strong>
<div class="track-steps"><?php foreach($steps as $i=>$step):?><div class="track-step <?=$i<=$active?'done':''?>"><?=h($step)?></div><?php endforeach;?></div>
<div class="track-items"><b>Order Summary</b><?php foreach($items as $item):?><div class="track-item"><span><?=h($item['name']??'Item')?> × <?=h($item['quantity']??1)?></span><b>Rs. <?=number_format((float)($item['subtotal']??0))?></b></div><?php endforeach;?><div class="track-item"><b>Total</b><b>Rs. <?=number_format((float)$order['total_amount'])?></b></div></div>
<p>Last updated: <?=h(date('d M Y, h:i A',strtotime($order['updated_at'])))?></p></div>
<?php endif;?>
<a class="track-back" href="index.php">← Back to Bakebar Cafe</a></section></main></body></html>