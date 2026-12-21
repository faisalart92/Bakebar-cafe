<?php
session_start();
$wa = '923339970005';
$templates = [
 ['Birthday Blush','Birthday','https://images.unsplash.com/photo-1535141192574-5d4897c12636?auto=format&fit=crop&w=900&q=85'],
 ['Elegant Wedding','Wedding','https://images.unsplash.com/photo-1519225421980-888cb7b3b2b3?auto=format&fit=crop&w=900&q=85'],
 ['Love & Anniversary','Anniversary','https://images.unsplash.com/photo-1557925923-cd4648e8a6c7?auto=format&fit=crop&w=900&q=85'],
 ['Kids Celebration','Kids','https://images.unsplash.com/photo-1578985545062-69928b1d9587?auto=format&fit=crop&w=900&q=85'],
 ['Chocolate Dream','Chocolate','https://images.unsplash.com/photo-1578985545062-69928b1d9587?auto=format&fit=crop&w=900&q=85'],
 ['Photo Cake','Photo Cake','https://images.unsplash.com/photo-1562777717-dc6984f65a63?auto=format&fit=crop&w=900&q=85']
];
try {
 require_once __DIR__ . '/config.php';
 $pdo = db();
 $pdo->exec("CREATE TABLE IF NOT EXISTS custom_cake_templates (
   id INT AUTO_INCREMENT PRIMARY KEY,
   title VARCHAR(80) NOT NULL,
   category VARCHAR(60) NOT NULL DEFAULT 'Custom',
   image VARCHAR(255) NOT NULL,
   active TINYINT(1) NOT NULL DEFAULT 1,
   created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
 $saved = $pdo->query("SELECT title,category,image FROM custom_cake_templates WHERE active=1 ORDER BY id DESC")->fetchAll();
 if ($saved) $templates = array_map(fn($r)=>[$r['title'],$r['category'],$r['image']],$saved);
} catch (Throwable $e) {
 error_log('Bakebar cake templates load failed: '.$e->getMessage());
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="Design your own custom cake at Bakebar Cafe in Lalamusa. Choose a template, size, flavour and message."><title>Customize Your Cake | Bakebar Cafe</title><link rel="stylesheet" href="assets/style.css?v=20261221-customcake"><style>
:root{--cc-ink:#30221c;--cc-muted:#88776e;--cc-line:#eadfd4;--cc-brown:#714633;--cc-gold:#c69a68}
.cc-wrap{max-width:1120px;margin:0 auto;padding:26px 16px 65px;color:var(--cc-ink)}.cc-hero{text-align:center;padding:30px 16px 24px}.cc-hero .eyebrow{letter-spacing:2px}.cc-hero h1{font-size:clamp(32px,6vw,54px);margin:8px 0}.cc-hero p{color:var(--cc-muted);max-width:620px;margin:0 auto;line-height:1.7}.cc-card{background:#fff;border:1px solid var(--cc-line);border-radius:18px;padding:20px;margin:16px 0;box-shadow:0 8px 28px #4b301e08}.cc-card h2{font-size:21px;margin:0 0 6px}.cc-sub{color:var(--cc-muted);font-size:13px;margin:0 0 16px}.cc-templates{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px}.cc-template{border:2px solid transparent;border-radius:14px;padding:0;overflow:hidden;background:#fbf7f2;text-align:left;cursor:pointer;color:inherit}.cc-template.selected{border-color:var(--cc-brown);box-shadow:0 0 0 3px #71463318}.cc-template img{display:block;width:100%;height:150px;object-fit:cover}.cc-template span{display:block;padding:11px;font-weight:700;font-size:13px}.cc-template small{display:block;color:var(--cc-muted);font-weight:400;margin-top:3px}.cc-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.cc-field{display:grid;gap:6px}.cc-field label{font-size:13px;font-weight:700}.cc-field input,.cc-field select,.cc-field textarea{width:100%;box-sizing:border-box;border:1px solid #dfd0c2;border-radius:10px;background:#fff;padding:12px;color:var(--cc-ink);font:inherit}.cc-field textarea{min-height:82px;resize:vertical}.cc-preview-note{font-size:12px;color:var(--cc-muted);line-height:1.6}.cc-selected{font-size:12px;color:#237b48;font-weight:700;margin:10px 0}.cc-submit{border:0;border-radius:12px;background:#237b48;color:white;padding:15px 20px;font-weight:800;font-size:15px;width:100%;cursor:pointer}.cc-submit:disabled{opacity:.6;cursor:wait}.cc-message{display:none;padding:12px;border-radius:10px;margin:12px 0;font-size:13px}.cc-message.error{display:block;background:#fff0ed;color:#a33}.cc-message.ok{display:block;background:#eaf6ed;color:#236b39}.cc-back{display:inline-block;margin:8px 0 0;color:var(--cc-brown);font-weight:700;text-decoration:none}
@media(max-width:700px){.cc-templates{grid-template-columns:repeat(2,minmax(0,1fr))}.cc-template img{height:125px}.cc-wrap{padding:12px 12px 45px}}@media(max-width:430px){.cc-grid{grid-template-columns:1fr}.cc-card{padding:15px}}
</style></head><body class="admin-bg">
<main class="cc-wrap">
<section class="cc-hero"><p class="eyebrow">BAKEBAR CAFE · MADE JUST FOR YOU</p><h1>Customize Your Cake</h1><p>Choose a design, pick your favourite flavour and size, and tell us how you want your celebration cake to look.</p><a class="cc-back" href="index.php">← Back to Bakebar Cafe</a></section>
<form id="customCakeForm" enctype="multipart/form-data">
<section class="cc-card"><h2>01 · Choose a template</h2><p class="cc-sub">Tap a cake picture to select your template. The selected picture will be included with your order.</p><p class="cc-selected" id="templateHint">✓ Birthday Blush selected</p><div class="cc-templates">
<?php foreach($templates as $n=>$t): ?><button type="button" class="cc-template <?=$n===0?'selected':''?>" data-title="<?=htmlspecialchars($t[0],ENT_QUOTES)?>" data-image="<?=htmlspecialchars($t[2],ENT_QUOTES)?>" aria-pressed="<?=$n===0?'true':'false'?>"><img src="<?=htmlspecialchars($t[2],ENT_QUOTES)?>" alt="<?=htmlspecialchars($t[0],ENT_QUOTES)?>" loading="lazy"><span><?=htmlspecialchars($t[0])?><small><?=htmlspecialchars($t[1])?></small></span></button><?php endforeach; ?>
</div><input type="hidden" name="template" id="template" value="Birthday Blush"><input type="hidden" name="template_image" id="templateImage" value="<?=htmlspecialchars($templates[0][2],ENT_QUOTES)?>"></section>
<section class="cc-card"><h2>02 · Order details</h2><p class="cc-sub">Select cake details and enter your contact information below.</p><div class="cc-grid">
<div class="cc-field"><label for="size">Cake size *</label><select id="size" name="size" required><option value="">Select size</option><option>Half Pound</option><option>1 Pound</option><option>2 Pound</option><option>3 Pound</option><option>4 Pound</option><option>Custom Size</option></select></div>
<div class="cc-field"><label for="flavour">Flavour *</label><select id="flavour" name="flavour" required><option value="">Select flavour</option><option>Chocolate</option><option>Vanilla</option><option>Black Forest</option><option>Red Velvet</option><option>Lotus</option><option>Three Milk</option><option>Other / Discuss with us</option></select></div>
<div class="cc-field"><label for="occasion">Occasion *</label><select id="occasion" name="occasion" required><option value="">Select occasion</option><option>Birthday</option><option>Wedding</option><option>Anniversary</option><option>Kids Celebration</option><option>Engagement</option><option>Other</option></select></div>
<div class="cc-field"><label for="cakeDate">Required date *</label><input id="cakeDate" name="required_date" type="date" required min="<?=date('Y-m-d')?>"></div>
<div class="cc-field"><label for="cakeTime">Preferred time</label><select id="cakeTime" name="preferred_time"><option value="">Select time</option><option>Morning (6 AM – 11 AM)</option><option>Afternoon (11 AM – 4 PM)</option><option>Evening (4 PM – 8 PM)</option><option>Night (8 PM – 1 AM)</option></select></div>
<div class="cc-field"><label for="cakeName">Name on cake</label><input id="cakeName" name="cake_name" maxlength="60" placeholder="e.g. Happy Birthday Ali"></div>
</div><div class="cc-grid">
<div class="cc-field"><label for="customerName">Your name *</label><input id="customerName" name="customer_name" maxlength="70" required placeholder="Your full name"></div>
<div class="cc-field"><label for="customerPhone">Phone / WhatsApp *</label><input id="customerPhone" name="customer_phone" maxlength="20" required type="tel" placeholder="03XX XXXXXXX"></div>
<div class="cc-field" style="grid-column:1/-1"><label for="customerAddress">Delivery address *</label><textarea id="customerAddress" name="customer_address" maxlength="220" required placeholder="House, street, area, city"></textarea></div>
</div><div id="formMessage" class="cc-message" role="status" aria-live="polite"></div><button class="cc-submit" id="submitCustomCake" type="submit">Save Request & Continue on WhatsApp ↗</button></section>
</section></form></main>
<script>
(function(){
 const form=document.getElementById('customCakeForm'),buttons=[...document.querySelectorAll('.cc-template')],template=document.getElementById('template'),templateImage=document.getElementById('templateImage'),selectedTemplateLabel=document.getElementById('selectedTemplateLabel'),message=document.getElementById('formMessage'),submit=document.getElementById('submitCustomCake');
 buttons.forEach(btn=>btn.addEventListener('click',()=>{buttons.forEach(b=>{b.classList.remove('selected');b.setAttribute('aria-pressed','false')});btn.classList.add('selected');btn.setAttribute('aria-pressed','true');template.value=btn.dataset.title;templateImage.value=btn.dataset.image;document.getElementById('templateHint').textContent='✓ '+btn.dataset.title+' selected';}));
 form.addEventListener('submit',async e=>{e.preventDefault();message.className='cc-message';message.textContent='';const file=document.getElementById('referencePhoto').files[0];if(file&&file.size>4*1024*1024){message.className='cc-message error';message.textContent='Reference picture must be 4 MB or smaller.';return;}const date=document.getElementById('cakeDate').value;if(date&&date<new Date().toLocaleDateString('en-CA',{timeZone:'Asia/Karachi'})){message.className='cc-message error';message.textContent='Please select today or a future date.';return;}
 const data=new FormData(form);submit.disabled=true;submit.textContent='Saving your request…';
 try{const res=await fetch('api/place-custom-cake.php',{method:'POST',body:data});const out=await res.json();if(!res.ok||!out.success)throw new Error(out.message||'Could not save your request.');const lines=['🎂 *BAKEBAR CAFE — CUSTOM CAKE REQUEST*','','Request ID: *'+out.request_code+'*','Template: '+data.get('template'),'Size: '+data.get('size'),'Flavour: '+data.get('flavour'),'Occasion: '+data.get('occasion'),'Required date: '+data.get('required_date'),'Preferred time: '+(data.get('preferred_time')||'Not specified'),'Name on cake: '+(data.get('cake_name')||'Not specified'),'Design notes: '+(data.get('design_note')||'None'),'Reference photo: '+(out.reference_photo_url||'Not uploaded'),'Customer: '+data.get('customer_name'),'Phone: '+data.get('customer_phone'),'Address: '+data.get('customer_address'),'Additional note: '+(data.get('extra_note')||'None'),'','Please confirm the design, availability and final price. Thank you!'];message.className='cc-message ok';message.textContent='Your request has been saved. Opening WhatsApp…';window.location.href='https://wa.me/923339970005?text='+encodeURIComponent(lines.join('\n'));}
 catch(err){message.className='cc-message error';message.textContent=err.message||'Something went wrong. Please try again.';submit.disabled=false;submit.textContent='Save Request & Continue on WhatsApp ↗';}
 });
})();
</script></body></html>