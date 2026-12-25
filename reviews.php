<?php
session_start();
require_once __DIR__ . '/config.php';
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
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="description" content="Read and share customer reviews for Bakebar Cafe in Lalamusa.">
<title>Customer Reviews | Bakebar Cafe</title>
<link rel="stylesheet" href="assets/style.css?v=20261225-premium">
<style>
body{margin:0;background:#fffaf5;color:#30221c;font-family:Arial,sans-serif}
.review-page{max-width:1100px;margin:0 auto;padding:28px 18px 60px}
.review-top{display:flex;justify-content:space-between;gap:14px;margin-bottom:30px}
.review-top a{color:inherit;text-decoration:none;font-weight:700}
.customer-reviews{padding:24px 0;background:transparent;color:#30221c}
.reviews-inner{max-width:100%;margin:auto}
.review-average{font-weight:800;color:#8a5b32}.review-average small{display:block;font-size:11px;color:#88776e;font-weight:500}
.review-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin:22px 0}
.review-card,.review-form-card{background:#fff;border:1px solid #eadfd4;border-radius:15px;padding:19px}
.review-stars{color:#d49a36;letter-spacing:2px;font-size:18px}.review-stars span{color:#d9c9b8}
.review-card p{line-height:1.65;font-size:14px}.review-card strong{font-size:13px}
.reviews-empty{color:#806d5e;padding:12px 0}
.review-form-card{max-width:620px;margin:28px auto 0}
.review-form-card h3{margin:0 0 5px}.review-form-card>p{color:#806d5e;font-size:13px}
.review-form-card form{display:grid;gap:12px}
.review-form-card label{display:grid;gap:6px;font-size:13px;font-weight:700}
.review-form-card input,.review-form-card select,.review-form-card textarea{width:100%;box-sizing:border-box;border:1px solid #dfd0c2;border-radius:10px;padding:12px;background:#fff;font:inherit;color:#30221c}
.review-form-card .btn{border:0;cursor:pointer}
.review-notice{padding:12px 15px;border-radius:10px;background:#edf5ed;color:#315f3b}
@media(max-width:700px){.review-grid{grid-template-columns:1fr}.review-card{padding:16px}.review-page{padding:22px 16px 45px}}
</style>
</head>
<body>
<main class="review-page">
<div class="review-top"><a href="index.php">← Back to Bakebar Cafe</a><a href="index.php#menu">View Menu</a></div>
<section class="customer-reviews" id="reviews"><div class="reviews-inner"><div class="section-head"><div><p class="eyebrow">KIND WORDS</p><h2>Customer <em>Reviews</em></h2></div><?php if ($approvedReviews): ?><p class="review-average">★ <?=number_format($reviewAverage,1)?> / 5 <small>Customer rating</small></p><?php endif; ?></div>
<?php if ($reviewMessage): ?><p class="review-notice" role="status"><?=htmlspecialchars($reviewMessage,ENT_QUOTES,'UTF-8')?></p><?php endif; ?>
<?php if ($approvedReviews): ?><div class="review-grid"><?php foreach ($approvedReviews as $r): ?><article class="review-card"><div class="review-stars" aria-label="<?= (int)$r['rating'] ?> out of 5 stars"><?=str_repeat('★',(int)$r['rating'])?><span><?=str_repeat('☆',5-(int)$r['rating'])?></span></div><p><?=nl2br(htmlspecialchars($r['review_text'],ENT_QUOTES,'UTF-8'))?></p><strong><?=htmlspecialchars($r['customer_name'],ENT_QUOTES,'UTF-8')?></strong></article><?php endforeach; ?></div><?php else: ?><p class="reviews-empty">Be the first to share your Bakebar Cafe experience.</p><?php endif; ?>
<div class="review-form-card"><h3>Share your experience</h3><p>Your review will appear after our team approves it.</p><form method="post" action="index.php#reviews"><input type="hidden" name="review_token" value="<?=htmlspecialchars($_SESSION['review_token'],ENT_QUOTES,'UTF-8')?>"><label>Your name<input name="review_name" maxlength="70" required placeholder="Enter your name"></label><label>Your rating<select name="review_rating" required><option value="">Select stars</option><option value="5">★★★★★ — Excellent</option><option value="4">★★★★☆ — Very good</option><option value="3">★★★☆☆ — Good</option><option value="2">★★☆☆☆ — Fair</option><option value="1">★☆☆☆☆ — Poor</option></select></label><label>Your review<textarea name="review_text" minlength="8" maxlength="700" rows="4" required placeholder="Tell us about your experience..."></textarea></label><button class="btn" type="submit" name="submit_review" value="1">Submit Review</button></form></div></div></section>

</main>
</body></html>