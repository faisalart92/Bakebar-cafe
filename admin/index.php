<?php
session_start();
if (empty($_SESSION['admin_id'])) { header('Location: login.php'); exit; }
require_once __DIR__ . '/../config.php';
$pdo = db();
$cols = $pdo->query("SHOW COLUMNS FROM products LIKE 'unit'")->fetchAll();
if (!$cols) $pdo->exec("ALTER TABLE products ADD unit VARCHAR(20) NOT NULL DEFAULT 'per_piece'");
$pdo->exec("UPDATE products SET unit=CASE WHEN category='Cakes' THEN 'cake_size' WHEN category IN ('Sweets','Biscuits') THEN 'per_kg' ELSE 'per_piece' END WHERE unit='per_piece' AND category IN ('Cakes','Sweets','Biscuits')");
$pdo->exec("INSERT IGNORE INTO categories(name) VALUES('Biscuits')");
$st = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category='Biscuits'");
$st->execute();
if ((int)$st->fetchColumn() === 0) { $st=$pdo->prepare("INSERT INTO products(name,category,description,price,unit,active) VALUES(?,?,?,?,?,1)"); $st->execute(['Assorted Biscuits','Biscuits','Fresh assorted biscuits. Price per kilogram.',2800,'per_kg']); }
$msg = '';
$error = '';

/* Upgrade existing installations: create a category table and import current categories. */
$pdo->exec("CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("INSERT IGNORE INTO categories(name) SELECT DISTINCT category FROM products WHERE category <> ''");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['category_add'])) {
        $categoryName = trim($_POST['category_name'] ?? '');
        if ($categoryName === '' || mb_strlen($categoryName) > 60) {
            $error = 'Category name is required (maximum 60 characters).';
        } else {
            try {
                $st = $pdo->prepare('INSERT INTO categories(name) VALUES(?)');
                $st->execute([$categoryName]);
                $msg = 'Category added successfully.';
            } catch (PDOException $e) {
                $error = 'This category already exists, or could not be added.';
            }
        }
    } elseif (isset($_POST['category_rename'])) {
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $categoryName = trim($_POST['category_name'] ?? '');
        if ($categoryName === '' || mb_strlen($categoryName) > 60) {
            $error = 'Enter a category name (maximum 60 characters).';
        } else {
            try {
                $pdo->beginTransaction();
                $st = $pdo->prepare('SELECT name FROM categories WHERE id=?');
                $st->execute([$categoryId]);
                $oldName = $st->fetchColumn();
                if (!$oldName) throw new RuntimeException('Category not found.');
                $st = $pdo->prepare('UPDATE categories SET name=? WHERE id=?');
                $st->execute([$categoryName, $categoryId]);
                $st = $pdo->prepare('UPDATE products SET category=? WHERE category=?');
                $st->execute([$categoryName, $oldName]);
                $pdo->commit();
                $msg = 'Category renamed successfully.';
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = 'Could not rename category. The name may already exist.';
            }
        }
    } elseif (isset($_POST['category_delete'])) {
        $categoryId = (int)$_POST['category_delete'];
        $st = $pdo->prepare('SELECT name FROM categories WHERE id=?');
        $st->execute([$categoryId]);
        $categoryName = $st->fetchColumn();
        if (!$categoryName) {
            $error = 'Category not found.';
        } else {
            $st = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category=?');
            $st->execute([$categoryName]);
            if ((int)$st->fetchColumn() > 0) {
                $error = 'This category has products. Move or delete those products before deleting the category.';
            } else {
                $st = $pdo->prepare('DELETE FROM categories WHERE id=?');
                $st->execute([$categoryId]);
                $msg = 'Category deleted.';
            }
        }
    } elseif (isset($_POST['delete'])) {
        $st = $pdo->prepare('DELETE FROM products WHERE id=?');
        $st->execute([(int)$_POST['delete']]);
        $msg = 'Product deleted.';
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $cat = trim($_POST['category'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $unit = $_POST['unit'] ?? 'per_piece';
        if (!in_array($unit, ['cake_size','per_kg','per_piece'], true)) $unit = 'per_piece';
        $image = trim($_POST['image'] ?? '');
        $active = isset($_POST['active']) ? 1 : 0;
        $st = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE name=?');
        $st->execute([$cat]);
        if (!$name || (int)$st->fetchColumn() !== 1 || $price < 0) {
            $error = 'Please check product details and select a valid category.';
        } else {
            if (!empty($_FILES['photo']['name'])) {
                $f = $_FILES['photo'];
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
                $ext = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp'][$mime] ?? '';
                if (!$ext || $f['size'] > 3 * 1024 * 1024) {
                    $error = 'Use JPG, PNG or WEBP image under 3MB.';
                } else {
                    $dir = __DIR__ . '/../uploads';
                    if (!is_dir($dir)) mkdir($dir, 0755, true);
                    $file = 'item_' . bin2hex(random_bytes(8)) . '.' . $ext;
                    if (move_uploaded_file($f['tmp_name'], $dir . '/' . $file)) $image = 'uploads/' . $file;
                    else $error = 'Image upload failed.';
                }
            }
            if (!$error) {
                if ($id) {
                    $st = $pdo->prepare('UPDATE products SET name=?,category=?,description=?,price=?,unit=?,image=?,active=? WHERE id=?');
                    $st->execute([$name, $cat, $desc, $price, $unit, $image, $active, $id]);
                } else {
                    $st = $pdo->prepare('INSERT INTO products(name,category,description,price,unit,image,active) VALUES(?,?,?,?,?,?,?)');
                    $st->execute([$name, $cat, $desc, $price, $unit, $image, $active]);
                }
                $msg = 'Menu saved.';
            }
        }
    }
}
$categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$edit = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM products WHERE id=?');
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch();
}
$products = $pdo->query('SELECT * FROM products ORDER BY id DESC')->fetchAll();
$totalProducts = count($products);
$activeProducts = count(array_filter($products, fn($p) => (int)$p['active'] === 1));
$hiddenProducts = $totalProducts - $activeProducts;
$totalCategories = count($categories);
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Bakebar Admin</title><link rel="stylesheet" href="../assets/style.css"></head>
<body class="admin-bg"><main class="admin-wrap">
<header class="admin-head"><div><p class="eyebrow">BAKEBAR CAFE</p><h1>Menu dashboard</h1><p>Signed in as <?=htmlspecialchars($_SESSION['admin_name'])?></p></div><a class="text-link" href="logout.php">Log out ↗</a></header>
<section class="admin-stats">
  <article class="admin-stat"><span>Total products</span><strong><?=number_format($totalProducts)?></strong><small>All menu items</small></article>
  <article class="admin-stat"><span>Visible products</span><strong><?=number_format($activeProducts)?></strong><small>Shown on website</small></article>
  <article class="admin-stat"><span>Hidden products</span><strong><?=number_format($hiddenProducts)?></strong><small>Not shown to customers</small></article>
  <article class="admin-stat"><span>Categories</span><strong><?=number_format($totalCategories)?></strong><small>Menu sections</small></article>
</section>
<nav class="admin-quick-links" aria-label="Admin shortcuts">
  <a href="#products">Manage products</a><a href="#categories">Manage categories</a><a href="slides.php">Homepage slider</a><a href="../index.php">View website</a>
</nav>
<?php if ($msg): ?><p class="success"><?=htmlspecialchars($msg)?></p><?php endif; ?>
<?php if ($error): ?><p class="error"><?=htmlspecialchars($error)?></p><?php endif; ?>

<section class="admin-card slide-admin-link"><h2>Homepage menu slider</h2><p class="muted">Upload, hide, remove and arrange the menu pictures shown at the top of your website.</p><a class="btn" href="slides.php">Manage Slider Pictures ↗</a></section>

<section class="admin-card" id="categories"><h2>Manage categories</h2>
<form method="post"><label>New category name<input name="category_name" maxlength="60" placeholder="e.g. Cookies, Bread, Donuts" required></label><button class="btn" name="category_add" value="1">＋ Add New Category</button></form>
<?php if ($categories): ?><div class="table-scroll"><table><tr><th>Category</th><th>Rename</th><th>Action</th></tr>
<?php foreach ($categories as $c): ?><tr><td><?=htmlspecialchars($c['name'])?></td><td><form method="post" class="inline"><input type="hidden" name="category_id" value="<?=$c['id']?>"><input name="category_name" value="<?=htmlspecialchars($c['name'])?>" maxlength="60" required><button class="btn" name="category_rename" value="1">Rename</button></form></td><td><form method="post" class="inline" onsubmit="return confirm('Delete this category? It must have no products.')"><button class="danger" name="category_delete" value="<?=$c['id']?>">Delete</button></form></td></tr><?php endforeach; ?>
</table></div><?php endif; ?>
<p class="muted">You can add your own categories. A category can only be deleted after all its products have been moved or deleted.</p>
</section>

<section class="admin-card" id="product-form"><h2><?=$edit ? 'Edit product' : 'Add a product'?></h2>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="id" value="<?=htmlspecialchars($edit['id'] ?? '')?>">
<label>Product name<input name="name" required value="<?=htmlspecialchars($edit['name'] ?? '')?>"></label>
<label>Category<select name="category" required><?php foreach ($categories as $c): ?><option value="<?=htmlspecialchars($c['name'])?>" <?=($c['name'] === ($edit['category'] ?? ($categories[0]['name'] ?? ''))) ? 'selected' : ''?>><?=htmlspecialchars($c['name'])?></option><?php endforeach; ?></select></label>
<label>Description<textarea name="description"><?=htmlspecialchars($edit['description'] ?? '')?></textarea></label>
<label>Price (PKR)<input type="number" name="price" min="0" step="1" required value="<?=htmlspecialchars($edit['price'] ?? '')?>"></label>
<label>Price type<select name="unit" required>
<option value="cake_size" <?=($edit['unit'] ?? '')==='cake_size'?'selected':''?>>Cake size (mention pound in product name)</option>
<option value="per_kg" <?=($edit['unit'] ?? '')==='per_kg'?'selected':''?>>Per KG</option>
<option value="per_piece" <?=($edit['unit'] ?? '')==='per_piece'?'selected':''?>>Per Piece</option>
</select></label>
<label>Image URL (optional)<input name="image" value="<?=htmlspecialchars($edit['image'] ?? '')?>"></label>
<label>Or upload image (JPG/PNG/WEBP, max 3MB)<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
<label class="check"><input type="checkbox" name="active" <?=!isset($edit['active']) || $edit['active'] ? 'checked' : ''?>> Show on website</label>
<button class="btn">Save product</button> <?php if ($edit): ?><a class="text-link" href="index.php">Cancel edit</a><?php endif; ?>
</form></section>

<section class="admin-card" id="products"><div class="admin-section-title"><div><h2>Products (<?=count($products)?>)</h2><p class="muted">Search, filter and quickly edit your menu items.</p></div><a class="btn" href="#product-form">＋ Add product</a></div>
<div class="admin-filters"><input id="productSearch" type="search" placeholder="Search product name or description..." aria-label="Search products"><select id="categoryFilter" aria-label="Filter by category"><option value="">All categories</option><?php foreach ($categories as $c): ?><option value="<?=htmlspecialchars($c['name'],ENT_QUOTES)?>"><?=htmlspecialchars($c['name'])?></option><?php endforeach; ?></select><select id="statusFilter" aria-label="Filter by visibility"><option value="">All status</option><option value="1">Visible</option><option value="0">Hidden</option></select><span id="productResultCount"><?=count($products)?> items</span></div>
<div class="table-scroll"><table id="productsTable"><tr><th>Product</th><th>Category</th><th>Price</th><th>Rate</th><th>Actions</th></tr>
<?php foreach ($products as $p): ?><tr data-search="<?=htmlspecialchars(mb_strtolower($p['name'] . ' ' . $p['description']),ENT_QUOTES)?>" data-category="<?=htmlspecialchars($p['category'],ENT_QUOTES)?>" data-active="<?=((int)$p['active']===1)?'1':'0'?>"><td><?=htmlspecialchars($p['name'])?></td><td><?=htmlspecialchars($p['category'])?></td><td>Rs. <?=number_format((float)$p['price'])?></td><td><?=($p['unit'] ?? '')==='per_kg'?'Per KG':(($p['unit'] ?? '')==='cake_size'?'Cake size':'Per Piece')?></td><td><a href="?edit=<?=$p['id']?>">Edit</a> · <form class="inline" method="post" onsubmit="return confirm('Delete this product?')"><button class="danger" name="delete" value="<?=$p['id']?>">Delete</button></form></td></tr><?php endforeach; ?>
</table></div><p class="admin-no-results" id="noProductResults" hidden>No products match your search.</p></section>
<a class="text-link" href="../index.php">← View website</a></main>
<script>
(function(){
 const search=document.getElementById('productSearch'), category=document.getElementById('categoryFilter'), status=document.getElementById('statusFilter');
 const rows=Array.from(document.querySelectorAll('#productsTable tr[data-search]'));
 const count=document.getElementById('productResultCount'), empty=document.getElementById('noProductResults');
 function filterRows(){
   const q=search.value.trim().toLowerCase(), cat=category.value, state=status.value; let shown=0;
   rows.forEach(row=>{
     const visible=(row.dataset.search||'').includes(q)&&(!cat||row.dataset.category===cat)&&(!state||row.dataset.active===state);
     row.hidden=!visible; if(visible) shown++;
   });
   count.textContent=shown+' of '+rows.length+' items'; empty.hidden=shown!==0;
 }
 [search,category,status].forEach(el=>el.addEventListener(el===search?'input':'change',filterRows));
})();
</script></body></html>