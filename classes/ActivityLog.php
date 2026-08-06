<?php
/**
 * FitTrack - ActivityLog Audit Trail Model
 */

require_once __DIR__ . '/Model.php';

class ActivityLog extends Model {
    protected static string $table = 'activity_logs';

    /**
     * Log user activity
     */
    public static function log(string $action, string $module, ?int $userId = null, ?string $details = null): int {
        if ($userId === null && isset($_SESSION['user_id'])) {
            $userId = (int) $_SESSION['user_id'];
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        return self::create([
            'user_id' => $userId,
            'action' => $action,
            'module' => $module,
            'details' => $details,
            'ip_address' => $ip,
        ]);
    }

    /**
     * Get recent activity logs
     */
    public static function getRecent(int $limit = 10): array {
        $sql = "SELECT a.*, u.full_name, u.username, r.role_name
                FROM activity_logs a
                LEFT JOIN users u ON a.user_id = u.id
                LEFT JOIN roles r ON u.role_id = r.id
                ORDER BY a.id DESC LIMIT {$limit}";
        return Database::fetchAll($sql);
    }
}
