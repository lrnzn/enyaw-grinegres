<?php
/** Daily time-in / time-out of staff and teachers, recorded by scanning their QR code at the gate. */
class StaffAttendance extends Model
{
    private const MIN_MINUTES = 5;   // a second scan sooner than this is an accidental double scan, not a time-out

    /**
     * First scan of the day = time-in. A later scan = time-out (the latest scan wins, so leaving and
     * scanning again moves the time-out). Returns ['action' => in|out|again, 'time_in' => ..., 'time_out' => ...].
     */
    public static function scan($userId)
    {
        $now = date('Y-m-d H:i:s'); $day = date('Y-m-d');
        return Database::transaction(function () use ($userId, $now, $day) {
            $row = self::one('SELECT * FROM staff_attendance WHERE user_id = ? AND attendance_date = ? FOR UPDATE', [(int)$userId, $day]);
            if (!$row) {
                self::run('INSERT INTO staff_attendance (user_id, attendance_date, time_in) VALUES (?,?,?)', [(int)$userId, $day, $now]);
                return ['action' => 'in', 'time_in' => $now, 'time_out' => null];
            }
            $last = $row['time_out'] ?: $row['time_in'];
            if (strtotime($now) - strtotime($last) < self::MIN_MINUTES * 60) {
                return ['action' => 'again', 'time_in' => $row['time_in'], 'time_out' => $row['time_out']];
            }
            self::run('UPDATE staff_attendance SET time_out = ? WHERE staff_attendance_id = ?', [$now, $row['staff_attendance_id']]);
            return ['action' => 'out', 'time_in' => $row['time_in'], 'time_out' => $now];
        });
    }

    /** Everyone with an active account and what they did on each day of the range (people with no record are listed on today only). */
    public static function range($from, $to)
    {
        $rows = self::all("SELECT sa.attendance_date AS d, sa.time_in, sa.time_out, u.user_id, u.first_name, u.middle_name, u.last_name, u.name_suffix, u.role
                           FROM staff_attendance sa JOIN users u ON u.user_id = sa.user_id
                           WHERE sa.attendance_date BETWEEN ? AND ? ORDER BY sa.attendance_date DESC, u.last_name, u.first_name", [$from, $to]);
        foreach ($rows as &$r) $r['name'] = compose_name($r);
        return $rows;
    }

    /** Active accounts with no record for a given day. */
    public static function missing($day)
    {
        $rows = self::all("SELECT u.* FROM users u WHERE u.status = 'active'
                           AND NOT EXISTS (SELECT 1 FROM staff_attendance sa WHERE sa.user_id = u.user_id AND sa.attendance_date = ?)
                           ORDER BY FIELD(u.role,'admin','teacher','gate_staff'), u.last_name, u.first_name", [$day]);
        foreach ($rows as &$r) $r['name'] = compose_name($r);
        return $rows;
    }
}
