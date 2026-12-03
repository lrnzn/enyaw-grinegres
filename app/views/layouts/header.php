<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#14463A">
<title><?= e($title) ?> · <?= e(config('app_name')) ?></title>
<?php if (school_logo()): ?><link rel="icon" href="<?= e(school_logo()) ?>"><link rel="apple-touch-icon" href="<?= e(school_logo()) ?>"><?php endif; ?>
<link rel="preload" href="<?= e(base_path()) ?>/assets/fonts/lexend-400.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
</head>
<body>
<?php if ($user): ?>
<div class="app">
  <button type="button" class="menu-btn" data-menu aria-label="Open menu" aria-controls="sidebar" aria-expanded="false"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
  <div class="backdrop" data-menu-close></div>
  <aside class="sidebar" id="sidebar">
    <div class="brand<?= school_logo() ? ' brand-big' : '' ?>">
      <div class="brand-logo<?= school_logo() ? " has-logo" : "" ?>"><?= brand_mark() ?></div>
      <div><strong><?= e(config('app_name')) ?></strong><small><?= e(config('school_name')) ?></small></div>
    </div>
    <nav aria-label="Main">
      <?php if (is_admin()): ?>
        <a href="<?= url('dashboard') ?>" class="<?= $active === 'dashboard' ? 'on' : '' ?>"><?= icon('dashboard') ?>Dashboard</a>
      <?php endif; ?>
      <a href="<?= url('gate') ?>"     class="<?= $active === 'gate' ? 'on' : '' ?>"><?= icon('gate') ?>Gate station</a>
      <a href="<?= url('students') ?>" class="<?= $active === 'students' ? 'on' : '' ?>"><?= icon('students') ?>Students</a>
      <?php if (is_admin() || is_teacher()): ?>
        <a href="<?= url('attendance') ?>" class="<?= $active === 'attendance' ? 'on' : '' ?>"><?= icon('calendar') ?>Attendance</a>
      <?php endif; ?>
      <a href="<?= url('logs') ?>"     class="<?= $active === 'logs' ? 'on' : '' ?>"><?= icon('logs') ?>Activity logs</a>
      <?php if (is_admin()): ?>
        <div class="nav-label">Administration</div>
        <a href="<?= url('sections') ?>" class="<?= $active === 'sections' ? 'on' : '' ?>"><?= icon('layers') ?>Sections</a>
        <a href="<?= url('schedule') ?>" class="<?= $active === 'schedule' ? 'on' : '' ?>"><?= icon('clock') ?>Schedules</a>
        <a href="<?= url('notifications') ?>" class="<?= $active === 'messages' ? 'on' : '' ?>"><?= icon('phone') ?>Messages</a>
        <a href="<?= url('staff/attendance') ?>" class="<?= $active === 'staffatt' ? 'on' : '' ?>"><?= icon('clock') ?>Staff attendance</a>
        <a href="<?= url('staff') ?>"    class="<?= $active === 'staff' ? 'on' : '' ?>"><?= icon('users') ?>Staff accounts</a>
        <a href="<?= url('logs/audit') ?>" class="<?= $active === 'audit' ? 'on' : '' ?>"><?= icon('clock') ?>Audit trail</a>
      <?php endif; ?>
    </nav>
    <div class="side-user">
      <div class="clock" data-clock></div>
      <div class="date" data-date></div>
      <div class="who">
        <div class="av"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></div>
        <div><b><?= e($user['name']) ?></b><small><?= e(role_label($user['role'])) ?></small></div>
      </div>
      <form method="post" action="<?= url('auth/logout') ?>"><?= csrf_field() ?>
        <button class="btn btn-ghost btn-sm"><?= icon('logout', 16) ?>Sign out</button></form>
    </div>
  </aside>
  <main class="main"><div class="wrap">
<?php else: ?>
<main class="auth-wrap">
<?php endif; ?>
<?php if ($user && is_teacher() && Section::mineIds() === [] && in_array($active ?? '', ['students', 'attendance', 'logs', 'sheet'], true)): ?>
  <div class="alert alert-error" role="status"><?= icon('alert', 20) ?><span>No classes are assigned to you yet. Ask the Vice Principal to add your schedule or make you a class adviser.</span></div>
<?php endif; ?>
<?php foreach (get_flash() as $fl): ?>
  <div class="alert alert-<?= e($fl["type"]) ?>" role="status" data-flash><?= icon($fl['type'] === 'success' ? 'check' : 'alert', 20) ?><span><?= e($fl['msg']) ?></span></div>
<?php endforeach; ?>
