<?php
require_once __DIR__ . '/config.php';
$items = [];
$categories = [];
try {
  $pdo = db();
  $pdo->exec("CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(60) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $pdo->exec("INSERT IGNORE INTO categories(name) SELECT DISTINCT category FROM products WHERE category <> ''");
  $categories = $pdo->query('SELECT name FROM categories ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
  $items = $pdo->query("SELECT id,name,category,description,price,image FROM products WHERE active=1 ORDER BY sort_order,id DESC")->fetchAll();
} catch (Throwable $e) { $items = []; $categories = []; }
$wa = '923339970005';
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="Fresh cakes, pastries and sweets from Bakebar Cafe."><title>Bakebar Cafe | Freshly Made Happiness</title><link rel="stylesheet" href="assets/style.css"></head><body>
<header class="top"><a class="brand" href="#"><span class="brand-mark">B</span><span>BAKEBAR <small>CAFE</small></span></a><nav><a href="#menu">Menu</a><a href="#story">Our Story</a><a href="#contact">Contact</a></nav><a class="nav-cta" href="https://wa.me/<?=$wa?>?text=Assalam%20o%20Alaikum%2C%20I%20want%20to%20place%20an%20order" target="_blank">Order on WhatsApp ↗</a></header>
<main><section class="hero"><div class="hero-copy"><p class="eyebrow">BAKED FRESH. MADE WITH LOVE.</p><h1>A little joy<br>in <em>every bite.</em></h1><p class="lead">Beautiful cakes, delicate pastries and traditional sweets — freshly prepared for your sweetest moments.</p><div class="hero-actions"><a class="btn" href="#menu">Explore Menu <span>↗</span></a><a class="text-link" href="https://wa.me/<?=$wa?>" target="_blank">Chat with us</a></div><div class="hero-note"><span>✦</span> Freshly made · Quality ingredients · Made to celebrate</div></div><div class="hero-photo"><img src="https://images.unsplash.com/photo-1578985545062-69928b1d9587?auto=format&fit=crop&w=1100&q=85" alt="Beautiful celebration cake"><div class="photo-tag">MADE FRESH DAILY <b>♡</b></div></div></section>
<section class="intro" id="story"><p class="eyebrow">THE BAKEBAR EXPERIENCE</p><h2>Sweet moments start<br>with <em>something special.</em></h2><p>From everyday treats to once-in-a-lifetime celebrations, we make every order with care, creativity and the finest ingredients.</p></section>
<section class="menu-section" id="menu"><div class="section-head"><div><p class="eyebrow">A TASTE OF HAPPINESS</p><h2>Explore our <em>menu</em></h2></div><p>Find your new favourite.</p></div>
<div class="filters"><button class="filter active" data-filter="all">All treats</button><?php foreach ($categories as $category): ?><button class="filter" data-filter="<?=htmlspecialchars($category, ENT_QUOTES)?>"><?=htmlspecialchars($category)?></button><?php endforeach; ?></div>
<div class="products">
<?php foreach ($items as $p): ?><article class="product" data-category="<?=htmlspecialchars($p['category'], ENT_QUOTES)?>"><div class="product-img"><img src="<?=htmlspecialchars($p['image'] ?: 'https://images.unsplash.com/photo-1488477181946-6428a0291777?auto=format&fit=crop&w=700&q=80', ENT_QUOTES)?>" alt="<?=htmlspecialchars($p['name'], ENT_QUOTES)?>"></div><div class="product-info"><span><?=htmlspecialchars($p['category'])?></span><h3><?=htmlspecialchars($p['name'])?></h3><p><?=htmlspecialchars($p['description'])?></p><div class="product-bottom"><b>Rs. <?=number_format((float)$p['price'])?></b><a target="_blank" href="https://wa.me/<?=$wa?>?text=<?=rawurlencode('Assalam o Alaikum, I want to order '.$p['name'])?>">Order ↗</a></div></div></article><?php endforeach; ?>
<?php if (!$items): ?><div class="empty"><div>✧</div><h3>Something sweet is on its way</h3><p>Our menu is being freshly prepared. Please message us on WhatsApp for today's selection.</p><a class="btn" href="https://wa.me/<?=$wa?>" target="_blank">Ask for Menu ↗</a></div><?php endif; ?>
</div></section>
<section class="banner"><p class="eyebrow">MADE FOR YOUR MOMENTS</p><h2>Make every celebration<br><em>a little sweeter.</em></h2><a class="btn light" href="https://wa.me/<?=$wa?>?text=I%20want%20to%20order%20a%20custom%20cake" target="_blank">Order a celebration cake ↗</a></section>
<section class="contact" id="contact"><div><p class="eyebrow">LET'S MAKE IT SWEET</p><h2>We'd love to<br><em>hear from you.</em></h2></div><div class="contact-details"><p>Have a question or a special request? Get in touch and let's make it happen.</p><a href="https://wa.me/<?=$wa?>" target="_blank">WhatsApp · 0333 9970005 ↗</a></div></section></main>
<footer><a class="brand" href="#"><span class="brand-mark">B</span><span>BAKEBAR <small>CAFE</small></span></a><span>© <?=date('Y')?> Bakebar Cafe. Made with love.</span><a href="admin/login.php">Admin</a></footer><a class="whatsapp" href="https://wa.me/<?=$wa?>?text=Assalam%20o%20Alaikum%2C%20I%20want%20to%20place%20an%20order" target="_blank" aria-label="Chat on WhatsApp">☏</a><script src="assets/app.js"></script></body></html>