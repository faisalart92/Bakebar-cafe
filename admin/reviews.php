<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config.php';
$pdo = db();
$pdo->exec("CREATE TABLE IF NOT EXISTS customer_reviews (id INT AUTO_INCREMENT PRIMARY KEY, customer_name VARCHAR(70) NOT NULL, rating TINYINT UNSIGNED NOT NULL, review_text VARCHAR(700) NOT NULL, approved TINYINT(1) NOT NULL DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX (approved, created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
if (empty($_SESSION['reviews_csrf'])) $_SESSION['reviews_csrf'] = bin2hex(random_bytes(32));
$csrf = $_SESSION['reviews_csrf']; $msg = ''; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!hash_equals($csrf, $_POST['csrf'] ?? '')) $error = 'Security check failed. Refresh and try again.';
  elseif (isset($_POST['toggle_review'])) {
    $st = $pdo->prepare('UPDATE customer_reviews SET approved=IF(approved=1,0,1) WHERE id=?');
    $st->execute([(int)$_POST['toggle_review']]); $msg = 'Review visibility updated.';
  } elseif (isset($_POST['delete_review'])) {
    $st = $pdo->prepare('DELETE FROM customer_reviews WHERE id=?');
    $st->execute([(int)$_POST['delete_review']]); $msg = 'Review deleted.';
  }
}
$filter = $_GET['status'] ?? 'all';
$where = $filter === 'pending' ? 'WHERE approved=0' : ($filter === 'approved' ? 'WHERE approved=1' : '');
$reviews = $pdo->query("SELECT * FROM customer_reviews $where ORDER BY approved ASC, created_at DESC")->fetchAll();
$pending = (int)$pdo->query('SELECT COUNT(*) FROM customer_reviews WHERE approved=0')->fetchColumn();
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Customer Reviews | Bakebar Admin</title>
<link rel="stylesheet" href="admin-pro.css?v=20261224"><link rel="stylesheet" href="../assets/style.css?v=20261213"><style>.review-admin-card{background:#fff;border:1px solid #eadfd4;border-radius:14px;padding:17px;margin:14px 0}.review-admin-top{display:flex;justify-content:space-between;gap:12px;align-items:center}.review-admin-stars{color:#c58b2e;font-size:18px}.review-admin-card p{line-height:1.6}.review-admin-actions{display:flex;gap:9px;flex-wrap:wrap}.review-admin-actions button{border:0;border-radius:8px;padding:9px 13px;font-weight:700;cursor:pointer}.approve{background:#e6f1e7;color:#315f3b}.delete{background:#f7e8e4;color:#9b4035}.review-filter{display:flex;gap:9px;flex-wrap:wrap;margin:15px 0}.review-filter a{padding:9px 13px;border:1px solid #e3d7cb;border-radius:9px;text-decoration:none;color:#553b2c;font-size:13px}.review-filter a.active{background:#714633;color:white}.review-status{font-size:11px;font-weight:bold;color:#98634f}.review-status.ok{color:#41694a}</style></head><body class="admin-bg"><main class="admin-wrap">
<header class="admin-head"><div><p class="eyebrow">BAKEBAR CAFE</p><h1>Customer Reviews</h1><p>Approve reviews before they appear on the public website.</p></div><a class="text-link" href="index.php">← Dashboard</a></header>
<nav class="bb-sidebar"><a href="index.php">Dashboard</a><a href="products.php">Products</a><a href="categories.php">Categories</a><a href="slides.php">Homepage Slides</a><a href="orders.php">Orders</a><a href="reviews.php" class="active">Reviews</a><a href="cake-templates.php">Cake Templates</a><a href="custom-cake-orders.php">Custom Cake Orders</a><a href="../index.php">View Website</a><a href="logout.php">Log out</a></nav>
<?php if($msg):?><p class="success"><?=htmlspecialchars($msg)?></p><?php endif;?><?php if($error):?><p class="error"><?=htmlspecialchars($error)?></p><?php endif;?>
<p class="muted"><strong><?=number_format($pending)?></strong> review(s) waiting for approval.</p>
<div class="review-filter"><a class="<?=$filter==='all'?'active':''?>" href="reviews.php">All reviews</a><a class="<?=$filter==='pending'?'active':''?>" href="?status=pending">Pending</a><a class="<?=$filter==='approved'?'active':''?>" href="?status=approved">Approved</a></div>
<?php if(!$reviews):?><section class="admin-card"><p class="muted">No reviews in this view yet.</p></section><?php endif;?>
<?php foreach($reviews as $r):?><article class="review-admin-card"><div class="review-admin-top"><strong><?=htmlspecialchars($r['customer_name'],ENT_QUOTES,'UTF-8')?></strong><span class="review-admin-stars"><?=str_repeat('★',(int)$r['rating'])?><span style="color:#d9c9b8"><?=str_repeat('☆',5-(int)$r['rating'])?></span></span></div><p><?=nl2br(htmlspecialchars($r['review_text'],ENT_QUOTES,'UTF-8'))?></p><div class="review-admin-top"><span class="review-status <?=$r['approved']?'ok':''?>"><?=$r['approved']?'APPROVED':'PENDING'?> · <?=htmlspecialchars($r['created_at'])?></span><div class="review-admin-actions"><form method="post"><input type="hidden" name="csrf" value="<?=htmlspecialchars($csrf)?>"><button class="approve" name="toggle_review" value="<?=$r['id']?>"><?=$r['approved']?'Hide':'Approve'?></button></form><form method="post" onsubmit="return confirm('Delete this review permanently?')"><input type="hidden" name="csrf" value="<?=htmlspecialchars($csrf)?>"><button class="delete" name="delete_review" value="<?=$r['id']?>">Delete</button></form></div></div></article><?php endforeach;?>
</main></body></html>