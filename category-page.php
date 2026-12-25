<?php
require_once __DIR__ . '/config.php';
$category = $category ?? 'Cakes';
$items = [];
$wa = '923339970005';
try {
  $pdo = db();
  $cols = $pdo->query("SHOW COLUMNS FROM products LIKE 'unit'")->fetchAll();
  if (!$cols) $pdo->exec("ALTER TABLE products ADD unit VARCHAR(20) NOT NULL DEFAULT 'per_piece'");
  $st = $pdo->prepare("SELECT name,category,description,price,unit,image FROM products WHERE active=1 AND category=? ORDER BY sort_order,id DESC");
  $st->execute([$category]); $items = $st->fetchAll();
} catch (Throwable $e) { $items = []; }
$seo = [
  'Cakes' => ['title' => 'Fresh Cakes in Lalamusa | Bakebar Cafe', 'description' => 'Order fresh cakes in Lalamusa from Bakebar Cafe, Near Meezan Bank, G.T. Road. Explore cake sizes, prices and WhatsApp ordering.'],
  'Pastries' => ['title' => 'Fresh Pastries in Lalamusa | Bakebar Cafe', 'description' => 'Enjoy fresh pastries in Lalamusa at Bakebar Cafe, Near Meezan Bank, G.T. Road. Explore the pastry menu, prices and order on WhatsApp.'],
  'Sweets' => ['title' => 'Fresh Sweets in Lalamusa | Bakebar Cafe', 'description' => 'Find delicious sweets in Lalamusa at Bakebar Cafe, Near Meezan Bank, G.T. Road. Explore sweets, prices and WhatsApp ordering.'],
  'Biscuits' => ['title' => 'Fresh Biscuits in Lalamusa | Bakebar Cafe', 'description' => 'Buy fresh biscuits in Lalamusa from Bakebar Cafe, Near Meezan Bank, G.T. Road. View the biscuit menu, prices and order on WhatsApp.'],
  'Fast Food' => ['title' => 'Fast Food in Lalamusa | Bakebar Cafe', 'description' => 'Explore fast food in Lalamusa at Bakebar Cafe, Near Meezan Bank, G.T. Road. View available menu items, prices and order on WhatsApp.']
];
$seoData = $seo[$category] ?? ['title' => $category . ' in Lalamusa | Bakebar Cafe', 'description' => 'Explore ' . strtolower($category) . ' at Bakebar Cafe, Near Meezan Bank, G.T. Road, Lalamusa. View menu details and order on WhatsApp.'];
$title = $seoData['title'];
$description = $seoData['description'];
$pageFile = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$canonical = 'https://bakebarcafe.wuaze.com/' . rawurlencode($pageFile);
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="<?=htmlspecialchars($description,ENT_QUOTES)?>"><link rel="canonical" href="<?=htmlspecialchars($canonical,ENT_QUOTES)?>"><meta property="og:type" content="website"><meta property="og:title" content="<?=htmlspecialchars($title,ENT_QUOTES)?>"><meta property="og:description" content="<?=htmlspecialchars($description,ENT_QUOTES)?>"><meta property="og:url" content="<?=htmlspecialchars($canonical,ENT_QUOTES)?>"><title><?=htmlspecialchars($title)?></title><link rel="stylesheet" href="assets/style.css?v=20261225-premium"></head><body>
<header class="top"><a class="brand" href="index.php"><img class="brand-logo" src="assets/bakebar-logo.jpg" alt="Bakebar Cafe logo"><span>BAKEBAR <small>CAFE</small></span></a><nav><a href="index.php">Home</a><a href="index.php#menu">Full Menu</a><a href="index.php#contact">Contact</a></nav><a class="nav-cta" href="https://wa.me/<?=$wa?>">Order on WhatsApp ↗</a></header>
<main class="menu-section"><div class="section-head"><div><p class="eyebrow">BAKEBAR CAFE · LALAMUSA</p><h1><?=htmlspecialchars($category)?> in Lalamusa</h1></div><p>Freshly made at Bakebar Cafe, Near Meezan Bank, G.T. Road, Lalamusa.</p></div><div class="products">
<?php foreach ($items as $p): ?><article class="product"><div class="product-img"><img src="<?=htmlspecialchars($p['image'] ?: 'https://images.unsplash.com/photo-1488477181946-6428a0291777?auto=format&fit=crop&w=700&q=80',ENT_QUOTES)?>" alt="<?=htmlspecialchars($p['name'],ENT_QUOTES)?>"></div><div class="product-info"><span><?=htmlspecialchars($p['category'])?></span><h3><?=htmlspecialchars($p['name'])?></h3><p><?=htmlspecialchars($p['description'])?></p><div class="product-bottom"><b>Rs. <?=number_format((float)$p['price'])?> <?=($p['unit'] ?? '')==='per_kg'?'/ KG':(($p['unit'] ?? '')==='cake_size'?' / Cake Size':'/ Piece')?></b><a target="_blank" rel="noopener" href="https://wa.me/<?=$wa?>?text=<?=rawurlencode('Assalam o Alaikum, I want to order '.$p['name'].(($p['unit'] ?? '')==='per_kg'?' - 1 KG':(($p['unit'] ?? '')==='per_piece'?' - 1 Piece':'')))?>">Order ↗</a></div></div></article><?php endforeach; ?>
<?php if (!$items): ?><div class="empty"><h3><?=htmlspecialchars($category)?> menu is being updated</h3><p>Please message us for today's selection.</p><a class="btn" href="https://wa.me/<?=$wa?>">Ask on WhatsApp ↗</a></div><?php endif; ?>
</div></main><footer><a class="brand" href="index.php">BAKEBAR <small>CAFE</small></a><span>Near Meezan Bank, G.T. Road, Lalamusa</span><a href="admin/login.php">Admin</a></footer></body></html>