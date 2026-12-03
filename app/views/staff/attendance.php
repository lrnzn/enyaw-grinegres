<?php
$q = function (array $over = []) use ($range, $from, $to) {
    return http_build_query(array_filter(array_merge(['range' => $range, 'date' => $from, 'from' => $from, 'to' => $to], $over), function ($v) { return $v !== '' && $v !== null; }));
};
$period = $from === $to ? date('l, M j, Y', strtotime($from)) : date('M j', strtotime($from)) . ' – ' . date('M j, Y', strtotime($to));
?>
<div class="page-head">
  <div><h1>Staff attendance</h1><p class="sub">Teachers and staff scan their QR code at the gate: the first scan is time-in, a later scan is time-out.</p></div>
  <div class="row-gap wrap">
    <a class="btn btn-ghost" href="<?= url('staff/cards') ?>"><?= icon('printer', 18) ?>QR cards</a>
    <a class="btn btn-ghost" href="<?= url('staff/attendanceExport') ?>&<?= e($q()) ?>"><?= icon('download', 18) ?>Download Excel</a>
  </div>
</div>

<div class="tabs">
  <a class="<?= $range === 'today' ? 'on' : '' ?>" href="<?= url('staff/attendance') ?>&range=today">Today</a>
  <a class="<?= $range === 'week' ? 'on' : '' ?>" href="<?= url('staff/attendance') ?>&<?= e($q(['range' => 'week', 'from' => '', 'to' => ''])) ?>">This week</a>
  <a class="<?= $range === 'month' ? 'on' : '' ?>" href="<?= url('staff/attendance') ?>&<?= e($q(['range' => 'month', 'from' => '', 'to' => ''])) ?>">Month</a>
  <a class="<?= $range === 'custom' ? 'on' : '' ?>" href="<?= url('staff/attendance') ?>&<?= e($q(['range' => 'custom'])) ?>">Custom range</a>
</div>

<form method="get" action="<?= e(base_path()) ?>/index.php" class="filters card">
  <input type="hidden" name="url" value="staff/attendance">
  <input type="hidden" name="range" value="<?= e($range === 'today' ? 'custom' : $range) ?>">
  <?php if ($range === 'week' || $range === 'month'): ?>
    <label><?= $range === 'month' ? 'Month of' : 'Week of' ?> <input type="date" name="date" value="<?= e($from) ?>"></label>
  <?php else: ?>
    <label>From <input type="date" name="from" value="<?= e($from) ?>"></label>
    <label>To <input type="date" name="to" value="<?= e($to) ?>"></label>
  <?php endif; ?>
  <button class="btn btn-primary">Show</button>
</form>

<p class="muted" style="margin:0 0 10px"><?= e($period) ?>: <?= count($rows) ?> record<?= count($rows) === 1 ? '' : 's' ?>.</p>
<div class="card table-wrap">
  <table>
    <thead><tr><th>Date</th><th>Name</th><th>Role</th><th>Time in</th><th>Time out</th><th>Hours</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e(date('M j, Y', strtotime($r['d']))) ?></td>
        <td><strong><?= e($r['name']) ?></strong></td>
        <td><?= e(role_label($r['role'])) ?></td>
        <td><?= e(fmt_time($r['time_in'])) ?></td>
        <td><?= $r['time_out'] ? e(fmt_time($r['time_out'])) : '<span class="muted">Still in</span>' ?></td>
        <td><?= $r['time_out'] ? e(number_format((strtotime($r['time_out']) - strtotime($r['time_in'])) / 3600, 1)) : '<span class="muted">—</span>' ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="muted center">No scans in this period yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<?php if ($missing): ?>
<h3 style="margin:22px 0 8px">Not scanned yet (<?= count($missing) ?>)</h3>
<div class="card"><p style="margin:0"><?php foreach ($missing as $i => $m): ?><?= $i ? ', ' : '' ?><?= e($m['name']) ?><?php endforeach; ?></p></div>
<?php endif; ?>
