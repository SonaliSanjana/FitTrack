<?php
/**
 * FitTrack - Attendance Model
 */

require_once __DIR__ . '/Model.php';

class Attendance extends Model {
    protected static string $table = 'attendance';

    /**
     * Check-in a member
     */
    public static function checkIn(int $memberId, ?int $userId = null, ?string $notes = null): array {
        $today = date('Y-m-d');
        $timeNow = date('H:i:s');

        // Check if member already checked in today without checking out
        $existing = Database::fetchOne(
            "SELECT * FROM attendance WHERE member_id = :mid AND attendance_date = :today ORDER BY id DESC LIMIT 1",
            [':mid' => $memberId, ':today' => $today]
        );

        if ($existing && empty($existing['check_out_time'])) {
            return [
                'success' => false,
                'message' => 'Member is already checked in today at ' . date('g:i A', strtotime($existing['check_in_time'])),
                'attendance_id' => $existing['id'],
            ];
        }

        $id = self::create([
            'member_id' => $memberId,
            'attendance_date' => $today,
            'check_in_time' => $timeNow,
            'marked_by_user_id' => $userId,
            'notes' => $notes,
        ]);

        return [
            'success' => true,
            'message' => 'Check-in successful at ' . date('g:i A', strtotime($timeNow)),
            'attendance_id' => $id,
        ];
    }

    /**
     * Check-out a member
     */
    public static function checkOut(int $attendanceId): bool {
        $timeNow = date('H:i:s');
        return self::update($attendanceId, ['check_out_time' => $timeNow]);
    }

    /**
     * Get attendance logs for a specific date
     */
    public static function getDailyLogs(string $date = '', int $limit = 50): array {
        if (empty($date)) {
            $date = date('Y-m-d');
        }

        $sql = "SELECT a.*, 
                       m.first_name, m.last_name, m.member_code, m.profile_photo, m.status AS member_status,
                       ms.status AS membership_status, ms.end_date,
                       p.plan_name,
                       u.full_name AS marked_by_name
                FROM attendance a
                JOIN members m ON a.member_id = m.id
                LEFT JOIN memberships ms ON m.id = ms.member_id AND ms.status = 'Active'
                LEFT JOIN membership_plans p ON ms.plan_id = p.id
                LEFT JOIN users u ON a.marked_by_user_id = u.id
                WHERE a.attendance_date = :date
                ORDER BY a.check_in_time DESC LIMIT {$limit}";

        return Database::fetchAll($sql, [':date' => $date]);
    }

    /**
     * Get attendance count for today
     */
    public static function getTodayCount(): int {
        $today = date('Y-m-d');
        return (int) Database::fetchColumn("SELECT COUNT(*) FROM attendance WHERE attendance_date = :today", [':today' => $today]);
    }
}
