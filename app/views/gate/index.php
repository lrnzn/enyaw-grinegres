<div class="page-head">
  <div><h1>Gate station</h1><p class="sub">Hold a QR code in front of the camera. Students, teachers and staff are all scanned here.</p></div>
</div>

<div class="seg" role="tablist">
  <a class="<?= $mode === 'in' ? 'on' : '' ?>" href="<?= url('gate') ?>&mode=in">
    <?= icon('sun', 28) ?><span>Morning drop-off<small>Automatic time-in</small></span><?php if ($mode === 'in'): ?><em class="seg-now">SELECTED</em><?php endif; ?></a>
  <a class="<?= $mode === 'out' ? 'on out' : '' ?>" href="<?= url('gate') ?>&mode=out">
    <?= icon('home', 28) ?><span>Dismissal<small>Verify the guardian and release</small></span><?php if ($mode === 'out'): ?><em class="seg-now">SELECTED</em><?php endif; ?></a>
</div>

<div class="gate-split" id="gate" data-scan-url="<?= url('gate/scan') ?>" data-mode="<?= e($mode) ?>" data-csrf="<?= e(csrf_token()) ?>">
  <section class="card cam-card">
    <div id="reader"></div>
    <p class="cam-status" id="cam-status">Starting the camera…</p>
    <button type="button" class="btn btn-ghost" id="btn-camera" hidden><?= icon('camera', 18) ?>Turn camera on</button>
  </section>

  <section class="card gate-panel idle" id="scan-panel" aria-live="polite">
    <div class="gp-idle">
      <div class="gp-icon"><?= icon('gate', 44) ?></div>
      <h2>Ready to scan</h2>
      <p class="muted"><?= $mode === 'in' ? 'The student is marked present as soon as the QR code is read.' : 'Scan the student\'s QR code to start the dismissal check.' ?></p>
    </div>
    <div class="gp-result" hidden>
      <div class="gp-head"><span class="gp-icon"></span><h2></h2></div>
      <img class="gp-photo" alt="">
      <div class="gp-name"></div>
      <div class="gp-class muted"></div>
      <dl class="gp-times"></dl>
      <p class="gp-msg"></p>
      <p class="gp-note muted small"></p>
      <div class="gp-actions" hidden></div>
    </div>
  </section>
</div>

<section class="card scan-card">
  <form method="get" action="<?= e(base_path()) ?>/index.php" id="scan-form">
    <input type="hidden" name="url" value="gate/lookup">
    <input type="hidden" name="mode" value="<?= e($mode) ?>">
    <div class="scan-field">
      <?= icon('gate', 26) ?>
      <input class="scan-input" type="text" name="q" id="scan-input" autocomplete="off"
             placeholder="Or type a name or LRN">
    </div>
    <button class="btn btn-primary btn-lg"><?= icon('search', 18) ?>Find</button>
  </form>
</section>

<?php if (demo()): ?>
<section class="card">
  <h3>Demo shortcuts</h3>
  <p class="muted small">Tap a student to act as if you just scanned their QR code.</p>
  <div class="roster">
    <?php foreach ($students as $s): $st = $status[$s['id']]['state'] ?? 'absent'; ?>
      <a class="pick" data-scan="<?= e($s['qr_token']) ?>" href="<?= url('gate/lookup') ?>&mode=<?= e($mode) ?>&q=<?= urlencode($s['qr_token']) ?>">
        <img src="<?= e(avatar($s['full_name'], $s['photo'])) ?>" alt="">
        <div><strong><?= e($s['full_name']) ?></strong><small><?= e($s['grade']) ?>, <?= e($s['section']) ?></small><?= state_badge($st) ?></div>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
