<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Karachi');
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');

function cc_respond(int $status, array $data): void {
  http_response_code($status);
  echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
  header('Allow: POST');
  cc_respond(405, ['success' => false, 'message' => 'Method not allowed.']);
}

$name = trim((string)($_POST['customer_name'] ?? ''));
$phone = trim((string)($_POST['customer_phone'] ?? ''));
$address = trim((string)($_POST['customer_address'] ?? ''));
$template = trim((string)($_POST['template'] ?? ''));
$templateImage = trim((string)($_POST['template_image'] ?? ''));
$sizeInput = trim((string)($_POST['size'] ?? ''));
$flavour = trim((string)($_POST['flavour'] ?? ''));
$occasion = trim((string)($_POST['occasion'] ?? ''));
$date = trim((string)($_POST['required_date'] ?? ''));
$time = trim((string)($_POST['preferred_time'] ?? ''));
$cakeName = trim((string)($_POST['cake_name'] ?? ''));
$design = trim((string)($_POST['design_note'] ?? ''));
$extra = trim((string)($_POST['extra_note'] ?? ''));

if ($name === '' || mb_strlen($name) > 70 || $phone === '' || mb_strlen($phone) > 20 ||
    $address === '' || mb_strlen($address) > 220 || $template === '' || mb_strlen($template) > 80 ||
    $sizeInput === '' || $flavour === '' || mb_strlen($flavour) > 60 ||
    $occasion === '' || mb_strlen($occasion) > 60 || $date === '') {
  cc_respond(422, ['success' => false, 'message' => 'Please complete all required fields and check their length.']);
}
if (mb_strlen($templateImage) > 500) {
  cc_respond(422, ['success' => false, 'message' => 'The selected template image is invalid. Please choose the template again.']);
}
if ($templateImage !== '' && !preg_match('~^(https://|uploads/[a-zA-Z0-9_./-]+$)~i', $templateImage)) {
  cc_respond(422, ['success' => false, 'message' => 'The selected template image is invalid.']);
}
if (!is_numeric($sizeInput) || (float)$sizeInput < 3 || (float)$sizeInput > 999999) {
  cc_respond(422, ['success' => false, 'message' => 'Custom cake size must be at least 3 pounds.']);
}
$size = rtrim(rtrim(number_format((float)$sizeInput, 2, '.', ''), '0'), '.') . ' Pound';

$requiredDate = DateTime::createFromFormat('!Y-m-d', $date);
$today = new DateTime('today');
if (!$requiredDate || $requiredDate->format('Y-m-d') !== $date || $requiredDate < $today) {
  cc_respond(422, ['success' => false, 'message' => 'Please choose today or a future date.']);
}
if (mb_strlen($cakeName) > 60 || mb_strlen($design) > 600 || mb_strlen($extra) > 400 || mb_strlen($time) > 60) {
  cc_respond(422, ['success' => false, 'message' => 'One of the notes or details is too long.']);
}

$photoPath = '';
$absolutePhotoPath = '';
$hasReferenceUpload = isset($_FILES['reference_photo']) && (int)($_FILES['reference_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
if ($template === 'Customer Uploaded Design' && !$hasReferenceUpload) {
  cc_respond(422, ['success' => false, 'message' => 'Please upload your own cake design picture.']);
}
if (isset($_FILES['reference_photo']) && (int)($_FILES['reference_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
  $fileError = (int)($_FILES['reference_photo']['error'] ?? UPLOAD_ERR_NO_FILE);
  if ($fileError !== UPLOAD_ERR_OK) {
    $message = $fileError === UPLOAD_ERR_INI_SIZE || $fileError === UPLOAD_ERR_FORM_SIZE
      ? 'The picture is larger than the server upload limit. Please choose a smaller picture.'
      : 'Reference picture upload failed. Please try again.';
    cc_respond(422, ['success' => false, 'message' => $message]);
  }

  $file = $_FILES['reference_photo'];
  if (!is_uploaded_file($file['tmp_name']) || (int)$file['size'] < 1 || (int)$file['size'] > 4 * 1024 * 1024) {
    cc_respond(422, ['success' => false, 'message' => 'Please upload a picture smaller than 4 MB.']);
  }

  $imageInfo = @getimagesize($file['tmp_name']);
  $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
  $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
  $extension = $extensions[$mime] ?? '';
  if (!$extension || !$imageInfo || (int)$imageInfo[0] > 6000 || (int)$imageInfo[1] > 6000) {
    cc_respond(422, ['success' => false, 'message' => 'Use a valid JPG, PNG or WEBP picture up to 6000 × 6000 pixels.']);
  }

  $directory = __DIR__ . '/../uploads/custom-cakes';
  if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
    cc_respond(500, ['success' => false, 'message' => 'Image storage could not be prepared. Please contact the cafe.']);
  }
  if (!is_writable($directory)) {
    cc_respond(500, ['success' => false, 'message' => 'Image storage is not writable. Please contact the cafe.']);
  }

  $fileName = 'reference_' . bin2hex(random_bytes(16)) . '.' . $extension;
  $absolutePhotoPath = $directory . '/' . $fileName;
  if (!move_uploaded_file($file['tmp_name'], $absolutePhotoPath)) {
    cc_respond(500, ['success' => false, 'message' => 'The picture could not be saved. Please try again.']);
  }
  $photoPath = 'uploads/custom-cakes/' . $fileName;
}

try {
  $pdo = db();
  $pdo->exec("CREATE TABLE IF NOT EXISTS custom_cake_orders (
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
    INDEX idx_custom_status_date(status, required_date)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

  $requestCode = 'CC-' . strtoupper(bin2hex(random_bytes(4)));
  $statement = $pdo->prepare("INSERT INTO custom_cake_orders
    (request_code, customer_name, customer_phone, customer_address, template_name, template_image,
     cake_size, flavour, occasion, required_date, preferred_time, cake_name, design_note, extra_note, reference_photo)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
  $statement->execute([
    $requestCode, $name, $phone, $address, $template, $templateImage,
    $size, $flavour, $occasion, $date, $time, $cakeName, $design, $extra, $photoPath
  ]);

  $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off');
  $scheme = $isHttps ? 'https' : 'https';
  $host = preg_replace('/[^a-zA-Z0-9.:-]/', '', (string)($_SERVER['HTTP_HOST'] ?? ''));
  if ($host === '') {
    throw new RuntimeException('Unable to determine the public website host.');
  }
  $sitePath = rtrim(dirname(dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/api/place-custom-cake.php'))), '/\\');
  $photoUrl = $photoPath !== '' ? $scheme . '://' . $host . $sitePath . '/' . $photoPath : '';

  cc_respond(200, [
    'success' => true,
    'request_code' => $requestCode,
    'reference_photo_url' => $photoUrl,
    'message' => 'Your custom cake request has been saved.'
  ]);
} catch (Throwable $error) {
  if ($absolutePhotoPath !== '' && is_file($absolutePhotoPath)) {
    @unlink($absolutePhotoPath);
  }
  error_log('Bakebar custom cake save failed: ' . $error->getMessage());
  cc_respond(500, ['success' => false, 'message' => 'We could not save your request. Please check your details and try again. If the problem continues, contact us on WhatsApp.']);
}
