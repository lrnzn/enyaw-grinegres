(function () {
  // Render QR codes (offline, via bundled qrcode.js)
  document.querySelectorAll('[data-qr]').forEach(function (el) {
    try {
      var qr = qrcode(0, 'M');
      qr.addData(el.getAttribute('data-qr'));
      qr.make();
      el.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 2, scalable: true });
    } catch (e) { el.textContent = el.getAttribute('data-qr'); }
  });

  // Drop-downs and dates that reload their page when changed (no "Show" button needed)
  document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
    el.addEventListener('change', function () { if (el.form) el.form.submit(); });
  });

  // "Mark all present" on the attendance pages
  document.querySelectorAll('[data-mark-all]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var v = btn.getAttribute('data-mark-all');
      document.querySelectorAll('select.status-select').forEach(function (s) { s.value = v; });
      document.querySelectorAll('.tap input[type=radio][value="' + v + '"]').forEach(function (r) { r.checked = true; });
    });
  });

  // Live clock and date in the sidebar
  var clock = document.querySelector('[data-clock]');
  var dateEl = document.querySelector('[data-date]');
  if (clock) {
    var tick = function () {
      var now = new Date();
      clock.textContent = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
      if (dateEl) dateEl.textContent = now.toLocaleDateString([], { weekday: 'long', month: 'short', day: 'numeric' });
    };
    tick(); setInterval(tick, 15000);
  }

  // Confirm dialogs on risky forms
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (!confirm(f.getAttribute('data-confirm'))) ev.preventDefault();
    });
  });


  // Photo upload: live preview + friendly size/type check before sending
  document.querySelectorAll('input[type=file][data-preview]').forEach(function (inp) {
    var maxMb = parseFloat(inp.getAttribute('data-max-mb') || '5');
    var current = inp.getAttribute('data-current');
    var box = document.createElement('div');
    box.className = 'photo-preview'; box.hidden = true;
    box.innerHTML = '<img alt="Preview of the chosen photo"><div><strong></strong><small class="muted"></small>' +
                    '<button type="button" class="btn btn-ghost btn-sm">Remove photo</button></div>';
    var err = document.createElement('div');
    err.className = 'field-error'; err.hidden = true; err.setAttribute('role', 'alert');
    inp.insertAdjacentElement('afterend', box);
    box.insertAdjacentElement('afterend', err);
    var img = box.querySelector('img'), nameEl = box.querySelector('strong'),
        metaEl = box.querySelector('small'), clearBtn = box.querySelector('button'), url = null;

    function drop() { if (url) { URL.revokeObjectURL(url); url = null; } }
    function showCurrent() {
      drop();
      if (current) {
        img.src = current; nameEl.textContent = 'Current photo';
        metaEl.textContent = 'Choose a file to replace it.'; clearBtn.hidden = true; box.hidden = false;
      } else { box.hidden = true; }
    }
    function fail(msg) { inp.value = ''; err.textContent = msg; err.hidden = false; showCurrent(); }

    inp.addEventListener('change', function () {
      err.hidden = true;
      var f = inp.files && inp.files[0];
      if (!f) { showCurrent(); return; }
      if (!/^image\/(jpeg|png|webp)$/.test(f.type)) { fail('Please choose a JPG, PNG or WEBP image.'); return; }
      if (f.size > maxMb * 1024 * 1024) {
        fail('That photo is ' + (f.size / 1048576).toFixed(1) + ' MB. The limit is ' + maxMb + ' MB. Please choose a smaller one.'); return;
      }
      drop(); url = URL.createObjectURL(f);
      img.src = url; nameEl.textContent = f.name;
      metaEl.textContent = (f.size / 1048576).toFixed(2) + ' MB. This is how it will look.';
      clearBtn.hidden = false; box.hidden = false;
    });
    clearBtn.addEventListener('click', function () { inp.value = ''; err.hidden = true; showCurrent(); });
    showCurrent();
  });

  // Print button
  document.querySelectorAll('[data-print]').forEach(function (b) {
    b.addEventListener('click', function () { window.print(); });
  });

  // Phone menu: slide-in navigation
  var sb = document.getElementById('sidebar'), mb = document.querySelector('[data-menu]'), bd = document.querySelector('[data-menu-close]');
  function menu(open) {
    if (!sb) return;
    sb.classList.toggle('open', open);
    if (bd) bd.classList.toggle('show', open);
    if (mb) mb.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  if (mb) mb.addEventListener('click', function () { menu(!sb.classList.contains('open')); });
  if (bd) bd.addEventListener('click', function () { menu(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') menu(false); });
  if (sb) sb.querySelectorAll('nav a').forEach(function (a) { a.addEventListener('click', function () { menu(false); }); });

  // Show / hide password
  document.querySelectorAll('[data-toggle-password]').forEach(function (b) {
    b.addEventListener('click', function () {
      var i = b.parentNode.querySelector('input');
      var show = i.type === 'password';
      i.type = show ? 'text' : 'password';
      b.textContent = show ? 'Hide' : 'Show';
    });
  });

  // Messages: on the login page they float; success and info messages disappear after 4 seconds
  var onLogin = !!document.querySelector('.auth-wrap');
  document.querySelectorAll('.alert[data-flash]').forEach(function (a) {
    if (onLogin) a.classList.add('toast');
    if (a.classList.contains('alert-success') || a.classList.contains('alert-info')) {
      setTimeout(function () {
        a.classList.add('fade-out');
        setTimeout(function () { if (a.parentNode) a.parentNode.removeChild(a); }, 450);
      }, 4000);
    }
  });

  // Auto-return to gate screen after a successful action
  var res = document.querySelector('[data-redirect-after]');
  if (res) {
    var left = parseInt(res.getAttribute('data-redirect-after'), 10);
    var to = res.getAttribute('data-redirect-to');
    var note = res.querySelector('[data-countdown]');
    var t = setInterval(function () {
      left--;
      if (note) note.textContent = 'Returning to the gate screen in ' + left + ' seconds.';
      if (left <= 0) { clearInterval(t); window.location = to; }
    }, 1000);
  }

  // Keep the scan box focused (USB scanners type like a keyboard)
  var input = document.getElementById('scan-input');
  if (input && window.matchMedia && window.matchMedia('(pointer:fine)').matches) {   // not on touch screens: it would pop up the keyboard
    input.focus();
    document.addEventListener('click', function (e) {
      if (!e.target.closest('a,button,select,input,summary')) input.focus();
    });
  }

  // Gate: the camera starts by itself and every scan is sent straight to the server (no page reload, no confirm step).
  var gate = document.getElementById('gate');
  if (gate) {
    var panel = document.getElementById('scan-panel');
    var idle = panel.querySelector('.gp-idle'), result = panel.querySelector('.gp-result');
    var status = document.getElementById('cam-status'), retry = document.getElementById('btn-camera');
    var form = document.getElementById('scan-form');
    var lastText = '', lastAt = 0, busy = false, resetTimer = null, scanner = null;

    var beep = function (kind) {
      try {
        var C = window.AudioContext || window.webkitAudioContext; if (!C) return;
        var ctx = beep.ctx = beep.ctx || new C();
        var tones = kind === 'ok' ? [[880, 0]] : kind === 'warn' ? [[520, 0]] : [[300, 0], [300, 0.2]];
        tones.forEach(function (t) {
          var o = ctx.createOscillator(), g = ctx.createGain();
          o.frequency.value = t[0]; g.gain.value = 0.12; o.connect(g); g.connect(ctx.destination);
          o.start(ctx.currentTime + t[1]); o.stop(ctx.currentTime + t[1] + 0.15);
        });
      } catch (e) {}
    };

    var showIdle = function () { panel.className = 'card gate-panel idle'; idle.hidden = false; result.hidden = true; };
    var show = function (d) {
      var kind = d.type === 'ok' ? 'ok' : (d.type === 'warn' ? 'warn' : 'error');
      panel.className = 'card gate-panel ' + kind;
      idle.hidden = true; result.hidden = false;
      result.querySelector('h2').textContent = d.title || '';
      result.querySelector('.gp-icon').textContent = kind === 'ok' ? '✓' : (kind === 'warn' ? '!' : '✕');
      var photo = result.querySelector('.gp-photo'), person = d.person;
      photo.hidden = !person; if (person) photo.src = person.photo;
      result.querySelector('.gp-name').textContent = person ? person.name : '';
      result.querySelector('.gp-class').textContent = person ? person.class : '';
      var dl = result.querySelector('.gp-times'); dl.innerHTML = '';
      Object.keys(d.times || {}).forEach(function (k) {
        var dt = document.createElement('dt'), dd = document.createElement('dd');
        dt.textContent = k; dd.textContent = d.times[k]; dl.appendChild(dt); dl.appendChild(dd);
      });
      result.querySelector('.gp-msg').textContent = d.message || '';
      var note = '';
      if (d.type === 'ok' && d.kind === 'student') note = d.notified ? 'The parents were notified.' : 'No parent message was sent (no email on file).';
      result.querySelector('.gp-note').textContent = note;
      var acts = result.querySelector('.gp-actions'); acts.innerHTML = ''; acts.hidden = !d.action;
      if (d.action) {
        var b = document.createElement('button'); b.type = 'button'; b.className = 'btn btn-primary btn-xl'; b.textContent = d.action.label;
        b.addEventListener('click', function () {
          b.disabled = true;
          var fd = new FormData(); fd.append('_csrf', gate.getAttribute('data-csrf'));
          fetch(d.action.url, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (r) { if ((r.headers.get('content-type') || '').indexOf('json') < 0) throw new Error('not json'); return r.json(); })
            .then(show)
            .catch(function () { fail('Your sign-in may have expired, or the connection dropped. Refresh the page and try again.'); });
        });
        acts.appendChild(b);
      }
      beep(kind);
      clearTimeout(resetTimer); resetTimer = setTimeout(showIdle, d.action ? 20000 : 8000);
    };
    var fail = function (msg) { show({ type: 'error', title: 'Could not record', message: msg }); };

    var send = function (text) {
      text = (text || '').trim(); if (!text || busy) return;
      busy = true;
      var fd = new FormData(); fd.append('q', text); fd.append('mode', gate.getAttribute('data-mode')); fd.append('_csrf', gate.getAttribute('data-csrf'));
      fetch(gate.getAttribute('data-scan-url'), { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) {
          if ((r.headers.get('content-type') || '').indexOf('json') < 0) throw new Error('not json');
          return r.json();
        })
        .then(function (d) {
          if (d.type === 'redirect') { window.location = d.url; return; }
          if (d.type === 'empty') return;
          show(d);
        })
        .catch(function () { fail('Your sign-in may have expired, or the connection dropped. Refresh the page and try again.'); })
        .then(function () { busy = false; });
    };

    // typed name / LRN / USB scanner
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var i = document.getElementById('scan-input'); lastText = ''; send(i.value); i.value = '';
    });
    // demo shortcuts
    document.querySelectorAll('[data-scan]').forEach(function (a) {
      a.addEventListener('click', function (e) { e.preventDefault(); lastText = ''; send(a.getAttribute('data-scan')); });
    });

    var startCamera = function () {
      retry.hidden = true; status.textContent = 'Starting the camera…';
      if (typeof Html5Qrcode === 'undefined') { status.textContent = 'The camera scanner could not load. Use the box below.'; retry.hidden = false; return; }
      scanner = scanner || new Html5Qrcode('reader');
      scanner.start({ facingMode: 'environment' },
        { fps: 10, qrbox: function (w, h) { var m = Math.floor(Math.min(w, h) * 0.7); return { width: m, height: m }; } },
        function (text) {
          var now = Date.now();
          if (text === lastText && now - lastAt < 6000) return;     // the same code held in front of the camera
          lastText = text; lastAt = now; send(text);
        })
        .then(function () { status.textContent = 'Camera on. Hold a QR code in front of it.'; })
        .catch(function (err) {
          status.textContent = 'The camera could not start. Allow camera access in the browser (the page must be https), then tap the button. You can still type a name or LRN below.';
          retry.hidden = false;
        });
    };
    retry.addEventListener('click', startCamera);
    startCamera();
  }
})();

// Schedules: click the timetable to add a class, click a class to change it
(function () {
  var tg = document.getElementById('tg'), dlg = document.getElementById('class-dialog');
  if (!tg || !dlg || tg.getAttribute('data-editable') !== '1') return;
  var form = document.getElementById('class-form'), del = document.getElementById('cd-delete');
  var t0 = parseFloat(tg.getAttribute('data-t0')), px = parseFloat(tg.getAttribute('data-px'));
  var $ = function (id) { return document.getElementById(id); };
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function hm(m) { m = Math.max(0, Math.min(m, 24 * 60 - 1)); return pad(Math.floor(m / 60)) + ':' + pad(m % 60); }
  function show() { if (dlg.showModal) dlg.showModal(); else dlg.setAttribute('open', ''); }
  function hide() { if (dlg.close) dlg.close(); else dlg.removeAttribute('open'); }

  function openDialog(d) {
    var edit = !!d.id;
    form.elements.id.value = d.id || 0;
    form.elements.start_time.value = d.start; form.elements.end_time.value = d.end;
    if (d.subject) form.elements.subject.value = d.subject;
    if (d.teacher) form.elements.teacher.value = d.teacher;
    $('cd-title').textContent = edit ? 'Change ' + d.name : 'Add class';
    $('cd-days-new').hidden = edit; $('cd-day-one').hidden = !edit || d.locked;
    $('cd-locked').hidden = !(edit && d.locked); $('cd-remove').hidden = !edit || d.locked;
    form.elements.subject.disabled = !!d.locked;
    if (!d.locked) form.elements.subject.disabled = false;
    var boxes = form.querySelectorAll('input[name="days[]"]');
    for (var i = 0; i < boxes.length; i++) boxes[i].checked = !edit && String(boxes[i].value) === String(d.day);
    if (edit) form.elements.day.value = d.day;
    del.action = dlg.getAttribute('data-delete-url') + (d.id || 0);
    show();
  }

  var ghost = document.createElement('div'); ghost.className = 'tg-ghost'; ghost.innerHTML = '<span>+ Add class</span>'; ghost.hidden = true;
  var days = tg.querySelectorAll('.tg-day');
  function slotAt(day, ev) {
    var y = ev.clientY - day.getBoundingClientRect().top;
    return t0 + Math.floor(y / px / 30) * 30;
  }
  Array.prototype.forEach.call(days, function (day) {
    day.addEventListener('mousemove', function (ev) {
      if (ev.target.closest('.slot')) { ghost.hidden = true; return; }
      var m = slotAt(day, ev);
      if (ghost.parentNode !== day) day.appendChild(ghost);
      ghost.style.top = (m - t0) * px + 'px'; ghost.style.height = 30 * px + 'px'; ghost.hidden = false;
    });
    day.addEventListener('mouseleave', function () { ghost.hidden = true; });
    day.addEventListener('click', function (ev) {
      var slot = ev.target.closest('.slot');
      if (slot) {
        openDialog({ id: slot.dataset.id, day: slot.dataset.day, subject: slot.dataset.subject, teacher: slot.dataset.teacher,
                     start: slot.dataset.start, end: slot.dataset.end, name: slot.dataset.name, locked: slot.dataset.locked === '1' });
        return;
      }
      var m = slotAt(day, ev);
      openDialog({ id: 0, day: day.getAttribute('data-day'), start: hm(m), end: hm(m + 60), name: '' });
    });
  });

  $('cd-cancel').addEventListener('click', hide);
  dlg.addEventListener('click', function (ev) { if (ev.target === dlg) hide(); });
  $('cd-remove').addEventListener('click', function () {
    if (confirm('Remove this class from the timetable?')) del.submit();
  });
  form.addEventListener('submit', function () { form.elements.subject.disabled = false; });
})();
