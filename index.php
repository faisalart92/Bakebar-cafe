<?php
require_once __DIR__ . '/config.php';
$items = [];
$categories = [];
$slides = [];
try {
  $pdo = db();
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
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="Fresh cakes, pastries and sweets from Bakebar Cafe."><title>Bakebar Cafe | Freshly Made Happiness</title><link rel="stylesheet" href="assets/style.css?v=20261214"><style>.brand-logo{display:block!important;width:38px!important;height:38px!important;max-width:38px!important;max-height:38px!important;flex:0 0 38px!important;object-fit:contain!important;border-radius:50%}footer .brand-logo{width:38px!important;height:38px!important;flex-basis:38px!important}@media(max-width:480px){.brand-logo{width:38px!important;height:38px!important;flex-basis:38px!important}}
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
</style></head><body>
<header class="top"><a class="brand" href="#"><img class="brand-logo" src="assets/bakebar-logo.jpg" alt="Bakebar Cafe logo"><span>BAKEBAR <small>CAFE</small></span></a><nav><a href="#menu">Menu</a><a href="cakes.php">Cakes</a><a href="sweets.php">Sweets</a><a href="pastries.php">Pastries</a><a href="biscuits.php">Biscuits</a><a href="#contact">Contact</a></nav><a class="nav-cta" href="https://wa.me/<?=$wa?>?text=Assalam%20o%20Alaikum%2C%20I%20want%20to%20place%20an%20order" target="_blank">Order on WhatsApp ↗</a></header>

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
<?php foreach ($items as $p): ?><article class="product" data-category="<?=htmlspecialchars($p['category'], ENT_QUOTES)?>"><div class="product-img"><img src="<?=htmlspecialchars($p['image'] ?: 'https://images.unsplash.com/photo-1488477181946-6428a0291777?auto=format&fit=crop&w=700&q=80', ENT_QUOTES)?>" alt="<?=htmlspecialchars($p['name'], ENT_QUOTES)?>"></div><div class="product-info"><span><?=htmlspecialchars($p['category'])?></span><h3><?=htmlspecialchars($p['name'])?></h3><p><?=htmlspecialchars($p['description'])?></p><div class="product-bottom"><b>Rs. <?=number_format((float)$p['price'])?> <small><?=($p['unit'] ?? '')==='per_kg'?' / KG':(($p['unit'] ?? '')==='cake_size'?' / '.(preg_match('/(Half Pound|1 Pound|2 Pound)/i',$p['name'],$m)?$m[0]:'Cake'):' / Piece')?></small></b><a target="_blank" href="https://wa.me/<?=$wa?>?text=<?=rawurlencode('Assalam o Alaikum, I want to order '.$p['name'].(($p['unit'] ?? '')==='per_kg'?' - 1 KG':(($p['unit'] ?? '')==='per_piece'?' - 1 Piece':'')))?>">Order ↗</a></div></div></article><?php endforeach; ?>
<?php if (!$items): ?><div class="empty"><div>✧</div><h3>Our menu is being prepared</h3><p>Please message us on WhatsApp for today's selection.</p><a class="btn" href="https://wa.me/<?=$wa?>" target="_blank">Ask for Menu ↗</a></div><?php endif; ?>
</div></section>

<div class="ad-slot" style="max-width:100%;overflow:hidden;margin:28px auto;text-align:center;padding:12px 0" aria-label="Advertisement">
  <script async fetchpriority="high" data-cfasync="false" src="https://bauval.org/21/11206f39e5991d4483ed7ac55187c424"></script>
  <div id="container-11206f39e5991d4483ed7ac55187c424"></div>
</div>
<section class="contact" id="contact"><div><p class="eyebrow">LET'S MAKE IT SWEET</p><h2>We'd love to<br><em>hear from you.</em></h2></div><div class="contact-details"><p>Have a question or a special request? Get in touch and let's make it happen.</p><p><strong>Our Location</strong><br>Near Meezan Bank, G.T. Road, Lalamusa, Pakistan.</p><a href="https://wa.me/<?=$wa?>" target="_blank">WhatsApp · 0333 9970005 ↗</a></div></section></main>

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
<footer><a class="brand" href="#"><img class="brand-logo" src="assets/bakebar-logo.jpg" alt="Bakebar Cafe logo"><span>BAKEBAR <small>CAFE</small></span></a><span>© <?=date('Y')?> Bakebar Cafe. Made with love.</span><a href="admin/login.php">Admin</a></footer><a class="whatsapp" href="https://wa.me/<?=$wa?>?text=Assalam%20o%20Alaikum%2C%20I%20want%20to%20place%20an%20order" target="_blank" rel="noopener" title="Order on WhatsApp" aria-label="Order on WhatsApp"><svg viewBox="0 0 32 32" aria-hidden="true" focusable="false"><path fill="currentColor" d="M16.02 3.2A12.7 12.7 0 0 0 5.1 22.35L3.3 28.9l6.72-1.76A12.7 12.7 0 1 0 16.02 3.2Zm0 23.1c-1.9 0-3.76-.5-5.38-1.45l-.39-.23-3.99 1.05 1.07-3.89-.25-.4a10.35 10.35 0 1 1 8.94 4.92Zm5.68-7.75c-.31-.16-1.84-.91-2.13-1.01-.29-.11-.5-.16-.71.16-.21.31-.81 1.01-.99 1.22-.18.21-.36.24-.67.08-.31-.16-1.31-.48-2.5-1.53-.92-.82-1.54-1.84-1.72-2.15-.18-.31-.02-.48.14-.64.14-.14.31-.36.47-.54.16-.18.21-.31.31-.52.11-.21.05-.39-.03-.55-.08-.16-.71-1.71-.97-2.34-.25-.61-.51-.53-.71-.54h-.61c-.21 0-.55.08-.84.39-.29.31-1.1 1.07-1.1 2.61s1.13 3.03 1.29 3.24c.16.21 2.22 3.39 5.38 4.75.75.32 1.34.52 1.8.66.76.24 1.45.21 1.99.13.61-.09 1.84-.75 2.1-1.48.26-.73.26-1.35.18-1.48-.08-.13-.29-.21-.6-.37Z"/></svg></a><a class="tiktok-btn" href="https://www.tiktok.com/@mohsin12abbas?_r=1&amp;_t=ZS-9C5vT6fVzA9" target="_blank" rel="noopener noreferrer" title="Follow us on TikTok" aria-label="Follow us on TikTok"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M19.6 7.1a6.8 6.8 0 0 1-4.2-1.4v8.1a6.2 6.2 0 1 1-5.4-6.1v3.3a2.9 2.9 0 1 0 2.1 2.8V2.5h3.3c.2 2.2 1.8 4 4.2 4.3v.3Z"/></svg></a><script src="assets/app.js"></script>
<script data-cfasync="false" src="https://bauval.org/14/873bfbc76cc426c2b45d357b54fce186"></script>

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

</body></html>