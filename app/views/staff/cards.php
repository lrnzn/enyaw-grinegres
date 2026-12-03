<div class="page-head no-print">
  <div><h1>Staff QR cards</h1><p class="sub">One QR code per person. Print and laminate. Scanning it at the gate records time-in, and a later scan records time-out.</p></div>
  <button class="btn btn-primary" data-print><?= icon('printer', 18) ?>Print</button>
</div>
<div class="cards-grid">
<?php foreach ($list as $u): ?>
  <div class="id-card">
    <div class="id-head"><?= icon('shield', 22) ?><div><?= e(config('school_name')) ?><small><?= e(role_label($u['role'])) ?> ID</small></div></div>
    <div class="id-body">
      <img src="<?= e(avatar($u['name'], null)) ?>" alt="">
      <div class="id-qr" data-qr="<?= e($u['qr_token']) ?>"></div>
    </div>
    <div class="id-name"><?= e($u['name']) ?></div>
    <div class="id-meta"><?= e(role_label($u['role'])) ?></div>
    <code><?= e($u['qr_token']) ?></code>
  </div>
<?php endforeach; ?>
</div>
