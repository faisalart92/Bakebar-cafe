<?php
session_start();
if (empty($_SESSION['admin_id'])) { header('Location: login.php'); exit; }
require_once __DIR__ . '/../config.php';
$pdo = db();
$pdo->exec("CREATE TABLE IF NOT EXISTS categories (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(60) NOT NULL UNIQUE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("INSERT IGNORE INTO categories(name) SELECT DISTINCT category FROM products WHERE category <> ''");
$total = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$visible = (int)$pdo->query('SELECT COUNT(*) FROM products WHERE active=1')->fetchColumn();
$hidden = max(0, $total - $visible);
$cats = (int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
$slides = 0;
try { $slides = (int)$pdo->query('SELECT COUNT(*) FROM menu_slides')->fetchColumn(); } catch (Throwable $e) {}
$adminName = htmlspecialchars($_SESSION['admin_name'] ?? 'Admin', ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard | Bakebar Cafe</title>
<style>
:root{--ink:#34231d;--muted:#8b766b;--cream:#fbf7f1;--paper:#fffdfa;--line:#eee3d8;--brown:#754735;--gold:#c99b62;--green:#54765c}
*{box-sizing:border-box}body{margin:0;background:var(--cream);color:var(--ink);font-family:Inter,system-ui,-apple-system,Segoe UI,sans-serif}
.shell{min-height:100vh;display:grid;grid-template-columns:248px 1fr}.side{background:#38251e;color:#fff8f0;padding:28px 18px;display:flex;flex-direction:column;gap:28px}
.brand{padding:5px 12px 22px;border-bottom:1px solid #ffffff20}.brand-mark{width:44px;height:44px;border-radius:14px;background:#c99b62;color:#38251e;display:grid;place-items:center;font-weight:900;font-size:22px;margin-bottom:14px}.brand b{display:block;font-size:17px;letter-spacing:.5px}.brand small{display:block;color:#d5bca9;font-size:10px;letter-spacing:2px;margin-top:5px}
.nav-label{font-size:10px;letter-spacing:1.8px;color:#bca394;padding:0 12px;margin-bottom:9px}.nav{display:grid;gap:7px}.nav a{display:flex;align-items:center;gap:12px;padding:12px;border-radius:11px;color:#f5e8dc;text-decoration:none;font-size:13px}.nav a:hover,.nav a.active{background:#ffffff17;color:#fff}.nav .ico{width:22px;text-align:center;font-size:17px}.side-bottom{margin-top:auto;border-top:1px solid #ffffff20;padding:17px 10px 0;color:#d5bca9;font-size:12px;line-height:1.6}
.main{padding:30px clamp(18px,4vw,54px);max-width:1500px;width:100%;margin:auto}.top{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:28px}.crumb{font-size:11px;color:var(--muted);letter-spacing:1.5px;text-transform:uppercase}.top h1{font-size:clamp(25px,3vw,34px);margin:7px 0 5px;letter-spacing:-1px}.sub{color:var(--muted);font-size:13px;margin:0}.top-actions{display:flex;gap:10px;align-items:center}.pill{padding:10px 14px;background:var(--paper);border:1px solid var(--line);border-radius:12px;font-size:12px;color:var(--ink);text-decoration:none}.pill.primary{background:var(--brown);border-color:var(--brown);color:white}
.welcome{background:linear-gradient(115deg,#6d4433,#94684d);border-radius:19px;padding:25px 28px;color:#fff8f0;display:flex;justify-content:space-between;align-items:center;gap:20px;margin-bottom:22px;overflow:hidden}.welcome h2{font-size:22px;margin:0 0 7px}.welcome p{font-size:13px;color:#f0dfd2;margin:0}.welcome .stamp{font-size:58px;opacity:.25;line-height:1}
.stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:27px}.stat{background:var(--paper);border:1px solid var(--line);border-radius:16px;padding:19px}.stat-top{display:flex;justify-content:space-between;align-items:center;color:var(--muted);font-size:12px}.stat-icon{width:34px;height:34px;border-radius:11px;background:#f5ece2;display:grid;place-items:center;font-size:16px}.stat strong{display:block;font-size:29px;margin:13px 0 3px;letter-spacing:-1px}.stat small{color:var(--muted);font-size:11px}
.section-head{display:flex;justify-content:space-between;align-items:end;margin:28px 0 13px}.section-head h2{font-size:17px;margin:0}.section-head p{font-size:12px;color:var(--muted);margin:5px 0 0}
.modules{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.module{display:flex;gap:16px;align-items:center;background:var(--paper);border:1px solid var(--line);border-radius:16px;padding:19px;text-decoration:none;color:var(--ink);transition:.18s}.module:hover{transform:translateY(-2px);border-color:#d8b995;box-shadow:0 9px 24px #573b2410}.module-icon{flex:0 0 48px;width:48px;height:48px;border-radius:14px;background:#f4e9dd;display:grid;place-items:center;font-size:22px}.module h3{font-size:14px;margin:0 0 5px}.module p{font-size:11px;color:var(--muted);margin:0;line-height:1.5}.arrow{margin-left:auto;color:var(--gold);font-size:19px}
.footer-note{margin-top:22px;padding:15px 17px;background:#f2ebe2;border-radius:13px;color:#79675c;font-size:12px;line-height:1.6}
@media(max-width:850px){.shell{grid-template-columns:1fr}.side{padding:14px 15px;gap:12px}.brand{display:flex;align-items:center;gap:12px;padding:0 4px 12px}.brand-mark{margin:0;width:38px;height:38px}.brand small{margin-top:2px}.nav-label,.side-bottom{display:none}.nav{display:flex;overflow-x:auto;padding-bottom:2px}.nav a{white-space:nowrap;padding:10px 12px}.main{padding:22px 16px}.stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:480px){.top{align-items:flex-start}.top-actions .pill:first-child{display:none}.welcome{padding:20px}.welcome .stamp{font-size:42px}.modules{grid-template-columns:1fr}.stat{padding:15px}.stat strong{font-size:25px}}
</style>
</head>
<body>
<div class="shell">
<aside class="side">
  <div class="brand"><div class="brand-mark">B</div><div><b>BAKEBAR CAFE</b><small>ADMINISTRATION</small></div></div>
  <div><div class="nav-label">WORKSPACE</div><nav class="nav">
    <a class="active" href="index.php"><span class="ico">▦</span>Dashboard</a>
    <a href="products.php"><span class="ico">▤</span>Products</a>
    <a href="categories.php"><span class="ico">▧</span>Categories</a>
    <a href="slides.php"><span class="ico">▣</span>Homepage Slider</a>
    <a href="../index.php" target="_blank"><span class="ico">↗</span>View Website</a>
  </nav></div>
  <div class="side-bottom">Bakebar Cafe<br>Management Panel<br><span style="color:#c99b62">Premium Admin</span></div>
</aside>
<main class="main">
  <header class="top"><div><div class="crumb">BAKEBAR CAFE / OVERVIEW</div><h1>Dashboard</h1><p class="sub">Welcome back, <?= $adminName ?>. Here's your website overview.</p></div><div class="top-actions"><a class="pill" href="../index.php" target="_blank">View store ↗</a><a class="pill primary" href="logout.php">Log out</a></div></header>
  <section class="welcome"><div><h2>Your bakery, beautifully managed.</h2><p>Manage menu items, categories and homepage visuals from one place.</p></div><div class="stamp">✦</div></section>
  <section class="stats">
    <article class="stat"><div class="stat-top"><span>Total Products</span><span class="stat-icon">▤</span></div><strong><?=number_format($total)?></strong><small>All menu items</small></article>
    <article class="stat"><div class="stat-top"><span>Visible Products</span><span class="stat-icon">◉</span></div><strong><?=number_format($visible)?></strong><small>Shown to customers</small></article>
    <article class="stat"><div class="stat-top"><span>Hidden Products</span><span class="stat-icon">◌</span></div><strong><?=number_format($hidden)?></strong><small>Currently not displayed</small></article>
    <article class="stat"><div class="stat-top"><span>Categories</span><span class="stat-icon">▧</span></div><strong><?=number_format($cats)?></strong><small>Menu sections</small></article>
  </section>
  <div class="section-head"><div><h2>Manage your website</h2><p>Choose a section to get started.</p></div></div>
  <section class="modules">
    <a class="module" href="products.php"><span class="module-icon">🧁</span><span><h3>Products Management</h3><p>Add, edit prices, update weights and control product visibility.</p></span><span class="arrow">›</span></a>
    <a class="module" href="categories.php"><span class="module-icon">▦</span><span><h3>Categories Management</h3><p>Create, rename and organize your menu categories.</p></span><span class="arrow">›</span></a>
    <a class="module" href="slides.php"><span class="module-icon">▣</span><span><h3>Homepage Slider</h3><p>Upload, reorder, hide or remove homepage slider pictures.</p></span><span class="arrow">›</span></a>
    <a class="module" href="../index.php" target="_blank"><span class="module-icon">🌐</span><span><h3>Open Live Website</h3><p>Preview the customer-facing Bakebar Cafe website.</p></span><span class="arrow">›</span></a>
  </section>
  <div class="footer-note">Slider images saved: <strong><?=number_format($slides)?></strong> &nbsp;·&nbsp; Tip: Keep product names, prices and category details updated so customers always see the latest menu.</div>
</main>
</div>
</body></html>