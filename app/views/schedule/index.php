<div class="page-head">
  <div><h1>Schedules</h1><p class="sub">Click an empty spot on the timetable to add a class, or click a class to change it. Teachers then mark attendance for their own classes.</p></div>
</div>

<section class="card sched-card">
  <?php if (!$sections): ?>
    <p class="muted">Add a section first (Administration &gt; Sections).</p>
  <?php else: ?>
  <form method="get" action="<?= e(base_path()) ?>/index.php" class="inline-form">
    <input type="hidden" name="url" value="schedule">
    <label>Section
      <select name="section" data-autosubmit>
        <?php foreach ($sections as $sec): ?>
          <option value="<?= (int)$sec['id'] ?>" <?= (int)$section === (int)$sec['id'] ? 'selected' : '' ?>><?= e($sec['label']) ?> (<?= e($sec['school_year']) ?>)</option>
        <?php endforeach; ?>
      </select></label>
    <noscript><button class="btn btn-primary">Show</button></noscript>
  </form>

  <?php
    $ready = $subjects && $teachers;
    $mins = function ($t) { return (int)substr($t, 0, 2) * 60 + (int)substr($t, 3, 2); };
    $t0 = 7 * 60; $t1 = 17 * 60;                                        // 7:00 AM to 5:00 PM, wider if a class needs it
    foreach ($classes as $c) { $t0 = min($t0, (int)(floor($mins($c['start_time']) / 30) * 30)); $t1 = max($t1, (int)(ceil($mins($c['end_time']) / 30) * 30)); }
    $PX = 1.5; $H = ($t1 - $t0) * $PX;
    $fmt = function ($m) { return sprintf('%02d:%02d', intdiv($m, 60), $m % 60); };
    $byDay = [];
    foreach ($classes as $c) $byDay[(int)$c['day_of_week']][] = $c;
    $secLabel = '';
    foreach ($sections as $sec) if ((int)$sec['id'] === (int)$section) $secLabel = $sec['label'] . ' (' . $sec['school_year'] . ')';
  ?>
  <h4 style="margin:16px 0 0">Weekly timetable: <?= e($secLabel) ?></h4>
  <?php if (!$ready): ?>
    <div class="alert alert-warning" style="margin-top:12px"><?= icon('alert', 20) ?><span>To add classes you need at least one subject (below) and one active teacher account (Administration &gt; Staff accounts).</span></div>
  <?php endif; ?>
  <div class="tg-wrap"><div class="tg" id="tg" data-t0="<?= $t0 ?>" data-px="<?= $PX ?>" data-editable="<?= $ready ? 1 : 0 ?>">
    <div class="tg-head"><div class="tg-time">Time</div><?php foreach (Schedule::DAYS as $d => $dn): ?><div><?= e($dn) ?></div><?php endforeach; ?></div>
    <div class="tg-body" style="height:<?= $H ?>px">
      <div class="tg-time tg-axis">
        <?php for ($m = $t0; $m < $t1; $m += 30): ?><span style="top:<?= ($m - $t0) * $PX ?>px"><?= $fmt($m) ?> - <?= $fmt($m + 30) ?></span><?php endfor; ?>
      </div>
      <?php foreach (Schedule::DAYS as $d => $dn): ?>
      <div class="tg-day" data-day="<?= $d ?>" style="height:<?= $H ?>px">
        <?php foreach ($byDay[$d] ?? [] as $c): $cs = $mins($c['start_time']); $ce = $mins($c['end_time']); ?>
          <button type="button" class="slot c<?= (int)$c['subject_id'] % 8 ?>" style="top:<?= ($cs - $t0) * $PX ?>px;height:<?= ($ce - $cs) * $PX ?>px"
            data-id="<?= (int)$c['id'] ?>" data-day="<?= $d ?>" data-subject="<?= (int)$c['subject_id'] ?>" data-teacher="<?= (int)$c['teacher_id'] ?>"
            data-start="<?= e($c['start_time']) ?>" data-end="<?= e($c['end_time']) ?>" data-name="<?= e($c['subject']) ?>" data-locked="<?= !empty($c['has_att']) ? 1 : 0 ?>">
            <b><?= e($c['subject']) ?></b><span><?= e($c['teacher']) ?></span><small><?= e($c['start_time']) ?> - <?= e($c['end_time']) ?></small>
          </button>
        <?php endforeach; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div></div>
  <p class="muted small" style="margin-top:8px">Each class can have its own start and end time, so different sections can use different times.</p>
  <?php endif; ?>
</section>

<section class="card sched-card">
  <h3>Subjects</h3>
  <?php if (!$subjects): ?>
    <p class="muted">No subjects yet. Add them below, or start from a sample list.</p>
    <form method="post" action="<?= url('schedule/samples') ?>"><?= csrf_field() ?><input type="hidden" name="what" value="subjects">
      <button class="btn btn-ghost">Use sample subjects</button></form>
  <?php else: ?>
  <div class="chips">
    <?php foreach ($subjects as $s): ?>
      <form method="post" action="<?= url('schedule/deleteSubject/' . $s['id']) ?>" data-confirm="Remove <?= e($s['name']) ?>?" class="chip"><?= csrf_field() ?>
        <span><?= e($s['name']) ?></span>
        <?php if (!$s['used']): ?><button aria-label="Remove <?= e($s['name']) ?>" title="Remove">&times;</button><?php endif; ?>
      </form>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <form method="post" action="<?= url('schedule/addSubject') ?>" class="inline-form" style="margin-top:14px"><?= csrf_field() ?>
    <label>New subject <input name="name" maxlength="80" placeholder="e.g. Music" required></label>
    <button class="btn btn-primary">Add subject</button>
  </form>
</section>

<?php if (!empty($sections) && $subjects && $teachers): ?>
<dialog id="class-dialog" class="class-dialog" data-delete-url="<?= url('schedule/deleteClass/') ?>">
  <form method="post" action="<?= url('schedule/saveClass') ?>" id="class-form"><?= csrf_field() ?>
    <input type="hidden" name="id" value="0">
    <input type="hidden" name="section" value="<?= (int)$section ?>">
    <h3 id="cd-title">Add class</h3>
    <div class="form-grid">
      <label>Subject <select name="subject" required><?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></label>
      <label>Teacher <select name="teacher" required><?php foreach ($teachers as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach; ?></select></label>
      <label>Starts <input type="time" name="start_time" required></label>
      <label>Ends <input type="time" name="end_time" required></label>
      <div class="span2" id="cd-days-new"><span class="lbl">Days</span>
        <div class="daypick"><?php foreach (Schedule::DAYS as $k => $v): ?><label class="daybox"><input type="checkbox" name="days[]" value="<?= $k ?>"><span><?= e(substr($v, 0, 3)) ?></span></label><?php endforeach; ?></div>
      </div>
      <label class="span2" id="cd-day-one" hidden>Day <select name="day"><?php foreach (Schedule::DAYS as $k => $v): ?><option value="<?= $k ?>"><?= e($v) ?></option><?php endforeach; ?></select></label>
    </div>
    <p class="muted small" id="cd-locked" hidden>This class already has attendance records, so its subject and day stay as they are. You can still change the teacher and the time.</p>
    <div class="cd-actions">
      <button type="button" class="btn btn-danger-ghost" id="cd-remove" hidden>Remove class</button>
      <span class="grow"></span>
      <button type="button" class="btn btn-ghost" id="cd-cancel">Cancel</button>
      <button class="btn btn-primary">Save class</button>
    </div>
  </form>
  <form method="post" id="cd-delete" hidden><?= csrf_field() ?></form>
</dialog>
<?php endif; ?>
