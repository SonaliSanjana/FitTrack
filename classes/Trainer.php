<?php
/**
 * FitTrack - Trainer Model
 */

require_once __DIR__ . '/Model.php';

class Trainer extends Model {
    protected static string $table = 'trainers';

    /**
     * Generate unique trainer code (e.g. TR-001)
     */
    public static function generateTrainerCode(): string {
        $prefix = 'TR-';
        $sql = "SELECT trainer_code FROM trainers ORDER BY id DESC LIMIT 1";
        $last = Database::fetchColumn($sql);

        if ($last) {
            $num = (int) substr($last, strlen($prefix)) + 1;
        } else {
            $num = 1;
        }

        return $prefix . str_pad((string)$num, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Get all trainers with their scheduled class count
     */
    public static function getTrainersWithClassCount(): array {
        $sql = "SELECT t.*, 
                       (SELECT COUNT(*) FROM classes c WHERE c.trainer_id = t.id AND c.status = 'Active') AS active_classes
                FROM trainers t
                ORDER BY t.status = 'Active' DESC, t.first_name ASC";
        return Database::fetchAll($sql);
    }

    /**
     * Get active trainers for dropdowns
     */
    public static function getActiveTrainers(): array {
        return self::where('status', 'Active', '=', 'first_name ASC');
    }
}
