<?php
/**
 * FitTrack - GymClass Model
 */

require_once __DIR__ . '/Model.php';

class GymClass extends Model {
    protected static string $table = 'classes';

    /**
     * Get classes with trainer details and booking count
     */
    public static function getSchedule(string $dayOfWeek = '', string $status = 'Active'): array {
        $sql = "SELECT c.*, 
                       CONCAT(t.first_name, ' ', t.last_name) AS trainer_name,
                       t.specialization AS trainer_specialization,
                       (SELECT COUNT(*) FROM class_bookings b WHERE b.class_id = c.id AND b.status = 'Confirmed') AS enrolled_count
                FROM classes c
                LEFT JOIN trainers t ON c.trainer_id = t.id
                WHERE 1=1";
        
        $params = [];

        if (!empty($dayOfWeek)) {
            $sql .= " AND c.day_of_week = :day";
            $params[':day'] = $dayOfWeek;
        }

        if (!empty($status)) {
            $sql .= " AND c.status = :status";
            $params[':status'] = $status;
        }

        $sql .= " ORDER BY FIELD(c.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'), c.start_time ASC";

        return Database::fetchAll($sql, $params);
    }
}
