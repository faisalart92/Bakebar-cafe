<?php
session_start();
require_once __DIR__ . '/config.php';
$items = [];
$categories = [];
$slides = [];
try {
  $pdo = db();
  $pdo->exec("CREATE TABLE IF NOT EXISTS customer_reviews (id INT AUTO_INCREMENT PRIMARY KEY, customer_name VARCHAR(70) NOT NULL, rating TINYINT UNSIGNED NOT NULL, review_text VARCHAR(700) NOT NULL, approved TINYINT(1) NOT NULL DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX (approved, created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $unitCols = $pdo->query("SHOW COLUMNS FROM products LIKE 'unit'")->fetchAll();
  if (!$unitCols) $pdo->exec("ALTER TABLE products ADD unit VARCHAR(20) NOT NULL DEFAULT 'per_piece'");
  $pdo->exec("UPDATE products SET unit=CASE WHEN category='Cakes' THEN 'cake_size' WHEN category IN ('Sweets','Biscuits') THEN 'per_kg' ELSE 'per_piece' END WHERE unit='per_piece' AND category IN ('Cakes','Sweets','Biscuits')");
  try { $slides = $pdo->query('SELECT image,alt_text FROM menu_slides WHERE active=1 ORDER BY sort_order ASC,id ASC')->fetchAll(); } catch (Throwable $slideError) { $slides = []; }
  $items = $pdo->query("SELECT id,name,category,description,price,unit,image FROM products WHERE active=1 ORDER BY sort_order,id DESC")->fetchAll();
  try {
    $categories = $pdo->query('SELECT name FROM categories ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
  } catch (Throwable $categoryError) {
    // Older installations without the categories table can still display product categories.
    $categories = $pdo->query("SELECT DISTINCT category FROM products WHERE category <> '' ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
  }
} catch (Throwable $e) { $items = []; $categories = []; }
$wa = '923339970005';
$reviewMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
  $name = trim($_POST['review_name'] ?? '');
  $rating = (int)($_POST['review_rating'] ?? 0);
  $review = trim($_POST['review_text'] ?? '');
  $token = $_POST['review_token'] ?? '';
  if (empty($_SESSION['review_token']) || !hash_equals($_SESSION['review_token'], $token)) {
    $reviewMessage = 'Security check failed. Please refresh and try again.';
  } elseif ($name === '' || mb_strlen($name) > 70 || $rating < 1 || $rating > 5 || mb_strlen($review) < 8 || mb_strlen($review) > 700) {
    $reviewMessage = 'Please enter your name, select 1–5 stars and write a review (8–700 characters).';
  } else {
    try {
      $st = db()->prepare('INSERT INTO customer_reviews(customer_name,rating,review_text) VALUES(?,?,?)');
      $st->execute([$name, $rating, $review]);
      $_SESSION['review_token'] = bin2hex(random_bytes(32));
      header('Location: index.php?review=received#reviews');
      exit;
    } catch (Throwable $e) { $reviewMessage = 'Sorry, your review could not be submitted right now.'; }
  }
}
if (empty($_SESSION['review_token'])) $_SESSION['review_token'] = bin2hex(random_bytes(32));
if (isset($_GET['review']) && $_GET['review'] === 'received') $reviewMessage = 'Thank you! Your review has been sent for approval.';
$approvedReviews = [];
$reviewAverage = 0;
try {
  $approvedReviews = db()->query('SELECT customer_name,rating,review_text,created_at FROM customer_reviews WHERE approved=1 ORDER BY created_at DESC LIMIT 12')->fetchAll();
  if ($approvedReviews) $reviewAverage = (float)db()->query('SELECT AVG(rating) FROM customer_reviews WHERE approved=1')->fetchColumn();
} catch (Throwable $e) {}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="google-site-verification" content="cg6zX31VX0VLH-jvHYlqwdEiE6ATDvgSFT1YG7ghWzM"><meta name="description" content="Visit Bakebar Cafe in Lalamusa for fresh cakes, pastries, sweets, biscuits and fast food. Find our menu and order on WhatsApp."><link rel="canonical" href="https://bakebarcafe.wuaze.com/"><meta property="og:type" content="website"><meta property="og:title" content="Bakebar Cafe | Fresh Cakes, Sweets & Fast Food in Lalamusa"><meta property="og:description" content="Freshly made cakes, pastries, sweets, biscuits and fast food in Lalamusa. Explore the menu and order on WhatsApp."><meta property="og:url" content="https://bakebarcafe.wuaze.com/"><title>Bakebar Cafe | Fresh Cakes, Sweets & Fast Food in Lalamusa</title><script type="application/ld+json">{"@context":"https://schema.org","@type":"Bakery","name":"Bakebar Cafe","url":"https://bakebarcafe.wuaze.com/","telephone":"+92-333-9970005","description":"Fresh cakes, pastries, sweets, biscuits and fast food in Lalamusa, Pakistan.","address":{"@type":"PostalAddress","streetAddress":"Near Meezan Bank, G.T. Road","addressLocality":"Lalamusa","addressRegion":"Punjab","addressCountry":"PK"},"areaServed":{"@type":"City","name":"Lalamusa"},"priceRange":"Rs. 200 - Rs. 3500","openingHoursSpecification":{"@type":"OpeningHoursSpecification","dayOfWeek":["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday"],"opens":"06:00","closes":"01:00"},"servesCuisine":["Bakery","Cakes","Pastries","Sweets","Fast Food"],"image":"https://bakebarcafe.wuaze.com/assets/bakebar-logo.jpg","sameAs":["https://www.tiktok.com/@mohsin12abbas"]}</script><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500;1,600&display=swap" media="print" onload="this.media='all'"><link rel="stylesheet" href="assets/style.css?v=20261218-speed1"><link rel="preload" as="image" href="assets/bakebar-logo.jpg" fetchpriority="high"><style>.brand-logo{display:block!important;width:38px!important;height:38px!important;max-width:38px!important;max-height:38px!important;flex:0 0 38px!important;object-fit:contain!important;border-radius:50%}footer .brand-logo{width:38px!important;height:38px!important;flex-basis:38px!important}@media(max-width:480px){.brand-logo{width:38px!important;height:38px!important;flex-basis:38px!important}}
/* Bakebar menu photo slider */
.menu-slider{position:relative;width:min(1180px,92%);margin:24px auto 34px;overflow:hidden;border-radius:18px;background:#24170f;box-shadow:0 14px 36px rgba(55,35,22,.16)}
.menu-slider-track{display:flex;transition:transform .65s cubic-bezier(.22,.61,.36,1);will-change:transform}
.menu-slide{flex:0 0 100%;min-width:100%;aspect-ratio:16/7;display:block}
.menu-slide img{display:block;width:100%;height:100%;object-fit:contain;background:#24170f}
.menu-slider-arrow{position:absolute;top:50%;transform:translateY(-50%);width:42px;height:42px;border:1px solid rgba(255,255,255,.55);border-radius:50%;background:rgba(35,24,17,.55);color:#fff;font-size:25px;line-height:1;display:grid;place-items:center;cursor:pointer;z-index:2;backdrop-filter:blur(5px)}
.menu-slider-arrow:hover{background:rgba(101,67,47,.92)}
.menu-slider-arrow.prev{left:14px}.menu-slider-arrow.next{right:14px}
.menu-slider-dots{position:absolute;left:0;right:0;bottom:13px;display:flex;justify-content:center;gap:8px;z-index:2}
.menu-slider-dot{width:8px;height:8px;padding:0;border:0;border-radius:99px;background:rgba(255,255,255,.55);cursor:pointer;transition:all .25s}
.menu-slider-dot.active{width:23px;background:#fff}
@media(max-width:600px){.menu-slider{width:100%;margin:12px auto 22px;border-radius:0}.menu-slide{aspect-ratio:4/5}.menu-slide img{object-fit:contain}.menu-slider-arrow{width:34px;height:34px;font-size:20px}.menu-slider-arrow.prev{left:9px}.menu-slider-arrow.next{right:9px}.menu-slider-dots{bottom:9px}}
@media(prefers-reduced-motion:reduce){.menu-slider-track{transition:none}}
/* Multi-item cart and WhatsApp checkout */
.product-bottom .add-to-cart{border:0;border-radius:999px;background:#5c3828;color:#fff;padding:10px 15px;font-weight:700;font-size:13px;cursor:pointer}
.product-bottom .add-to-cart:hover,.bakebar-send-order:hover{background:#3f271d}
.bakebar-cart-launch{position:fixed;z-index:30;left:18px;bottom:20px}
.bakebar-cart-launch button{border:0;border-radius:999px;background:#24170f;color:#fff;padding:13px 19px;box-shadow:0 8px 25px #0003;font-weight:800;font-size:14px}
#cartCount{display:inline-grid;place-items:center;min-width:22px;height:22px;margin-left:5px;border-radius:50%;background:#e5b66c;color:#24170f}
.bakebar-cart-overlay{display:none;position:fixed;inset:0;z-index:1000;background:#120c09a8;padding:16px;align-items:center;justify-content:center}
.bakebar-cart-overlay.open{display:flex}
.bakebar-cart-panel{width:min(540px,100%);max-height:min(92vh,850px);overflow:auto;background:#fffaf4;color:#2a1b13;border-radius:20px;padding:22px;box-shadow:0 20px 70px #0005}
.bakebar-cart-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:15px}
.bakebar-cart-head h2{margin:0;font-size:28px}
.bakebar-cart-head .eyebrow{margin:0 0 4px}
#closeBakebarCart{border:0;background:#f0e5d9;border-radius:50%;width:38px;height:38px;font-size:26px;cursor:pointer}
.bakebar-cart-items{display:grid;gap:10px}
.cart-line{display:grid;grid-template-columns:64px minmax(0,1fr) auto;align-items:center;gap:10px;padding:12px 0;border-bottom:1px solid #eadfd4}.cart-line-photo{width:64px;height:64px;object-fit:cover;border-radius:10px;background:#eee}.cart-line-info{min-width:0}.cart-line-info strong{overflow-wrap:anywhere}.cart-line-actions{flex-wrap:wrap;justify-content:flex-end}
.cart-line strong{display:block}
.cart-line small{color:#806d5e}
.cart-line-actions{display:flex;align-items:center;gap:7px}
.cart-line-actions button{border:0;border-radius:8px;background:#eee1d4;padding:5px 10px;font-size:17px}
.cart-line-actions .remove-cart-item{font-size:12px;background:transparent;color:#a13d2c}
.cart-empty{color:#806d5e;text-align:center;padding:18px 5px}
.bakebar-cart-total{display:flex;justify-content:space-between;border-top:2px solid #d9c4ae;padding:16px 0;margin-top:12px;font-size:18px}
.bakebar-cart-total strong{font-size:21px}
.bakebar-checkout{display:grid;gap:11px}
.bakebar-checkout label{display:grid;gap:5px;font-size:13px;font-weight:700}
.bakebar-checkout input,.bakebar-checkout textarea{width:100%;box-sizing:border-box;border:1px solid #dfd0c2;border-radius:10px;background:#fff;padding:11px 12px;font:inherit;font-weight:400;color:#2a1b13}
.bakebar-send-order{border:0;border-radius:12px;background:#237b48;color:#fff;padding:14px;font-weight:800;font-size:15px;cursor:pointer}
.cart-help{margin:0;text-align:center;font-size:12px;color:#806d5e}
body.cart-open{overflow:hidden}
@media(max-width:600px){.bakebar-cart-launch{left:12px;bottom:14px}.bakebar-cart-panel{padding:17px;border-radius:16px}.bakebar-cart-overlay{padding:8px}.product-bottom .add-to-cart{padding:9px 11px}}

/* Customer reviews */
.customer-reviews{padding:58px 5%;background:#fbf6f0;color:#30221c}.reviews-inner{max-width:1180px;margin:auto}.review-average{font-weight:800;color:#8a5b32}.review-average small{display:block;font-size:11px;color:#88776e;font-weight:500}.review-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin:22px 0}.review-card,.review-form-card{background:#fff;border:1px solid #eadfd4;border-radius:15px;padding:19px}.review-stars{color:#d49a36;letter-spacing:2px;font-size:18px}.review-stars span{color:#d9c9b8}.review-card p{line-height:1.65;font-size:14px;white-space:normal}.review-card strong{font-size:13px}.reviews-empty{color:#806d5e}.review-form-card{max-width:620px;margin:28px auto 0}.review-form-card h3{margin:0 0 5px}.review-form-card>p{color:#806d5e;font-size:13px}.review-form-card form{display:grid;gap:12px}.review-form-card label{display:grid;gap:6px;font-size:13px;font-weight:700}.review-form-card input,.review-form-card select,.review-form-card textarea{width:100%;box-sizing:border-box;border:1px solid #dfd0c2;border-radius:10px;padding:12px;background:#fff;font:inherit;color:#30221c}.review-form-card .btn{border:0;cursor:pointer}.review-notice{padding:12px 15px;border-radius:10px;background:#edf5ed;color:#315f3b}.reviews-empty{padding:12px 0}@media(max-width:700px){.customer-reviews{padding:40px 16px}.review-grid{grid-template-columns:1fr}.review-card{padding:16px}}
/* Opening hours strip */
.opening-hours{display:flex;align-items:center;justify-content:center;gap:10px;padding:11px 16px;background:#f7eee5;color:#4a3022;font-size:14px;font-weight:600;text-align:center}.opening-hours .hours-dot{width:8px;height:8px;border-radius:50%;background:#2f9959;flex:0 0 8px}@media(max-width:480px){.opening-hours{font-size:12px;padding:10px 8px}}

/* Frequently asked questions */
.faq-section{padding:58px 5%;background:#fffaf5;color:#30221c}.faq-inner{max-width:900px;margin:auto}.faq-list{display:grid;gap:10px;margin-top:24px}.faq-list details{background:#fff;border:1px solid #eadfd4;border-radius:12px;padding:0 18px}.faq-list summary{cursor:pointer;list-style:none;padding:17px 30px 17px 0;font-weight:700;position:relative}.faq-list summary::-webkit-details-marker{display:none}.faq-list summary:after{content:'+';position:absolute;right:2px;top:13px;font-size:23px;color:#8a5b32}.faq-list details[open] summary:after{content:'−'}.faq-list details p{margin:0;padding:0 0 17px;color:#75645a;line-height:1.65;font-size:14px}@media(max-width:600px){.faq-section{padding:40px 16px}.faq-list summary{font-size:14px}}
</style></head><body>
<header class="top"><a class="brand" href="#"><img class="brand-logo" src="assets/bakebar-logo.jpg" alt="Bakebar Cafe logo" width="38" height="38" decoding="async"><span>BAKEBAR <small>CAFE</small></span></a><nav><a href="#menu">Menu</a><a href="#faq">FAQs</a><a href="#contact">Contact</a></nav><a class="nav-cta" href="https://wa.me/<?=$wa?>?text=Assalam%20o%20Alaikum%2C%20I%20want%20to%20place%20an%20order" target="_blank">Order on WhatsApp ↗</a></header>
<div class="opening-hours" id="bakebarOpeningHours" aria-live="polite" aria-label="Bakery opening status"><span class="hours-dot" aria-hidden="true"></span><span id="bakebarHoursText">Daily: 6:00 AM – 1:00 AM</span><strong id="bakebarOpenStatus">Checking status…</strong></div>

<?php if ($slides): ?>
<section class="menu-slider" id="menuSlider" aria-label="Bakebar Cafe menu pictures">
  <div class="menu-slider-track" id="menuSliderTrack">
    <?php foreach ($slides as $i => $slide): ?>
      <a class="menu-slide" href="#menu" aria-label="<?=htmlspecialchars($slide['alt_text'] ?: 'Bakebar Cafe menu picture', ENT_QUOTES)?>">
        <img src="<?=htmlspecialchars($slide['image'], ENT_QUOTES)?>" alt="<?=htmlspecialchars($slide['alt_text'] ?: 'Bakebar Cafe menu picture', ENT_QUOTES)?>" <?=$i === 0 ? 'fetchpriority="high"' : 'loading="lazy"'?>>
      </a>
    <?php endforeach; ?>
  </div>
  <button class="menu-slider-arrow prev" type="button" aria-label="Previous picture" id="menuSlidePrev">‹</button>
  <button class="menu-slider-arrow next" type="button" aria-label="Next picture" id="menuSlideNext">›</button>
  <div class="menu-slider-dots" id="menuSliderDots" aria-label="Choose menu picture">
    <?php foreach ($slides as $i => $slide): ?><button class="menu-slider-dot<?=$i===0?' active':''?>" type="button" aria-label="Show picture <?=$i+1?>"></button><?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<main>
<section class="menu-section" id="menu"><div class="section-head"><div><p class="eyebrow">BAKEBAR CAFE</p><h2>Our <em>Menu</em></h2></div><p>Freshly made for you.</p></div>
<div class="filters"><button class="filter active" data-filter="all">All treats</button><?php foreach ($categories as $category): ?><button class="filter" data-filter="<?=htmlspecialchars($category, ENT_QUOTES)?>"><?=htmlspecialchars($category)?></button><?php endforeach; ?></div>
<div class="products">
<?php foreach ($items as $p): ?><article class="product" data-category="<?=htmlspecialchars($p['category'], ENT_QUOTES)?>" data-product-id="<?=$p['id']?>" data-product-name="<?=htmlspecialchars($p['name'], ENT_QUOTES)?>" data-product-price="<?=htmlspecialchars((string)$p['price'], ENT_QUOTES)?>" data-product-unit="<?=htmlspecialchars($p['unit'] ?? 'per_piece', ENT_QUOTES)?>" data-product-image="<?=htmlspecialchars($p['image'] ?: 'https://images.unsplash.com/photo-1488477181946-6428a0291777?auto=format&fit=crop&w=700&q=80', ENT_QUOTES)?>"><div class="product-img"><img src="<?=htmlspecialchars($p['image'] ?: 'https://images.unsplash.com/photo-1488477181946-6428a0291777?auto=format&fit=crop&w=700&q=80', ENT_QUOTES)?>" alt="<?=htmlspecialchars($p['name'], ENT_QUOTES)?>" loading="lazy" decoding="async" width="700" height="700"></div><div class="product-info"><span><?=htmlspecialchars($p['category'])?></span><h3><?=htmlspecialchars($p['name'])?></h3><p><?=htmlspecialchars($p['description'])?></p><div class="product-bottom"><b>Rs. <?=number_format((float)$p['price'])?> <small><?=($p['unit'] ?? '')==='per_kg'?' / KG':(($p['unit'] ?? '')==='cake_size'?' / '.(preg_match('/(Half Pound|1 Pound|2 Pound)/i',$p['name'],$m)?$m[0]:'Cake'):' / Piece')?></small></b><button type="button" class="add-to-cart">Add to Cart +</button></div></div></article><?php endforeach; ?>
<?php if (!$items): ?><div class="empty"><div>✧</div><h3>Our menu is being prepared</h3><p>Please message us on WhatsApp for today's selection.</p><a class="btn" href="https://wa.me/<?=$wa?>" target="_blank">Ask for Menu ↗</a></div><?php endif; ?>
</div></section>

<!-- Multi-product WhatsApp checkout -->
<div class="bakebar-cart-launch"><button type="button" id="openBakebarCart">🛒 Cart <span id="cartCount">0</span></button></div>
<div class="bakebar-cart-overlay" id="bakebarCartOverlay" aria-hidden="true">
  <section class="bakebar-cart-panel" role="dialog" aria-modal="true" aria-labelledby="cartTitle">
    <div class="bakebar-cart-head"><div><p class="eyebrow">BAKEBAR CAFE</p><h2 id="cartTitle">Your Order</h2></div><button type="button" id="closeBakebarCart" aria-label="Close cart">×</button></div>
    <div id="bakebarCartItems" class="bakebar-cart-items"><p class="cart-empty">Your cart is empty. Add something delicious!</p></div>
    <div class="bakebar-cart-total"><span>Grand Total</span><strong id="bakebarGrandTotal">Rs. 0</strong></div>
    <form id="bakebarCheckoutForm" class="bakebar-checkout">
      <label>Your Name<input name="customerName" required maxlength="70" placeholder="Enter your name"></label>
      <label>Phone Number<input name="customerPhone" required type="tel" maxlength="20" placeholder="03XX XXXXXXX"></label>
      <label>Delivery Address<input name="customerAddress" required maxlength="220" placeholder="House, street, area, city"></label>
      <label>Order Note (optional)<textarea name="customerNote" rows="2" maxlength="250" placeholder="Any special instructions?"></textarea></label>
      <button type="submit" class="bakebar-send-order">Send Order on WhatsApp ↗</button>
      <p class="cart-help">Your order details will open in WhatsApp for confirmation.</p>
    </form>
  </section>
</div>

</div>
<section class="customer-reviews" id="reviews"><div class="reviews-inner"><div class="section-head"><div><p class="eyebrow">KIND WORDS</p><h2>Customer <em>Reviews</em></h2></div><?php if ($approvedReviews): ?><p class="review-average">★ <?=number_format($reviewAverage,1)?> / 5 <small>Customer rating</small></p><?php endif; ?></div>
<?php if ($reviewMessage): ?><p class="review-notice" role="status"><?=htmlspecialchars($reviewMessage,ENT_QUOTES,'UTF-8')?></p><?php endif; ?>
<?php if ($approvedReviews): ?><div class="review-grid"><?php foreach ($approvedReviews as $r): ?><article class="review-card"><div class="review-stars" aria-label="<?= (int)$r['rating'] ?> out of 5 stars"><?=str_repeat('★',(int)$r['rating'])?><span><?=str_repeat('☆',5-(int)$r['rating'])?></span></div><p><?=nl2br(htmlspecialchars($r['review_text'],ENT_QUOTES,'UTF-8'))?></p><strong><?=htmlspecialchars($r['customer_name'],ENT_QUOTES,'UTF-8')?></strong></article><?php endforeach; ?></div><?php else: ?><p class="reviews-empty">Be the first to share your Bakebar Cafe experience.</p><?php endif; ?>
<div class="review-form-card"><h3>Share your experience</h3><p>Your review will appear after our team approves it.</p><form method="post" action="index.php#reviews"><input type="hidden" name="review_token" value="<?=htmlspecialchars($_SESSION['review_token'],ENT_QUOTES,'UTF-8')?>"><label>Your name<input name="review_name" maxlength="70" required placeholder="Enter your name"></label><label>Your rating<select name="review_rating" required><option value="">Select stars</option><option value="5">★★★★★ — Excellent</option><option value="4">★★★★☆ — Very good</option><option value="3">★★★☆☆ — Good</option><option value="2">★★☆☆☆ — Fair</option><option value="1">★☆☆☆☆ — Poor</option></select></label><label>Your review<textarea name="review_text" minlength="8" maxlength="700" rows="4" required placeholder="Tell us about your experience..."></textarea></label><button class="btn" type="submit" name="submit_review" value="1">Submit Review</button></form></div></div></section>
<section class="faq-section" id="faq"><div class="faq-inner"><div class="section-head"><div><p class="eyebrow">NEED TO KNOW?</p><h2>Frequently Asked <em>Questions</em></h2></div></div><div class="faq-list">
<details><summary>What time is Bakebar Cafe open?</summary><p>We are open daily from 6:00 AM until 1:00 AM.</p></details>
<details><summary>How can I place an order?</summary><p>You can add items to your cart on our website and send your order request through WhatsApp. Our team will confirm your order.</p></details>
<details><summary>Where is Bakebar Cafe located?</summary><p>We are near Meezan Bank, G.T. Road, Lalamusa, Pakistan.</p></details>
<details><summary>What items are available?</summary><p>Our menu includes cakes, pastries, sweets, biscuits and fast food. Please check the menu on this website for current items and prices.</p></details>
<details><summary>Can I ask about a special order?</summary><p>Yes. Contact us on WhatsApp to discuss your request and confirm availability.</p></details>
<details><summary>How can I share feedback?</summary><p>Use the Customer Reviews section on this website to submit your rating and review. Reviews appear after approval.</p></details>
</div></div></section>
<section class="contact" id="contact"><div><p class="eyebrow">LET'S MAKE IT SWEET</p><h2>We'd love to<br><em>hear from you.</em></h2></div><div class="contact-details"><p>Have a question or a special request? Get in touch and let's make it happen.</p><p><strong>Our Location</strong><br>Near Meezan Bank, G.T. Road, Lalamusa, Pakistan.</p><a href="https://wa.me/<?=$wa?>" target="_blank">WhatsApp · 0333 9970005 ↗</a></div></section></main>

<footer><a class="brand" href="#"><img class="brand-logo" src="assets/bakebar-logo.jpg" alt="Bakebar Cafe logo"><span>BAKEBAR <small>CAFE</small></span></a><span>© <?=date('Y')?> Bakebar Cafe. Made with love.</span><a href="admin/login.php">Admin</a></footer><a class="whatsapp" href="https://wa.me/<?=$wa?>?text=Assalam%20o%20Alaikum%2C%20I%20want%20to%20place%20an%20order" target="_blank" rel="noopener" title="Order on WhatsApp" aria-label="Order on WhatsApp"><svg viewBox="0 0 32 32" aria-hidden="true" focusable="false"><path fill="currentColor" d="M16.02 3.2A12.7 12.7 0 0 0 5.1 22.35L3.3 28.9l6.72-1.76A12.7 12.7 0 1 0 16.02 3.2Zm0 23.1c-1.9 0-3.76-.5-5.38-1.45l-.39-.23-3.99 1.05 1.07-3.89-.25-.4a10.35 10.35 0 1 1 8.94 4.92Zm5.68-7.75c-.31-.16-1.84-.91-2.13-1.01-.29-.11-.5-.16-.71.16-.21.31-.81 1.01-.99 1.22-.18.21-.36.24-.67.08-.31-.16-1.31-.48-2.5-1.53-.92-.82-1.54-1.84-1.72-2.15-.18-.31-.02-.48.14-.64.14-.14.31-.36.47-.54.16-.18.21-.31.31-.52.11-.21.05-.39-.03-.55-.08-.16-.71-1.71-.97-2.34-.25-.61-.51-.53-.71-.54h-.61c-.21 0-.55.08-.84.39-.29.31-1.1 1.07-1.1 2.61s1.13 3.03 1.29 3.24c.16.21 2.22 3.39 5.38 4.75.75.32 1.34.52 1.8.66.76.24 1.45.21 1.99.13.61-.09 1.84-.75 2.1-1.48.26-.73.26-1.35.18-1.48-.08-.13-.29-.21-.6-.37Z"/></svg></a><a class="tiktok-btn" href="https://www.tiktok.com/@mohsin12abbas?_r=1&amp;_t=ZS-9C5vT6fVzA9" target="_blank" rel="noopener noreferrer" title="Follow us on TikTok" aria-label="Follow us on TikTok"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M19.6 7.1a6.8 6.8 0 0 1-4.2-1.4v8.1a6.2 6.2 0 1 1-5.4-6.1v3.3a2.9 2.9 0 1 0 2.1 2.8V2.5h3.3c.2 2.2 1.8 4 4.2 4.3v.3Z"/></svg></a><script src="assets/app.js"></script>
<script>
(function(){
  const root=document.getElementById('menuSlider');
  if(!root)return;
  const track=document.getElementById('menuSliderTrack');
  const dots=[...root.querySelectorAll('.menu-slider-dot')];
  let index=0,timer=null,startX=0;
  function show(n){
    index=(n+dots.length)%dots.length;
    track.style.transform='translateX(-'+(index*100)+'%)';
    dots.forEach((dot,i)=>dot.classList.toggle('active',i===index));
  }
  function stop(){if(timer){clearInterval(timer);timer=null;}}
  function start(){stop();if(!window.matchMedia('(prefers-reduced-motion: reduce)').matches)timer=setInterval(()=>show(index+1),4000);}
  root.querySelector('#menuSlidePrev').addEventListener('click',()=>{show(index-1);start();});
  root.querySelector('#menuSlideNext').addEventListener('click',()=>{show(index+1);start();});
  dots.forEach((dot,i)=>dot.addEventListener('click',()=>{show(i);start();}));
  root.addEventListener('mouseenter',stop);
  root.addEventListener('mouseleave',start);
  root.addEventListener('touchstart',e=>{startX=e.changedTouches[0].clientX;stop();},{passive:true});
  root.addEventListener('touchend',e=>{const dx=e.changedTouches[0].clientX-startX;if(Math.abs(dx)>45)show(index+(dx<0?1:-1));start();},{passive:true});
  document.addEventListener('visibilitychange',()=>document.hidden?stop():start());
  start();
})();
</script>
<script>
(function(){
  const cart = new Map();
  const overlay = document.getElementById('bakebarCartOverlay');
  const list = document.getElementById('bakebarCartItems');
  const count = document.getElementById('cartCount');
  const totalEl = document.getElementById('bakebarGrandTotal');
  const money = n => 'Rs. ' + Math.round(n).toLocaleString('en-PK');
  const unitLabel = unit => unit === 'per_kg' ? 'KG' : unit === 'cake_size' ? 'Cake' : 'Piece';
  function openCart(){overlay.classList.add('open');overlay.setAttribute('aria-hidden','false');document.body.classList.add('cart-open');}
  function closeCart(){overlay.classList.remove('open');overlay.setAttribute('aria-hidden','true');document.body.classList.remove('cart-open');}
  function render(){
    let total=0, units=0;
    list.innerHTML='';
    if(!cart.size){list.innerHTML='<p class="cart-empty">Your cart is empty. Add something delicious!</p>';}
    cart.forEach((item,id)=>{
      const sub=item.price*item.qty; total+=sub; units+=item.qty;
      const row=document.createElement('div'); row.className='cart-line';
      const photo=document.createElement('img'); photo.className='cart-line-photo'; photo.src=item.image; photo.alt=item.name; photo.loading='lazy';
      const info=document.createElement('div'); info.className='cart-line-info';
      const name=document.createElement('strong'); name.textContent=item.name;
      const detail=document.createElement('small'); detail.textContent=money(item.price)+' / '+unitLabel(item.unit)+' · '+money(sub);
      info.append(name,detail);
      const actions=document.createElement('div'); actions.className='cart-line-actions';
      const minus=document.createElement('button'); minus.type='button'; minus.textContent='−'; minus.setAttribute('aria-label','Decrease quantity');
      minus.addEventListener('click',()=>changeQty(id,-(item.unit==='per_kg'?0.25:1)));
      const qty=document.createElement('b'); qty.textContent=String(item.qty).replace(/(\.\d*?)0+$/,'$1').replace(/\.$/,'');
      const plus=document.createElement('button'); plus.type='button'; plus.textContent='+'; plus.setAttribute('aria-label','Increase quantity');
      plus.addEventListener('click',()=>changeQty(id,item.unit==='per_kg'?0.25:1));
      const remove=document.createElement('button'); remove.type='button'; remove.className='remove-cart-item'; remove.textContent='Remove';
      remove.addEventListener('click',()=>{cart.delete(id);render();});
      actions.append(minus,qty,plus,remove); row.append(photo,info,actions); list.append(row);
    });
    count.textContent=String(units);
    totalEl.textContent=money(total);
  }
  function changeQty(id,delta){const item=cart.get(id);if(!item)return;item.qty=Math.round((item.qty+delta)*100)/100;if(item.qty<=0)cart.delete(id);render();}
  document.querySelectorAll('.product .add-to-cart').forEach(btn=>{
    btn.addEventListener('click',()=>{
      const card=btn.closest('.product');
      const id=card.dataset.productId;
      const unit=card.dataset.productUnit||'per_piece';
      const existing=cart.get(id);
      if(existing)existing.qty+=1;
      else cart.set(id,{name:card.dataset.productName,price:Number(card.dataset.productPrice),unit,qty:unit==='per_kg'?0.25:1,image:new URL(card.dataset.productImage,window.location.href).href});
      render(); openCart();
    });
  });
  document.getElementById('openBakebarCart').addEventListener('click',openCart);
  document.getElementById('closeBakebarCart').addEventListener('click',closeCart);
  overlay.addEventListener('click',e=>{if(e.target===overlay)closeCart();});
  document.addEventListener('keydown',e=>{if(e.key==='Escape')closeCart();});
  document.getElementById('bakebarCheckoutForm').addEventListener('submit',e=>{
    e.preventDefault();
    if(!cart.size){alert('Please add at least one product to your cart.');return;}
    const form=new FormData(e.currentTarget);
    const name=String(form.get('customerName')||'').trim();
    const phone=String(form.get('customerPhone')||'').trim();
    const address=String(form.get('customerAddress')||'').trim();
    const note=String(form.get('customerNote')||'').trim();
    if(!name||!phone||!address){alert('Please enter your name, phone number and delivery address.');return;}
    let total=0;
    const lines=[ '🍰 *BAKEBAR CAFE — ORDER REQUEST*', '', 'Assalam o Alaikum! I would like to place this order:', '' ];
    let i=1;
    cart.forEach(item=>{
      const sub=item.price*item.qty; total+=sub;
      lines.push(i+'. '+item.name);
      lines.push('   Quantity: '+item.qty+' '+unitLabel(item.unit));
      lines.push('   Rate: '+money(item.price)+' / '+unitLabel(item.unit));
      lines.push('   Subtotal: '+money(sub));
      if(item.image)lines.push('   Product photo: '+item.image);
      lines.push('');
      i++;
    });
    lines.push('💰 *GRAND TOTAL: '+money(total)+'*','','👤 Customer: '+name,'📞 Phone: '+phone,'📍 Address: '+address);
    if(note)lines.push('📝 Note: '+note);
    lines.push('','Please confirm availability and order.','Thank you! ❤️');
    const url='https://wa.me/<?=$wa?>?text='+encodeURIComponent(lines.join('\n'));
    window.open(url,'_blank','noopener');
  });
  render();
})();
</script>


<script>
(function(){
  const status=document.getElementById('bakebarOpenStatus');
  const strip=document.getElementById('bakebarOpeningHours');
  if(!status||!strip)return;
  function updateStatus(){
    const parts=new Intl.DateTimeFormat('en-GB',{timeZone:'Asia/Karachi',hour:'2-digit',minute:'2-digit',hourCycle:'h23'}).formatToParts(new Date());
    const hour=Number(parts.find(p=>p.type==='hour').value);
    const minute=Number(parts.find(p=>p.type==='minute').value);
    const now=hour*60+minute;
    const isOpen=now>=360||now<60;
    status.textContent=isOpen?'OPEN NOW':'CLOSED';
    status.style.color=isOpen?'#21834b':'#b33b32';
    strip.querySelector('.hours-dot').style.background=isOpen?'#2f9959':'#b33b32';
    strip.setAttribute('aria-label',isOpen?'Bakebar Cafe is open now':'Bakebar Cafe is currently closed');
  }
  updateStatus();
  setInterval(updateStatus,30000);
})();
</script>

</body></html>