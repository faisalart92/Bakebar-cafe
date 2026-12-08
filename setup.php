<?php
session_start();
$error=''; $done=false;
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $host=trim($_POST['db_host']??''); $name=trim($_POST['db_name']??''); $user=trim($_POST['db_user']??''); $pass=$_POST['db_pass']??'';
  $admin=trim($_POST['admin_user']??''); $apass=$_POST['admin_pass']??'';
  if (!$host||!$name||!$user||strlen($admin)<3||strlen($apass)<10) $error='Please complete all fields. Admin password must be at least 10 characters.';
  else {
    try {
      $pdo=new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4",$user,$pass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
      $pdo->exec("CREATE TABLE IF NOT EXISTS products(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(150) NOT NULL,category VARCHAR(40) NOT NULL,description TEXT,price DECIMAL(10,2) NOT NULL,image VARCHAR(255),active TINYINT(1) DEFAULT 1,sort_order INT DEFAULT 0,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
      $pdo->exec("CREATE TABLE IF NOT EXISTS admins(id INT AUTO_INCREMENT PRIMARY KEY,username VARCHAR(80) UNIQUE NOT NULL,password_hash VARCHAR(255) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
      $st=$pdo->prepare("INSERT INTO admins(username,password_hash) VALUES(?,?) ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash)");
      $st->execute([$admin,password_hash($apass,PASSWORD_DEFAULT)]);
      $cfg="<?php\ndefine('DB_HOST',".var_export($host,true).");\ndefine('DB_NAME',".var_export($name,true).");\ndefine('DB_USER',".var_export($user,true).");\ndefine('DB_PASS',".var_export($pass,true).");\n";
      if (file_put_contents(__DIR__.'/config.local.php',$cfg)===false) throw new Exception('Cannot write config.local.php. Check folder permissions.');
      @chmod(__DIR__.'/config.local.php',0600); $done=true;
    } catch(Throwable $e) { $error='Setup failed: '.$e->getMessage(); }
  }
}
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Bakebar Setup</title><link rel="stylesheet" href="assets/style.css"></head><body class="admin-bg"><main class="admin-card"><p class="eyebrow">BAKEBAR CAFE</p><h1>Website setup</h1><?php if($done): ?><p>Installation complete. Delete setup.php from your hosting now, then sign in to your admin panel.</p><a class="btn" href="admin/login.php">Open Admin Login ↗</a><?php else: ?><?php if($error): ?><p class="error"><?=htmlspecialchars($error)?></p><?php endif; ?><form method="post"><label>Database host<input name="db_host" required></label><label>Database name<input name="db_name" required></label><label>Database username<input name="db_user" required></label><label>Database password<input name="db_pass" type="password"></label><hr><label>Admin username<input name="admin_user" required></label><label>Admin password (10+ characters)<input name="admin_pass" type="password" minlength="10" required></label><button class="btn" type="submit">Install Bakebar Cafe</button></form><?php endif; ?></main></body></html>