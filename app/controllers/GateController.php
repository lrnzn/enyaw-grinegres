<?php
/**
 * The gate: the heart of the system.
 * mode "in"  = morning drop-off (record time-in)
 * mode "out" = dismissal (verify guardian, record release)
 *
 * Every action that changes a student's status runs inside a database transaction that
 * locks the student's row, so two scans (or a replayed request) can never both succeed.
 */
class GateController extends Controller
{
    private function mode()
    {
        $m = $_GET['mode'] ?? $_POST['mode'] ?? (date('H') < 12 ? 'in' : 'out');   // mornings open on drop-off, afternoons on dismissal
        return $m === 'in' ? 'in' : 'out';
    }

    private function uid() { return current_user()['id']; }

    public function index()
    {
        $this->requireLogin();
        $this->view('gate/index', [
            'title' => 'Gate station', 'active' => 'gate', 'mode' => $this->mode(),
            'students' => demo() ? Student::search('', true) : [], 'status' => Log::statusMap(),
            'scripts' => ['js/html5-qrcode.min.js'],
        ]);
    }

    /** Scan result or typed search (enrolled students only). */
    public function lookup()
    {
        $this->requireLogin();
        $mode = $this->mode();
        $q = trim($_GET['q'] ?? '');
        if ($q === '') $this->redirect(url('gate') . '&mode=' . $mode);

        $s = Student::findByToken($q);
        if ($s && $s['status'] === 'enrolled') $this->redirect(url('gate/verify/' . $s['id']) . '&mode=' . $mode);
        $found = Student::search($q, true);
        if (count($found) === 1) $this->redirect(url('gate/verify/' . $found[0]['id']) . '&mode=' . $mode);
        if (!$found) {
            flash('error', $this->notFound($q));
            $this->redirect(url('gate') . '&mode=' . $mode);
        }
        $this->view('gate/results', ['title' => 'Select student', 'active' => 'gate',
            'mode' => $mode, 'q' => $q, 'found' => $found, 'status' => Log::statusMap()]);
    }

    public function verify($id = 0)
    {
        $this->requireLogin();
        $s = Student::find($id);
        if (!$s || $s['status'] !== 'enrolled') { flash('error', 'Student not found.'); $this->redirect(url('gate')); }
        $this->view('gate/verify', [
            'title' => 'Verify', 'active' => 'gate', 'mode' => $this->mode(),
            's' => $s, 'guardians' => Student::guardians($id), 'state' => Log::statusOf((int)$id),
        ]);
    }

    /** Morning drop-off (the confirm button on the student page, and the name list when several students match). */
    public function timein($id = 0)
    {
        $this->post();
        $this->requireLogin();
        $s = Student::find($id) ?: $this->back('Student not found.');
        try {
            $logId = $this->recordTimeIn($s);
        } catch (GateBlocked $e) {
            flash('warning', $e->getMessage());
            $this->redirect(url('gate') . '&mode=in');
        }
        $this->redirect(url('gate/done/' . $logId));
    }

    /** Saves the time-in (once per day) and tells the parents. Throws GateBlocked when the student already has a record today. */
    private function recordTimeIn(array $s)
    {
        $id = $s['id'];
        $logId = Database::transaction(function () use ($id, $s) {
            Log::lock($id);
            $state = Log::statusOf((int)$id);
            if ($state['state'] !== 'absent') {
                throw new GateBlocked($s['full_name'] . ' already has a record for today (' . ($state['state'] === 'released' ? 'already released' : 'already timed in') . ').');
            }
            $logId = Log::record($id, 'TIME_IN', null, null, null, $this->uid());
            Attendance::markPresent($id, $this->uid());
            return $logId;
        });
        Notifier::notify($id, 'arrival', $logId);   // after the time-in is saved; never blocks the gate
        return $logId;
    }

    /** Anything that does not look like a name or LRN is a QR code from somewhere else (Wi-Fi, website...). Never show what it contains. */
    private function notFound($q)
    {
        $isCode = stripos($q, 'STU-') === 0 || stripos($q, 'STF-') === 0 || strlen($q) > 40 || preg_match('/[^\p{L}\p{N}\s.\'\-,]/u', $q);
        return $isCode ? 'This QR code is not registered in the system.'
                       : 'No enrolled student found for "' . $q . '". Try the QR code, LRN or name.';
    }

    private function json(array $a)
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($a, JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function studentCard(array $s)
    {
        return ['name' => $s['full_name'], 'class' => trim(($s['grade'] ?? '') . ($s['section'] ? ', ' . $s['section'] : '')),
                'photo' => avatar($s['full_name'], $s['photo'] ?? null)];
    }

    /**
     * The automatic camera and the scan box both end up here (no page reload, no confirmation step).
     * Morning: a student's QR records the time-in at once and the result shows beside the camera.
     * Dismissal: the student's QR opens the guardian check. A staff or teacher QR records their own time-in / time-out in either mode.
     */
    /** The student was released earlier and is back on campus (clinic visit, forgot something, released by mistake). The earlier records stay. JSON, like scan(). */
    public function returned($id = 0)
    {
        $this->post();
        $this->requireLogin();
        $s = Student::find($id);
        if (!$s || $s['status'] !== 'enrolled') $this->json(['type' => 'error', 'title' => 'Not found', 'message' => 'Student not found.']);
        try {
            $logId = Database::transaction(function () use ($id, $s) {
                Log::lock($id);
                $st = Log::statusOf((int)$id);
                if ($st['state'] !== 'released') {
                    throw new GateBlocked($s['full_name'] . ($st['state'] === 'on_campus' ? ' is already on campus.' : ' has no time-in today.'));
                }
                return Log::record($id, 'RETURNED', null, null, 'Came back to campus after being released.', $this->uid());
            });
        } catch (GateBlocked $e) {
            $this->json(['type' => 'warn', 'kind' => 'student', 'title' => 'Nothing to change', 'message' => $e->getMessage(), 'person' => $this->studentCard($s)]);
        }
        Notifier::notify($id, 'arrival', $logId);
        $st = Log::statusOf((int)$id);
        $this->json(['type' => 'ok', 'kind' => 'student', 'title' => 'Back on campus', 'message' => $s['full_name'] . ' is back on campus. At dismissal the guardian is checked again.',
            'person' => $this->studentCard($s), 'times' => ['Time in' => fmt_time($st['in']), 'Came back' => fmt_time(date('Y-m-d H:i:s'))]]);
    }

    /** Admin only: the student was released by mistake. Puts the student back on campus and keeps both records. */
    public function cancelRelease($id = 0)
    {
        $this->post();
        $this->requireAdmin();
        $s = Student::find($id) ?: $this->back('Student not found.');
        try {
            $logId = Database::transaction(function () use ($id, $s) {
                Log::lock($id);
                if (Log::statusOf((int)$id)['state'] !== 'released') throw new GateBlocked($s['full_name'] . ' is not marked as released today.');
                return Log::record($id, 'RETURNED', null, null, 'Release cancelled by ' . (current_user()['name'] ?? 'the admin') . ' (released by mistake).', $this->uid());
            });
        } catch (GateBlocked $e) {
            flash('warning', $e->getMessage());
            $this->redirect(url('students/show/' . (int)$id));
        }
        Audit::record('RELEASE_CANCELLED', 'student', (int)$id, $s['full_name']);
        Notifier::notify($id, 'arrival', $logId);
        flash('success', $s['full_name'] . ' is back on campus. The earlier release stays in the log.');
        $this->redirect(url('students/show/' . (int)$id));
    }

    public function scan()
    {
        $this->post();
        $this->requireLogin();
        $mode = $this->mode();
        $q = trim($_POST['q'] ?? '');
        if ($q === '') $this->json(['type' => 'empty']);

        if (stripos($q, 'STF-') === 0) {                                   // staff or teacher
            $u = User::findByToken($q);
            if (!$u) $this->json(['type' => 'unknown', 'title' => 'Not registered', 'message' => 'This QR code is not registered in the system.']);
            $r = StaffAttendance::scan($u['id']);
            $titles = ['in' => 'Time-in recorded', 'out' => 'Time-out recorded', 'again' => 'Already scanned'];
            $msg = ['in' => $u['name'] . ' is marked present.', 'out' => 'Have a safe trip home, ' . $u['first_name'] . '.',
                    'again' => $u['name'] . ' was just scanned. A second scan counts as time-out after 5 minutes.'];
            $this->json(['type' => $r['action'] === 'again' ? 'warn' : 'ok', 'kind' => 'staff', 'title' => $titles[$r['action']], 'message' => $msg[$r['action']],
                'person' => ['name' => $u['name'], 'class' => role_label($u['role']), 'photo' => avatar($u['name'], null)],
                'times' => ['Time in' => fmt_time($r['time_in']), 'Time out' => fmt_time($r['time_out'])]]);
        }

        $s = Student::findByToken($q);
        if ($s && $s['status'] !== 'enrolled') $this->json(['type' => 'error', 'title' => 'Not enrolled', 'message' => $s['full_name'] . ' is not currently enrolled.']);
        if (!$s) {
            $found = Student::search($q, true);
            if (count($found) > 1) $this->json(['type' => 'redirect', 'url' => url('gate/lookup') . '&mode=' . $mode . '&q=' . urlencode($q)]);
            if (!$found) $this->json(['type' => 'unknown', 'title' => 'Not found', 'message' => $this->notFound($q)]);
            $s = $found[0];
        }

        if ($mode === 'out') $this->json(['type' => 'redirect', 'url' => url('gate/verify/' . $s['id']) . '&mode=out']);

        try {
            $logId = $this->recordTimeIn($s);
        } catch (GateBlocked $e) {
            $st = Log::statusOf((int)$s['id']);
            $out = ['type' => 'warn', 'kind' => 'student', 'title' => 'Already recorded today', 'message' => $e->getMessage(),
                'person' => $this->studentCard($s), 'times' => ['Time in' => fmt_time($st['in']), 'Time out' => fmt_time($st['out'])]];
            if ($st['state'] === 'released') {                              // went home earlier: one tap records that the student came back
                $out['title'] = 'Already went home today';
                $out['message'] = $s['full_name'] . ' was released at ' . fmt_time($st['out']) . '. Did the student come back?';
                $out['action'] = ['label' => 'Student came back', 'url' => url('gate/returned/' . (int)$s['id'])];
            }
            $this->json($out);
        }
        $sent = 0;
        foreach (Notification::forLog($logId) as $n) if (in_array($n['status'], ['sent', 'simulated'], true)) $sent++;
        $this->json(['type' => 'ok', 'kind' => 'student', 'title' => 'Time-in recorded', 'message' => $s['full_name'] . ' is marked present.',
            'person' => $this->studentCard($s), 'times' => ['Time in' => fmt_time(date('Y-m-d H:i:s'))],
            'notified' => $sent]);
    }

    /** Dismissal: the registered guardian was matched by face. */
    public function release($id = 0)
    {
        $this->post();
        $this->requireLogin();
        $s = Student::find($id) ?: $this->back('Student not found.');
        $gid = (int)($_POST['guardian_id'] ?? 0);
        try {
            $logId = Database::transaction(function () use ($id, $gid, $s) {
                Log::lock($id);
                // Server-side checks: never trust the button on the page.
                if (!Guardian::authorizedLink($id, $gid)) {
                    throw new GateBlocked('That person is not an authorized guardian for this student. Release blocked.');
                }
                $state = Log::statusOf((int)$id);
                if ($state['state'] === 'released') {
                    throw new GateBlocked($s['full_name'] . ' was already released today at ' . fmt_time($state['out']) . '. Release blocked.');
                }
                $g = Guardian::find($gid);
                return Log::record($id, 'RELEASED', $gid, $g['full_name'], null, $this->uid());
            });
        } catch (GateBlocked $e) {
            flash('error', $e->getMessage());
            $this->redirect(url('gate/verify/' . $id) . '&mode=out');
        }
        Notifier::notify($id, 'pickup', $logId);
        $this->redirect(url('gate/done/' . $logId));
    }

    public function deny($id = 0)
    {
        $this->post();
        $this->requireLogin();
        Student::find($id) ?: $this->back('Student not found.');
        $who = $this->input('person_name') ?: $this->pickupWho();
        $reason = $this->input('note') ?: 'Person at the gate could not be verified.';
        $logId = Log::record($id, 'DENIED', null, $who ?: null, $reason, $this->uid());
        $this->redirect(url('gate/done/' . $logId));
    }

    /** The button the guard tapped (Driver, Sibling, Maid...). "Other" uses what was typed. */
    private function pickupWho()
    {
        $r = $this->input('rel_choice');
        if ($r === 'Other') $r = $this->input('rel_other') ?: 'Other';
        return mb_substr($r, 0, 40);
    }

    /**
     * Someone who is not a registered guardian: the guard taps who they are and presses Allow.
     * Nothing else is required (name, phone number and a photo of a letter are optional extras).
     * It is always recorded with the guard's own account, the relationship and the time, and the parents are told.
     */
    public function override($id = 0)
    {
        $this->post();
        $this->requireLogin();
        $s = Student::find($id) ?: $this->back('Student not found.');
        $back = url('gate/verify/' . $id) . '&mode=out';
        $rel = $this->pickupWho();
        if ($rel === '') { flash('error', 'First tap who is picking up (Driver, Sibling, Maid...), then press Allow.'); $this->redirect($back); }

        $first = $rel; $last = '(name not given)'; $name = $rel;
        $full = $this->input('full_name');
        if ($full !== '') {
            $name = $full;
            if (preg_match('/^(.*\S)\s+(\S+)$/u', $full, $m)) { $first = $m[1]; $last = $m[2]; } else { $first = $full; $last = '-'; }
        }
        $contact = $this->input('contact');

        $letter = $this->uploadLetter('letter');
        if ($letter === false) $this->redirect($back);
        $photo = $this->uploadPhoto('collector_photo');
        if ($photo === false) { remove_upload($letter); $this->redirect($back); }

        $by = current_user()['name'] ?? 'the gate staff';
        try {
            $logId = Database::transaction(function () use ($id, $s, $first, $last, $contact, $rel, $letter, $photo, $name, $by) {
                Log::lock($id);
                $state = Log::statusOf((int)$id);
                if ($state['state'] === 'released') {
                    throw new GateBlocked($s['full_name'] . ' was already released today at ' . fmt_time($state['out']) . '. Release blocked.');
                }
                $cid = Collector::create(['first_name' => $first, 'last_name' => $last, 'contact' => $contact, 'photo' => $photo]);
                $conf = Confirmation::create(['student_id' => $id, 'guardian_id' => null, 'collector_id' => $cid,
                    'approved_by' => $this->uid(), 'relationship' => $rel, 'letter_path' => $letter, 'phone_call_status' => 'not_called']);
                $note = "Picked up by someone other than a registered guardian. Relationship: $rel. Allowed by $by." . ($letter ? ' Letter attached.' : '');
                return Log::record($id, 'RELEASED_OVERRIDE', null, $name, $note, $this->uid(), $conf);
            });
        } catch (GateBlocked $e) {
            remove_upload($letter); remove_upload($photo);
            flash('error', $e->getMessage());
            $this->redirect($back);
        }
        Audit::record('SUBSTITUTE_PICKUP', 'student', (int)$id, "$name ($rel) collected " . $s['full_name'] . '; allowed by ' . $by);
        Notifier::notify($id, 'pickup', $logId);   // parents are told who collected their child
        $this->redirect(url('gate/done/' . $logId));
    }

    public function done($logId = 0)
    {
        $this->requireLogin();
        $log = Log::find($logId);
        if (!$log) $this->redirect(url('gate'));
        $this->view('gate/done', ['title' => 'Result', 'active' => 'gate', 'log' => $log, 'messages' => Notification::forLog($logId),
            'photo' => $log['guardian_id'] ? (Guardian::find($log['guardian_id'])['photo'] ?? null) : null]);
    }

    private function back($msg)
    {
        flash('error', $msg);
        $this->redirect(url('gate'));
    }
}
