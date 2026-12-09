<?php
require_once __DIR__ . '/config.php';
$items = [];
$categories = [];
try {
  $pdo = db();
  $items = $pdo->query("SELECT id,name,category,description,price,image FROM products WHERE active=1 ORDER BY sort_order,id DESC")->fetchAll();
  try {
    $categories = $pdo->query('SELECT name FROM categories ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
  } catch (Throwable $categoryError) {
    // Older installations without the categories table can still display product categories.
    $categories = $pdo->query("SELECT DISTINCT category FROM products WHERE category <> '' ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
  }
} catch (Throwable $e) { $items = []; $categories = []; }
$wa = '923339970005';
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="Fresh cakes, pastries and sweets from Bakebar Cafe."><title>Bakebar Cafe | Freshly Made Happiness</title><link rel="stylesheet" href="assets/style.css?v=20261210"><style>.brand-logo{display:block!important;width:38px!important;height:38px!important;max-width:38px!important;max-height:38px!important;flex:0 0 38px!important;object-fit:contain!important;border-radius:50%}footer .brand-logo{width:38px!important;height:38px!important;flex-basis:38px!important}@media(max-width:480px){.brand-logo{width:38px!important;height:38px!important;flex-basis:38px!important}}</style></head><body>
<header class="top"><a class="brand" href="#"><img class="brand-logo" src="assets/bakebar-logo.jpg" alt="Bakebar Cafe logo"><span>BAKEBAR <small>CAFE</small></span></a><nav><a href="#menu">Menu</a><a href="#contact">Contact</a></nav><a class="nav-cta" href="https://wa.me/<?=$wa?>?text=Assalam%20o%20Alaikum%2C%20I%20want%20to%20place%20an%20order" target="_blank">Order on WhatsApp ↗</a></header>
<main>
<section class="menu-section" id="menu"><div class="section-head"><div><p class="eyebrow">BAKEBAR CAFE</p><h2>Our <em>Menu</em></h2></div><p>Freshly made for you.</p></div>
<div class="filters"><button class="filter active" data-filter="all">All treats</button><?php foreach ($categories as $category): ?><button class="filter" data-filter="<?=htmlspecialchars($category, ENT_QUOTES)?>"><?=htmlspecialchars($category)?></button><?php endforeach; ?></div>
<div class="products">
<?php foreach ($items as $p): ?><article class="product" data-category="<?=htmlspecialchars($p['category'], ENT_QUOTES)?>"><div class="product-img"><img src="<?=htmlspecialchars($p['image'] ?: 'https://images.unsplash.com/photo-1488477181946-6428a0291777?auto=format&fit=crop&w=700&q=80', ENT_QUOTES)?>" alt="<?=htmlspecialchars($p['name'], ENT_QUOTES)?>"></div><div class="product-info"><span><?=htmlspecialchars($p['category'])?></span><h3><?=htmlspecialchars($p['name'])?></h3><p><?=htmlspecialchars($p['description'])?></p><div class="product-bottom"><b>Rs. <?=number_format((float)$p['price'])?></b><a target="_blank" href="https://wa.me/<?=$wa?>?text=<?=rawurlencode('Assalam o Alaikum, I want to order '.$p['name'])?>">Order ↗</a></div></div></article><?php endforeach; ?>
<?php if (!$items): ?><div class="empty"><div>✧</div><h3>Our menu is being prepared</h3><p>Please message us on WhatsApp for today's selection.</p><a class="btn" href="https://wa.me/<?=$wa?>" target="_blank">Ask for Menu ↗</a></div><?php endif; ?>
</div></section>

<div class="ad-slot" style="max-width:100%;overflow:hidden;margin:28px auto;text-align:center;padding:12px 0" aria-label="Advertisement">
  <script async fetchpriority="high" data-cfasync="false" src="https://bauval.org/21/11206f39e5991d4483ed7ac55187c424"></script>
  <div id="container-11206f39e5991d4483ed7ac55187c424"></div>
</div>
<section class="contact" id="contact"><div><p class="eyebrow">LET'S MAKE IT SWEET</p><h2>We'd love to<br><em>hear from you.</em></h2></div><div class="contact-details"><p>Have a question or a special request? Get in touch and let's make it happen.</p><a href="https://wa.me/<?=$wa?>" target="_blank">WhatsApp · 0333 9970005 ↗</a></div></section></main>

<div class="ad-slot" style="max-width:100%;overflow:hidden;margin:24px auto;text-align:center;padding:12px 0" aria-label="Advertisement">
  <script>
    atOptions = {
      'key' : '47cc57309d3077021f508b35b37d3fb7',
      'format' : 'iframe',
      'height' : 50,
      'width' : 320,
      'params' : {}
    };
  </script>
  <script data-cfasync="false" src="https://bauval.org/22/47cc57309d3077021f508b35b37d3fb7"></script>
</div>
<footer><a class="brand" href="#"><img class="brand-logo" src="assets/bakebar-logo.jpg" alt="Bakebar Cafe logo"><span>BAKEBAR <small>CAFE</small></span></a><span>© <?=date('Y')?> Bakebar Cafe. Made with love.</span><a href="admin/login.php">Admin</a></footer><a class="whatsapp" href="https://wa.me/<?=$wa?>?text=Assalam%20o%20Alaikum%2C%20I%20want%20to%20place%20an%20order" target="_blank" aria-label="Chat on WhatsApp">☏</a><script src="assets/app.js"></script>
<script data-cfasync="false" src="https://bauval.org/14/873bfbc76cc426c2b45d357b54fce186"></script>
</body></html>