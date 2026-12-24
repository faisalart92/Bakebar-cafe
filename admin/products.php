<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config.php';
$pdo = db();
$pdo->exec("CREATE TABLE IF NOT EXISTS categories (id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(60) NOT NULL UNIQUE,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("INSERT IGNORE INTO categories(name) SELECT DISTINCT category FROM products WHERE category <> ''");
$cols=$pdo->query("SHOW COLUMNS FROM products LIKE 'unit'")->fetchAll();
if (!$cols) $pdo->exec("ALTER TABLE products ADD unit VARCHAR(20) NOT NULL DEFAULT 'per_piece'");
$pdo->exec("UPDATE products SET unit=CASE WHEN category='Cakes' THEN 'cake_size' WHEN category IN ('Sweets','Biscuits') THEN 'per_kg' ELSE 'per_piece' END WHERE unit='per_piece' AND category IN ('Cakes','Sweets','Biscuits')");
$pdo->exec("INSERT IGNORE INTO categories(name) VALUES('Biscuits')");
$st=$pdo->prepare("SELECT COUNT(*) FROM products WHERE category='Biscuits'"); $st->execute();
if ((int)$st->fetchColumn()===0) { $st=$pdo->prepare("INSERT INTO products(name,category,description,price,unit,active) VALUES(?,?,?,?,?,1)"); $st->execute(['Assorted Biscuits','Biscuits','Fresh assorted biscuits. Price per kilogram.',2800,'per_kg']); }
$msg=''; $error='';
if ($_SERVER['REQUEST_METHOD']==='POST' && !admin_csrf_valid()) $error='Security check failed. Refresh and try again.';
if ($_SERVER['REQUEST_METHOD']==='POST' && admin_csrf_valid()) {
 if (isset($_POST['delete'])) { $st=$pdo->prepare('DELETE FROM products WHERE id=?'); $st->execute([(int)$_POST['delete']]); $msg='Product deleted.'; }
 else {
  $id=(int)($_POST['id']??0); $name=trim($_POST['name']??''); $cat=trim($_POST['category']??''); $desc=trim($_POST['description']??''); $price=(float)($_POST['price']??0); $unit=$_POST['unit']??'per_piece';
  if (!in_array($unit,['cake_size','per_kg','per_piece'],true)) $unit='per_piece';
  $image=trim($_POST['image']??''); $active=isset($_POST['active'])?1:0;
  $st=$pdo->prepare('SELECT COUNT(*) FROM categories WHERE name=?'); $st->execute([$cat]);
  if (!$name || (int)$st->fetchColumn()!==1 || $price<0) $error='Please check product details and select a valid category.';
  else {
   if (!empty($_FILES['photo']['name'])) {
    $f=$_FILES['photo']; $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']); $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??'';
    if (!$ext || $f['size']>3*1024*1024) $error='Use JPG, PNG or WEBP image under 3MB.';
    else { $dir=__DIR__.'/../uploads'; if(!is_dir($dir)) mkdir($dir,0755,true); $file='item_'.bin2hex(random_bytes(8)).'.'.$ext; if(move_uploaded_file($f['tmp_name'],$dir.'/'.$file)) $image='uploads/'.$file; else $error='Image upload failed.'; }
   }
   if (!$error) {
    if ($id) { $st=$pdo->prepare('UPDATE products SET name=?,category=?,description=?,price=?,unit=?,image=?,active=? WHERE id=?'); $st->execute([$name,$cat,$desc,$price,$unit,$image,$active,$id]); }
    else { $st=$pdo->prepare('INSERT INTO products(name,category,description,price,unit,image,active) VALUES(?,?,?,?,?,?,?)'); $st->execute([$name,$cat,$desc,$price,$unit,$image,$active]); }
    $msg='Product saved successfully.';
   }
  }
 }
}
$categories=$pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$edit=null; if(isset($_GET['edit'])) { $st=$pdo->prepare('SELECT * FROM products WHERE id=?'); $st->execute([(int)$_GET['edit']]); $edit=$st->fetch(); }
$products=$pdo->query('SELECT * FROM products ORDER BY id DESC')->fetchAll();
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Products | Bakebar Admin</title>
<link rel="stylesheet" href="admin-pro.css?v=20261224"><link rel="stylesheet" href="../assets/style.css?v=20261213"></head><body class="admin-bg"><main class="admin-wrap">
<header class="admin-head"><div><p class="eyebrow">BAKEBAR CAFE</p><h1>Products</h1><p>Add, edit, hide and manage menu prices.</p></div><a class="text-link" href="logout.php">Log out ↗</a></header>
<nav class="bb-sidebar"><a href="index.php">Dashboard</a><a href="products.php" class="active">Products</a><a href="categories.php">Categories</a><a href="slides.php">Homepage Slides</a><a href="orders.php">Orders</a><a href="reviews.php">Reviews</a><a href="cake-templates.php">Cake Templates</a><a href="custom-cake-orders.php">Custom Cake Orders</a><a href="../index.php">View Website</a><a href="logout.php">Log out</a></nav>
<?php if($msg):?><p class="success"><?=htmlspecialchars($msg)?></p><?php endif;?><?php if($error):?><p class="error"><?=htmlspecialchars($error)?></p><?php endif;?>
<section class="admin-card" id="product-form"><h2><?=$edit?'Edit product':'＋ Add product'?></h2><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=htmlspecialchars(admin_csrf_token(),ENT_QUOTES)?>"><input type="hidden" name="id" value="<?=htmlspecialchars($edit['id']??'')?>">
<label>Product name<input name="name" required value="<?=htmlspecialchars($edit['name']??'')?>"></label>
<label>Category<select name="category" required><?php foreach($categories as $c):?><option value="<?=htmlspecialchars($c['name'])?>" <?=($c['name']===($edit['category']??($categories[0]['name']??'')))?'selected':''?>><?=htmlspecialchars($c['name'])?></option><?php endforeach;?></select></label>
<label>Description<textarea name="description"><?=htmlspecialchars($edit['description']??'')?></textarea></label>
<label>Price (PKR)<input type="number" name="price" min="0" step="1" required value="<?=htmlspecialchars($edit['price']??'')?>"></label>
<label>Price type<select name="unit" required><option value="cake_size" <?=($edit['unit']??'')==='cake_size'?'selected':''?>>Cake size (pound)</option><option value="per_kg" <?=($edit['unit']??'')==='per_kg'?'selected':''?>>Per KG</option><option value="per_piece" <?=($edit['unit']??'')==='per_piece'?'selected':''?>>Per Piece</option></select></label>
<label>Image URL (optional)<input name="image" value="<?=htmlspecialchars($edit['image']??'')?>"></label><label>Or upload image (JPG/PNG/WEBP, max 3MB)<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
<label class="check"><input type="checkbox" name="active" <?=!isset($edit['active'])||$edit['active']?'checked':''?>> Show on website</label><button class="btn">Save product</button> <?php if($edit):?><a class="text-link" href="products.php">Cancel</a><?php endif;?></form></section>
<section class="admin-card"><div class="admin-section-title"><div><h2>All products (<?=count($products)?>)</h2><p class="muted">Search or filter your menu.</p></div></div>
<div class="admin-filters"><input id="productSearch" type="search" placeholder="Search product..." aria-label="Search products"><select id="categoryFilter"><option value="">All categories</option><?php foreach($categories as $c):?><option value="<?=htmlspecialchars($c['name'],ENT_QUOTES)?>"><?=htmlspecialchars($c['name'])?></option><?php endforeach;?></select><select id="statusFilter"><option value="">All status</option><option value="1">Visible</option><option value="0">Hidden</option></select><span id="productResultCount"><?=count($products)?> items</span></div>
<div class="table-scroll"><table id="productsTable"><tr><th>Product</th><th>Category</th><th>Price</th><th>Rate</th><th>Actions</th></tr><?php foreach($products as $p):?><tr data-search="<?=htmlspecialchars(mb_strtolower($p['name'].' '.$p['description']),ENT_QUOTES)?>" data-category="<?=htmlspecialchars($p['category'],ENT_QUOTES)?>" data-active="<?=((int)$p['active']===1)?'1':'0'?>"><td><?=htmlspecialchars($p['name'])?></td><td><?=htmlspecialchars($p['category'])?></td><td>Rs. <?=number_format((float)$p['price'])?></td><td><?=($p['unit']??'')==='per_kg'?'Per KG':(($p['unit']??'')==='cake_size'?'Per Pound':'Per Piece')?></td><td><a href="?edit=<?=$p['id']?>">Edit</a> · <form class="inline" method="post" onsubmit="return confirm('Delete this product?')"><input type="hidden" name="csrf" value="<?=htmlspecialchars(admin_csrf_token(),ENT_QUOTES)?>"><button class="danger" name="delete" value="<?=$p['id']?>">Delete</button></form></td></tr><?php endforeach;?></table></div><p id="noProductResults" class="admin-no-results" hidden>No matching products.</p></section></main>
<script>(function(){const s=document.getElementById('productSearch'),c=document.getElementById('categoryFilter'),v=document.getElementById('statusFilter'),rows=[...document.querySelectorAll('#productsTable tr[data-search]')],count=document.getElementById('productResultCount'),empty=document.getElementById('noProductResults');function filter(){let n=0;rows.forEach(r=>{const ok=(r.dataset.search||'').includes(s.value.trim().toLowerCase())&&(!c.value||r.dataset.category===c.value)&&(!v.value||r.dataset.active===v.value);r.hidden=!ok;if(ok)n++;});count.textContent=n+' of '+rows.length+' items';empty.hidden=n!==0;}[s,c,v].forEach(e=>e.addEventListener(e===s?'input':'change',filter));})();</script></body></html>