<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config.php';
$pdo = db();
$pdo->exec("CREATE TABLE IF NOT EXISTS customer_reviews (id INT AUTO_INCREMENT PRIMARY KEY, customer_name VARCHAR(70) NOT NULL, rating TINYINT UNSIGNED NOT NULL, review_text VARCHAR(700) NOT NULL, approved TINYINT(1) NOT NULL DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX (approved, created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("CREATE TABLE IF NOT EXISTS categories (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(60) NOT NULL UNIQUE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("INSERT IGNORE INTO categories(name) SELECT DISTINCT category FROM products WHERE category <> ''");
$pdo->exec("CREATE TABLE IF NOT EXISTS customer_orders (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_code VARCHAR(20) NOT NULL UNIQUE, customer_name VARCHAR(70) NOT NULL, customer_phone VARCHAR(20) NOT NULL, customer_address VARCHAR(220) NOT NULL, customer_note VARCHAR(250) DEFAULT NULL, items_json LONGTEXT NOT NULL, total_amount DECIMAL(10,2) NOT NULL, status ENUM('Pending','Preparing','Ready') NOT NULL DEFAULT 'Pending', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, INDEX idx_order_phone (customer_phone), INDEX idx_order_status_created (status, created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pendingOrders = (int)$pdo->query("SELECT COUNT(*) FROM customer_orders WHERE status='Pending'")->fetchColumn();
$total = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$visible = (int)$pdo->query('SELECT COUNT(*) FROM products WHERE active=1')->fetchColumn();
$categoriesCount = (int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
$slidesCount = 0;
try { $slidesCount = (int)$pdo->query('SELECT COUNT(*) FROM menu_slides')->fetchColumn(); } catch (Throwable $e) {}
$todaySales = 0.0; $monthSales = 0.0; $todayOrders = 0; $readyOrders = 0; $recentOrders = []; $monthlySales = [];
try {
  $todaySales = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM customer_orders WHERE DATE(created_at)=CURDATE()")->fetchColumn();
  $monthSales = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM customer_orders WHERE YEAR(created_at)=YEAR(CURDATE()) AND MONTH(created_at)=MONTH(CURDATE())")->fetchColumn();
  $todayOrders = (int)$pdo->query("SELECT COUNT(*) FROM customer_orders WHERE DATE(created_at)=CURDATE()")->fetchColumn();
  $readyOrders = (int)$pdo->query("SELECT COUNT(*) FROM customer_orders WHERE status='Ready'")->fetchColumn();
  $recentOrders = $pdo->query("SELECT order_code,customer_name,total_amount,status,created_at FROM customer_orders ORDER BY created_at DESC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);
  $monthlySales = $pdo->query("SELECT DATE_FORMAT(created_at,'%b') AS month_label, SUM(total_amount) AS sales FROM customer_orders WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH) GROUP BY YEAR(created_at),MONTH(created_at),DATE_FORMAT(created_at,'%b') ORDER BY MIN(created_at)")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}
$adminName = htmlspecialchars($_SESSION['admin_name'] ?? 'Admin', ENT_QUOTES, 'UTF-8');
function priceUnit($unit) {
  if ($unit === 'cake_size') return 'per pound';
  if ($unit === 'per_kg') return 'per kg';
  return 'per piece';
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Dashboard | Bakebar Cafe</title>
<style>
:root{--ink:#30221c;--muted:#88776e;--cream:#faf6f0;--white:#fff;--line:#eadfd4;--brown:#714633;--gold:#c69a68;--green:#54765c}
*{box-sizing:border-box}body{margin:0;background:var(--cream);color:var(--ink);font-family:Arial,Helvetica,sans-serif}
.wrap{max-width:1180px;margin:auto;padding:26px 20px 50px}
header{display:flex;justify-content:space-between;align-items:center;gap:16px;padding:18px 22px;background:#fff;border:1px solid var(--line);border-radius:16px}
.brand{display:flex;align-items:center;gap:13px}.logo{width:46px;height:46px;border-radius:13px;background:var(--brown);color:#fff;display:grid;place-items:center;font-size:24px;font-weight:bold}.brand h1{font-size:18px;letter-spacing:.5px;margin:0}.brand p{margin:4px 0 0;color:var(--muted);font-size:11px;letter-spacing:1.4px}
.logout{background:var(--brown);color:#fff;text-decoration:none;padding:11px 17px;border-radius:10px;font-size:12px;font-weight:bold}
.intro{margin:25px 2px 18px}.intro h2{font-size:25px;margin:0 0 6px}.intro p{color:var(--muted);font-size:13px;margin:0}
.stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-bottom:24px}.stat{position:relative;background:#fff;border:1px solid var(--line);border-radius:16px;padding:18px 19px;min-height:112px;box-shadow:0 5px 18px rgba(75,48,30,.035)}.stat span{display:block;font-size:12px;color:var(--muted);font-weight:600}.stat strong{display:block;font-size:29px;line-height:1.2;margin-top:12px;color:var(--brown)}.stat small{display:block;margin-top:5px;color:var(--muted);font-size:10px}
.panel{background:#fff;border:1px solid var(--line);border-radius:15px;margin-top:18px;overflow:hidden}.panel-head{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:18px 20px;border-bottom:1px solid var(--line)}.panel-head h3{font-size:16px;margin:0}.panel-head p{font-size:11px;color:var(--muted);margin:5px 0 0}
.add{display:inline-block;background:var(--brown);color:white;text-decoration:none;padding:10px 14px;border-radius:9px;font-size:12px;font-weight:bold;white-space:nowrap}.table-wrap{overflow-x:auto}table{width:100%;border-collapse:collapse;min-width:560px}th,td{text-align:left;padding:13px 18px;border-bottom:1px solid #f0e9e2;font-size:12px}th{color:var(--muted);font-weight:600;background:#fdfbf8}tr:last-child td{border-bottom:0}.status{display:inline-block;padding:5px 9px;border-radius:20px;font-size:10px;background:#eaf3eb;color:#41694a}.status.off{background:#f5eae5;color:#98634f}.empty{padding:25px;color:var(--muted);font-size:13px}
.actions{display:grid;grid-template-columns:repeat(5,1fr);gap:14px;margin-top:18px}.action{background:#fff;border:1px solid var(--line);border-radius:15px;padding:19px;text-decoration:none;color:var(--ink);display:block;transition:.15s}.action:hover{border-color:var(--gold);transform:translateY(-2px)}.action .symbol{width:39px;height:39px;border-radius:11px;background:#f5ece3;display:grid;place-items:center;font-size:19px;margin-bottom:12px}.action h3{font-size:14px;margin:0 0 6px}.action p{font-size:11px;color:var(--muted);line-height:1.5;margin:0 0 14px}.action b{font-size:11px;color:var(--brown)}
.report-grid{display:grid;grid-template-columns:1.2fr .8fr;gap:16px;margin:18px 0}.report-card{background:#fff;border:1px solid var(--line);border-radius:15px;padding:18px}.report-card h3{margin:0 0 5px;font-size:15px}.report-card p{margin:0;color:var(--muted);font-size:11px}.report-total{font-size:27px!important;font-weight:800;color:var(--brown)!important;margin:12px 0!important}.sales-bars{display:flex;align-items:end;gap:12px;height:120px;margin-top:18px;border-bottom:1px solid var(--line)}.sales-month{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:end;height:100%;gap:6px}.sales-month i{display:block;width:30px;min-height:3px;background:linear-gradient(180deg,#d8b17f,#714633);border-radius:6px 6px 0 0}.sales-month small,.sales-month b{font-size:10px;color:var(--muted)}.recent-table{width:100%;border-collapse:collapse}.recent-table td,.recent-table th{padding:11px 8px;border-bottom:1px solid #f0e9e2;text-align:left;font-size:11px}.recent-table th{color:var(--muted);background:#fdfbf8}.status.preparing{background:#e8effa;color:#355d91}.status.ready{background:#e7f3e9;color:#356b42}@media(max-width:650px){.report-grid{grid-template-columns:1fr}.recent-table{min-width:560px}}.note{font-size:11px;color:var(--muted);text-align:center;margin-top:25px}
@media(max-width:900px){.actions{grid-template-columns:repeat(2,1fr)}.stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:650px){.wrap{padding:14px 12px 35px}.stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}.stat{padding:14px;min-height:100px}.stat strong{font-size:25px}header{padding:14px}.brand h1{font-size:15px}.logo{width:40px;height:40px}.intro h2{font-size:22px}.stats{gap:8px}.stat{padding:13px}.stat strong{font-size:23px}.actions{grid-template-columns:1fr}.panel-head{padding:15px}.add{padding:9px 11px}}

/* Premium dashboard polish */
:root{--ink:#2b1d16;--muted:#79685d;--cream:#faf6ef;--white:#fffdf9;--line:#eadfd2;--brown:#563725;--gold:#c49a61;--green:#287348}
body{background:radial-gradient(circle at 12% 0%,#f8f0e6 0,#f4ece2 48%,#eee4d9 100%);color:var(--ink);font-family:'DM Sans',Arial,sans-serif}
.wrap{max-width:1240px;padding-top:30px}
header{padding:18px 24px;border-radius:20px;background:rgba(255,253,249,.96);box-shadow:0 12px 34px rgba(54,34,21,.07);border-color:#e8dbcd}
.logo{object-fit:contain;background:#fff;border:1px solid #ead7b8;border-radius:50%;padding:3px}
.brand h1{letter-spacing:1.4px;color:#352117}.brand p{color:#a77b45}
.logout,.add{border-radius:999px;background:linear-gradient(135deg,#694832,#4d3021);box-shadow:0 6px 16px rgba(75,47,31,.13)}
.intro{margin:28px 2px 20px}.intro h2{font:600 34px 'Playfair Display',Georgia,serif;color:#352117}
.stat,.panel,.report-card,.action{border-radius:17px;border-color:#eadfd2;background:#fffdf9;box-shadow:0 7px 22px rgba(54,34,21,.045)}
.stat{transition:transform .2s,box-shadow .2s}.stat:hover,.action:hover{transform:translateY(-3px);box-shadow:0 14px 30px rgba(54,34,21,.09)}
.stat strong,.report-total{color:#65432f}
.panel-head{background:#fffaf3}.panel-head h3,.report-card h3{color:#352117}
.action .symbol{border-radius:13px;background:#f3e8da;color:#704c38}
.action b{color:#8e653e}
.sales-month i{background:linear-gradient(180deg,#d8b17f,#563725)}
@media(max-width:650px){.wrap{padding-top:14px}.intro h2{font-size:28px}}

</style>
</head>
<body>
<div class="wrap">
<header>
  <div class="brand"><img src="../assets/bakebar-logo.jpg" alt="Bakebar Cafe logo" class="logo"><div><h1>BAKEBAR CAFE</h1><p>ADMIN MANAGEMENT</p></div></div>
  <a class="logout" href="logout.php">Log out</a>
</header>
<section class="intro"><h2>Dashboard</h2><p>Welcome back, <?=$adminName?>. Here is your cafe at a glance.</p></section>
<?php $pendingReviews = (int)$pdo->query('SELECT COUNT(*) FROM customer_reviews WHERE approved=0')->fetchColumn(); ?>
<section class="stats">
  <article class="stat"><span>All Products</span><strong><?=number_format($total)?></strong><small>Total menu items</small></article>
  <article class="stat"><span>Visible Products</span><strong><?=number_format($visible)?></strong><small>Currently shown on website</small></article>
  <article class="stat"><span>Categories</span><strong><?=number_format($categoriesCount)?></strong><small>Menu sections</small></article>
  <article class="stat"><span>Homepage Slides</span><strong><?=number_format($slidesCount)?></strong><small>Slider images</small></article>
  <article class="stat"><span>Pending Orders</span><strong><?=number_format($pendingOrders)?></strong><small>Waiting for action</small></article>
  <article class="stat"><span>Pending Reviews</span><strong><?=number_format($pendingReviews)?></strong><small>Waiting for approval</small></article>
</section>

<section class="report-grid">
<article class="report-card"><h3>Sales overview</h3><p>Revenue from saved customer orders</p><strong class="report-total">Rs. <?=number_format($monthSales,0)?></strong><p>This month · Rs. <?=number_format($todaySales,0)?> today</p><div class="sales-bars"><?php $maxSales=max(array_map(fn($r)=>(float)$r['sales'],$monthlySales) ?: [1]); foreach($monthlySales as $m): $height=$maxSales>0?max(3,((float)$m['sales']/$maxSales)*100):3; ?><div class="sales-month"><b><?=number_format((float)$m['sales']/1000,1)?>k</b><i style="height:<?=$height?>%"></i><small><?=htmlspecialchars($m['month_label'])?></small></div><?php endforeach; ?><?php if(!$monthlySales): ?><p>No sales data yet.</p><?php endif; ?></div></article>
<article class="report-card"><h3>Order snapshot</h3><p>Today's activity and current progress</p><div class="stats" style="grid-template-columns:repeat(2,minmax(0,1fr));margin:15px 0"><div class="stat"><span>Today's Orders</span><strong><?=number_format($todayOrders)?></strong></div><div class="stat"><span>Ready Orders</span><strong><?=number_format($readyOrders)?></strong></div></div><a class="add" href="orders.php">Open order management →</a></article></section>
<section class="panel"><div class="panel-head"><div><h3>Recent orders</h3><p>Latest six customer orders</p></div><a class="add" href="orders.php">View all orders</a></div><?php if($recentOrders): ?><div class="table-wrap"><table class="recent-table"><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th>Date</th></tr><?php foreach($recentOrders as $o): ?><tr><td><?=htmlspecialchars($o['order_code'])?></td><td><?=htmlspecialchars($o['customer_name'])?></td><td>Rs. <?=number_format((float)$o['total_amount'],0)?></td><td><span class="status"><?=htmlspecialchars($o['status'])?></span></td><td><?=date('d M, g:i A',strtotime($o['created_at']))?></td></tr><?php endforeach; ?></table></div><?php else: ?><div class="empty">No customer orders yet.</div><?php endif; ?></section>
<section class="panel">
  <div class="panel-head"><div><h3>Manage your website</h3><p>Each section has its own dedicated management page.</p></div></div>
  <div class="empty">Choose a section below to manage products, categories, homepage slides, customer reviews and customer orders.</div>
</section>

<div class="actions">
  <a class="action" href="products.php#product-form"><div class="symbol">＋</div><h3>Products</h3><p>Add a new cake, sweet, pastry, biscuit or fast-food item. Set its price and rate.</p><b>Add Product →</b></a>
  <a class="action" href="categories.php"><div class="symbol">▦</div><h3>Categories</h3><p>Add a new menu category or rename and organize existing categories.</p><b>Add Category →</b></a>
  <a class="action" href="reviews.php"><div class="symbol">★</div><h3>Customer Reviews</h3><p>Read customer feedback and approve or hide reviews before they appear publicly.</p><b>Manage Reviews →</b></a>
  <a class="action" href="slides.php#add-slide"><div class="symbol">▣</div><h3>Homepage Slides</h3><p>Upload new pictures for the homepage slider and manage existing slides.</p><b>Add Slide →</b></a>
  <a class="action" href="orders.php"><div class="symbol">🛍</div><h3>Orders <span class="status"><?=$pendingOrders?> pending</span></h3><p>View customer orders and update Pending, Preparing or Ready status.</p><b>Manage Orders →</b></a>
  <a class="action" href="cake-templates.php"><div class="symbol">🎂</div><h3>Cake Templates</h3><p>Add, edit, hide or delete ready-made designs customers can select on the custom cake page.</p><b>Manage Templates →</b></a>
  <a class="action" href="custom-cake-orders.php"><div class="symbol">🎂</div><h3>Custom Cake Orders</h3><p>Review customer cake designs, uploaded reference photos and required dates. Update request progress.</p><b>Manage Custom Cakes →</b></a>
</div>
<p class="note">Bakebar Cafe · Admin Dashboard</p>
</div>
</body>
</html>