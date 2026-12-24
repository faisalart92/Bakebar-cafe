<?php
require_once __DIR__ . '/auth.php';
if (empty($_SESSION['admin_id'])) { header('Location: login.php'); exit; }
require_once __DIR__ . '/../config.php';
$pdo = db();
$pdo->exec("CREATE TABLE IF NOT EXISTS menu_slides (
  id INT AUTO_INCREMENT PRIMARY KEY,
  image VARCHAR(255) NOT NULL,
  alt_text VARCHAR(180) NOT NULL DEFAULT '',
  active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
if (empty($_SESSION['slide_csrf'])) $_SESSION['slide_csrf'] = bin2hex(random_bytes(32));
$csrf = $_SESSION['slide_csrf'];
$msg = ''; $error = '';
$dir = __DIR__ . '/../uploads/menu-slides';
if (!is_dir($dir)) @mkdir($dir, 0755, true);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
    $error = 'Security check failed. Refresh and try again.';
  } elseif (isset($_POST['upload_slide'])) {
    $alt = trim($_POST['alt_text'] ?? '');
    if (!isset($_FILES['slide_image']) || $_FILES['slide_image']['error'] !== UPLOAD_ERR_OK) {
      $error = 'Please choose a picture to upload.';
    } else {
      $f = $_FILES['slide_image'];
      $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
      $ext = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime] ?? '';
      $dimensions = @getimagesize($f['tmp_name']);
      if (!$ext || $f['size'] > 5 * 1024 * 1024 || !$dimensions) {
        $error = 'Use a valid JPG, PNG or WEBP picture under 5MB.';
      } elseif ($alt === '' || mb_strlen($alt) > 180) {
        $error = 'Please enter a short picture title (up to 180 characters).';
      } else {
        $file = 'slide_' . bin2hex(random_bytes(12)) . '.' . $ext;
        if (move_uploaded_file($f['tmp_name'], $dir . '/' . $file)) {
          $count = (int)$pdo->query('SELECT COALESCE(MAX(sort_order),0)+1 FROM menu_slides')->fetchColumn();
          $st = $pdo->prepare('INSERT INTO menu_slides(image,alt_text,sort_order) VALUES(?,?,?)');
          $st->execute(['uploads/menu-slides/' . $file, $alt, $count]);
          $msg = 'Picture uploaded. It is now available on the homepage slider.';
        } else $error = 'Upload failed. Check uploads folder permissions.';
      }
    }
  } elseif (isset($_POST['delete_slide'])) {
    $id = (int)$_POST['delete_slide'];
    $st = $pdo->prepare('SELECT image FROM menu_slides WHERE id=?');
    $st->execute([$id]); $path = $st->fetchColumn();
    if ($path) {
      $base = basename($path);
      if (str_starts_with($base, 'slide_')) @unlink($dir . '/' . $base);
      $st = $pdo->prepare('DELETE FROM menu_slides WHERE id=?'); $st->execute([$id]);
      $msg = 'Picture removed.';
    }
  } elseif (isset($_POST['toggle_slide'])) {
    $st = $pdo->prepare('UPDATE menu_slides SET active=IF(active=1,0,1) WHERE id=?');
    $st->execute([(int)$_POST['toggle_slide']]); $msg = 'Picture visibility updated.';
  } elseif (isset($_POST['save_order']) && isset($_POST['order']) && is_array($_POST['order'])) {
    $st = $pdo->prepare('UPDATE menu_slides SET sort_order=? WHERE id=?');
    foreach ($_POST['order'] as $id => $order) $st->execute([max(0,min(999,(int)$order)),(int)$id]);
    $msg = 'Slider order saved.';
  }
}
$slides = $pdo->query('SELECT * FROM menu_slides ORDER BY sort_order ASC,id ASC')->fetchAll();
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Manage Homepage Slider | Bakebar Cafe</title>
<link rel="stylesheet" href="admin-pro.css?v=20261224"><link rel="stylesheet" href="../assets/style.css?v=20261213"></head>
<body class="admin-bg"><main class="admin-wrap">
<header class="admin-head"><div><p class="eyebrow">BAKEBAR CAFE</p><h1>Homepage slider</h1><p>Manage the menu pictures shown above your website menu.</p></div><a class="text-link" href="index.php">← Admin dashboard</a></header>
<nav class="bb-sidebar"><a href="index.php">Dashboard</a><a href="products.php">Products</a><a href="categories.php">Categories</a><a href="slides.php" class="active">Homepage Slides</a><a href="orders.php">Orders</a><a href="reviews.php">Reviews</a><a href="cake-templates.php">Cake Templates</a><a href="custom-cake-orders.php">Custom Cake Orders</a><a href="../index.php">View Website</a><a href="logout.php">Log out</a></nav>
<?php if ($msg): ?><p class="success"><?=htmlspecialchars($msg)?></p><?php endif; ?>
<?php if ($error): ?><p class="error"><?=htmlspecialchars($error)?></p><?php endif; ?>
<section class="admin-card" id="add-slide"><h2>＋ Add slider picture</h2><p class="muted">Recommended: use your menu poster images. JPG, PNG or WEBP, maximum 5MB each.</p>
<form method="post" enctype="multipart/form-data" class="slide-upload"><input type="hidden" name="csrf" value="<?=htmlspecialchars($csrf)?>">
<label class="full">Choose picture<input type="file" name="slide_image" accept="image/jpeg,image/png,image/webp" required></label>
<label class="full">Picture title<input name="alt_text" maxlength="180" placeholder="e.g. Pizza Menu" required></label>
<div class="full"><button class="btn" name="upload_slide" value="1">Upload Picture</button></div></form></section>
<section class="admin-card"><h2>Slider pictures (<?=count($slides)?>)</h2>
<?php if (!$slides): ?><p class="muted">No pictures uploaded yet. Upload your five menu posters above to activate the homepage slider.</p><?php else: ?>
<form method="post"><input type="hidden" name="csrf" value="<?=htmlspecialchars($csrf)?>"><div class="slide-grid">
<?php foreach ($slides as $s): ?><article class="slide-card"><img src="../<?=htmlspecialchars($s['image'],ENT_QUOTES)?>" alt="<?=htmlspecialchars($s['alt_text'],ENT_QUOTES)?>"><div class="slide-card-body"><strong><?=htmlspecialchars($s['alt_text'])?></strong><label>Display order<input type="number" name="order[<?=$s['id']?>]" min="0" max="999" value="<?=$s['sort_order']?>"></label><p class="muted"><?= $s['active'] ? 'Visible on website' : 'Hidden from website' ?></p><div class="slide-card-actions"><button type="submit" formaction="slides.php" name="toggle_slide" value="<?=$s['id']?>"> <?=$s['active']?'Hide':'Show'?> </button><button type="submit" name="delete_slide" value="<?=$s['id']?>" class="danger" onclick="return confirm('Remove this picture?')">Delete</button></div></div></article><?php endforeach; ?>
</div><input type="hidden" name="save_order" value="1"><button class="btn" type="submit" style="margin-top:18px">Save Picture Order</button></form><?php endif; ?>
</section><a class="text-link" href="../index.php">← View website</a></main></body></html>