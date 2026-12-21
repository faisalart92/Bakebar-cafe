<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function cc_respond(int $status,array $data):void{http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
if($_SERVER['REQUEST_METHOD']!=='POST')cc_respond(405,['success'=>false,'message'=>'Method not allowed.']);
$name=trim((string)($_POST['customer_name']??''));$phone=trim((string)($_POST['customer_phone']??''));$address=trim((string)($_POST['customer_address']??''));
$template=trim((string)($_POST['template']??''));$size=trim((string)($_POST['size']??''));$flavour=trim((string)($_POST['flavour']??''));$occasion=trim((string)($_POST['occasion']??''));$date=trim((string)($_POST['required_date']??''));$time=trim((string)($_POST['preferred_time']??''));$cakeName=trim((string)($_POST['cake_name']??''));$design=trim((string)($_POST['design_note']??''));$extra=trim((string)($_POST['extra_note']??''));
if($name===''||mb_strlen($name)>70||$phone===''||mb_strlen($phone)>20||$address===''||mb_strlen($address)>220||$template===''||mb_strlen($template)>80||$size===''||$flavour===''||$occasion===''||$date==='')cc_respond(422,['success'=>false,'message'=>'Please complete all required fields.']);
if(!is_numeric($size)||(float)$size<3||(float)$size>999999)cc_respond(422,['success'=>false,'message'=>'Custom cake size must be at least 3 pounds.']);
$size=rtrim(rtrim(number_format((float)$size,2,'.','0'),'0'),'.').' Pound';
$d=DateTime::createFromFormat('Y-m-d',$date);if(!$d||$d->format('Y-m-d')!==$date||$date<date('Y-m-d'))cc_respond(422,['success'=>false,'message'=>'Please choose a valid future date.']);
if(mb_strlen($cakeName)>60||mb_strlen($design)>600||mb_strlen($extra)>400)cc_respond(422,['success'=>false,'message'=>'One of the notes is too long.']);
$photoPath='';
if(isset($_FILES['reference_photo'])&&$_FILES['reference_photo']['error']!==UPLOAD_ERR_NO_FILE){
 $f=$_FILES['reference_photo'];if($f['error']!==UPLOAD_ERR_OK)cc_respond(422,['success'=>false,'message'=>'Reference picture upload failed.']);
 if($f['size']>4*1024*1024)cc_respond(422,['success'=>false,'message'=>'Reference picture must be 4 MB or smaller.']);
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);$ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??'';
 if(!$ext||!@getimagesize($f['tmp_name']))cc_respond(422,['success'=>false,'message'=>'Please upload a valid JPG, PNG or WEBP image.']);
 $dir=__DIR__.'/../uploads/custom-cakes';if(!is_dir($dir)&&!mkdir($dir,0755,true))cc_respond(500,['success'=>false,'message'=>'Could not prepare image storage.']);
 $file='reference_'.bin2hex(random_bytes(12)).'.'.$ext;if(!move_uploaded_file($f['tmp_name'],$dir.'/'.$file))cc_respond(500,['success'=>false,'message'=>'Could not save your reference picture.']);
 $photoPath='uploads/custom-cakes/'.$file;
}
try{
 $pdo=db();
 $pdo->exec("CREATE TABLE IF NOT EXISTS custom_cake_orders(
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 request_code VARCHAR(24) NOT NULL UNIQUE,
 customer_name VARCHAR(70) NOT NULL,
 customer_phone VARCHAR(20) NOT NULL,
 customer_address VARCHAR(220) NOT NULL,
 template_name VARCHAR(80) NOT NULL,
 template_image VARCHAR(500) DEFAULT NULL,
 cake_size VARCHAR(40) NOT NULL,
 flavour VARCHAR(60) NOT NULL,
 occasion VARCHAR(60) NOT NULL,
 required_date DATE NOT NULL,
 preferred_time VARCHAR(60) DEFAULT NULL,
 cake_name VARCHAR(60) DEFAULT NULL,
 design_note VARCHAR(600) DEFAULT NULL,
 extra_note VARCHAR(400) DEFAULT NULL,
 reference_photo VARCHAR(255) DEFAULT NULL,
 status ENUM('Pending','Confirmed','Preparing','Ready','Delivered') NOT NULL DEFAULT 'Pending',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_custom_status_date(status,required_date)
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
 $code='CC-'.strtoupper(bin2hex(random_bytes(4)));
 $st=$pdo->prepare("INSERT INTO custom_cake_orders(request_code,customer_name,customer_phone,customer_address,template_name,template_image,cake_size,flavour,occasion,required_date,preferred_time,cake_name,design_note,extra_note,reference_photo) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
 $st->execute([$code,$name,$phone,$address,$template,trim((string)($_POST['template_image']??'')),$size,$flavour,$occasion,$date,$time,$cakeName,$design,$extra,$photoPath]);
 $base=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off'?'https':'http').'://'.($_SERVER['HTTP_HOST']??'').rtrim(dirname(dirname($_SERVER['SCRIPT_NAME']??'/api/place-custom-cake.php')),'/');
 $photoUrl=$photoPath?($base.'/'.$photoPath):'';
 cc_respond(200,['success'=>true,'request_code'=>$code,'reference_photo_url'=>$photoUrl]);
}catch(Throwable $e){if($photoPath&&is_file(__DIR__.'/../'.$photoPath))@unlink(__DIR__.'/../'.$photoPath);error_log('Bakebar custom cake save failed: '.$e->getMessage());cc_respond(500,['success'=>false,'message'=>'We could not save your request. Please contact us on WhatsApp.']);}
