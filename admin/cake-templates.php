<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config.php';
$pdo=db();
$pdo->exec("CREATE TABLE IF NOT EXISTS custom_cake_templates (
 id INT AUTO_INCREMENT PRIMARY KEY,
 title VARCHAR(80) NOT NULL,
 category VARCHAR(60) NOT NULL DEFAULT 'Custom',
 image VARCHAR(255) NOT NULL,
 active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$msg='';$error='';
$dir=__DIR__.'/../uploads/custom-cake-templates';
if(!is_dir($dir))@mkdir($dir,0755,true);
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!admin_csrf_valid()){$error='Security check failed. Refresh and try again.';}
 elseif(isset($_POST['add_template'])){
  $title=trim((string)($_POST['title']??''));$category=trim((string)($_POST['category']??'Custom'));
  if($title===''||mb_strlen($title)>80||$category===''||mb_strlen($category)>60)$error='Enter a valid template name and category.';
  elseif(!isset($_FILES['template_image'])||$_FILES['template_image']['error']!==UPLOAD_ERR_OK)$error='Please choose a cake picture.';
  else{
   $f=$_FILES['template_image'];$mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);$ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??'';$dims=@getimagesize($f['tmp_name']);
   if(!$ext||$f['size']>5*1024*1024||!$dims)$error='Use a valid JPG, PNG or WEBP picture under 5MB.';
   else{$file='template_'.bin2hex(random_bytes(12)).'.'.$ext;if(move_uploaded_file($f['tmp_name'],$dir.'/'.$file)){$st=$pdo->prepare('INSERT INTO custom_cake_templates(title,category,image) VALUES(?,?,?)');$st->execute([$title,$category,'uploads/custom-cake-templates/'.$file]);$msg='Cake template added. It is now available on the website.';}else $error='Upload failed. Check uploads folder permissions.';}
  }
 }elseif(isset($_POST['update_template'])){
  $id=(int)($_POST['template_id']??0);$title=trim((string)($_POST['title']??''));$category=trim((string)($_POST['category']??'Custom'));
  if($id<1||$title===''||mb_strlen($title)>80||$category===''||mb_strlen($category)>60)$error='Enter a valid template name and category.';
  else{$st=$pdo->prepare('UPDATE custom_cake_templates SET title=?,category=? WHERE id=?');$st->execute([$title,$category,$id]);$msg='Template details updated.';}
 }elseif(isset($_POST['toggle_template'])){
  $st=$pdo->prepare('UPDATE custom_cake_templates SET active=IF(active=1,0,1) WHERE id=?');$st->execute([(int)$_POST['toggle_template']]);$msg='Template visibility updated.';
 }elseif(isset($_POST['delete_template'])){
  $id=(int)$_POST['delete_template'];$st=$pdo->prepare('SELECT image FROM custom_cake_templates WHERE id=?');$st->execute([$id]);$path=$st->fetchColumn();
  if($path){$base=basename($path);if(str_starts_with($base,'template_'))@unlink($dir.'/'.$base);$st=$pdo->prepare('DELETE FROM custom_cake_templates WHERE id=?');$st->execute([$id]);$msg='Template deleted.';}
 }
}
$templates=$pdo->query('SELECT * FROM custom_cake_templates ORDER BY id DESC')->fetchAll();
function cth($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Custom Cake Templates | Bakebar Cafe</title>
<link rel="stylesheet" href="admin-pro.css?v=20261224"><link rel="stylesheet" href="../assets/style.css?v=20261222-templates"><style>
.ct-wrap{max-width:1120px;margin:auto;padding:24px 15px 55px}.ct-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}.ct-nav{display:flex;gap:8px;flex-wrap:wrap;margin:18px 0}.ct-nav a{padding:9px 12px;background:#fff;border:1px solid #eadfd4;border-radius:9px;text-decoration:none;color:#493326;font-size:12px}.ct-nav a.active{background:#714633;color:#fff}.ct-card{background:#fff;border:1px solid #eadfd4;border-radius:15px;padding:18px;margin:14px 0}.ct-form{display:grid;grid-template-columns:1fr 1fr;gap:12px}.ct-form label,.ct-item label{display:grid;gap:6px;font-size:12px;font-weight:700}.ct-form input,.ct-item input{width:100%;box-sizing:border-box;padding:11px;border:1px solid #dfd0c2;border-radius:9px}.ct-form .full{grid-column:1/-1}.ct-btn{border:0;border-radius:9px;background:#714633;color:#fff;padding:11px 15px;font-weight:700;cursor:pointer}.ct-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}.ct-item{border:1px solid #eadfd4;border-radius:13px;overflow:hidden}.ct-item img{width:100%;height:175px;object-fit:cover;display:block}.ct-item-body{padding:12px}.ct-item-body form{display:grid;gap:8px}.ct-actions{display:flex;gap:7px;flex-wrap:wrap;margin-top:10px}.ct-actions button{padding:8px 10px;border:0;border-radius:8px;background:#714633;color:#fff;font-weight:700}.ct-actions .danger{background:#a33}.ct-muted{font-size:12px;color:#88776e}.ct-status{font-size:11px;color:#54765c;font-weight:700}.ct-status.off{color:#a33}@media(max-width:720px){.ct-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.ct-item img{height:130px}}@media(max-width:480px){.ct-grid,.ct-form{grid-template-columns:1fr}.ct-form .full{grid-column:auto}}
</style></head><body class="admin-bg"><main class="ct-wrap">
<header class="ct-head"><div><p class="eyebrow">BAKEBAR CAFE</p><h1>Custom Cake Templates</h1><p class="muted">Add and manage the ready-made designs customers can choose.</p></div><a class="text-link" href="index.php">← Admin dashboard</a></header>
<nav class="bb-sidebar"><a href="index.php">Dashboard</a><a href="products.php">Products</a><a href="categories.php">Categories</a><a href="slides.php">Homepage Slides</a><a href="orders.php">Orders</a><a href="reviews.php">Reviews</a><a href="cake-templates.php" class="active">Cake Templates</a><a href="custom-cake-orders.php">Custom Cake Orders</a><a href="../index.php">View Website</a><a href="logout.php">Log out</a></nav>
<?php if($msg):?><p class="success"><?=cth($msg)?></p><?php endif;?><?php if($error):?><p class="error"><?=cth($error)?></p><?php endif;?>
<section class="ct-card" id="add-template"><h2>＋ Add new cake template</h2><p class="ct-muted">Choose a cake photo, add its name and category. JPG, PNG or WEBP, maximum 5MB.</p><form class="ct-form" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=cth(admin_csrf_token())?>"><label>Template name<input name="title" maxlength="80" placeholder="e.g. Pink Floral Cake" required></label><label>Category<input name="category" maxlength="60" placeholder="e.g. Birthday" required></label><label class="full">Cake picture<input type="file" name="template_image" accept="image/jpeg,image/png,image/webp" required></label><div class="full"><button class="ct-btn" name="add_template" value="1">Upload Cake Template</button></div></form></section>
<section class="ct-card"><h2>Saved templates (<?=count($templates)?>)</h2><?php if(!$templates):?><p class="ct-muted">No admin-added templates yet. The existing sample designs will remain visible on the customer page.</p><?php else:?><div class="ct-grid"><?php foreach($templates as $t):?><article class="ct-item"><img src="../<?=cth($t['image'])?>" alt="<?=cth($t['title'])?>"><div class="ct-item-body"><form method="post"><input type="hidden" name="csrf" value="<?=cth(admin_csrf_token())?>"><input type="hidden" name="template_id" value="<?=(int)$t['id']?>"><label>Template name<input name="title" maxlength="80" value="<?=cth($t['title'])?>" required></label><label>Category<input name="category" maxlength="60" value="<?=cth($t['category'])?>" required></label><div class="ct-status <?=$t['active']?'':'off'?>"><?=$t['active']?'Visible on website':'Hidden from website'?></div><button class="ct-btn" name="update_template" value="1">Save Details</button><div class="ct-actions"><button type="submit" name="toggle_template" value="<?=(int)$t['id']?>"><?=$t['active']?'Hide':'Show'?></button><button class="danger" type="submit" name="delete_template" value="<?=(int)$t['id']?>" onclick="return confirm('Delete this cake template?')">Delete</button></div></form></div></article><?php endforeach;?></div><?php endif;?></section>
<a class="text-link" href="../custom-cake.php" target="_blank" rel="noopener">View customer cake designer ↗</a>
</main></body></html>