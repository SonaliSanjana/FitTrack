<?php
/**
 * FitTrack - Equipment & Maintenance Model
 */

require_once __DIR__ . '/Model.php';

class Equipment extends Model {
    protected static string $table = 'equipment';

    /**
     * Generate unique equipment code (e.g. EQ-001)
     */
    public static function generateEquipmentCode(): string {
        $prefix = 'EQ-';
        $sql = "SELECT equipment_code FROM equipment ORDER BY id DESC LIMIT 1";
        $last = Database::fetchColumn($sql);

        if ($last) {
            $num = (int) substr($last, strlen($prefix)) + 1;
        } else {
            $num = 1;
        }

        return $prefix . str_pad((string)$num, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Get equipment inventory with latest maintenance status
     */
    public static function getInventory(string $category = '', string $condition = ''): array {
        $sql = "SELECT e.*, 
                       (SELECT COUNT(*) FROM maintenance m WHERE m.equipment_id = e.id) AS maintenance_count,
                       (SELECT scheduled_date FROM maintenance m WHERE m.equipment_id = e.id ORDER BY scheduled_date DESC LIMIT 1) AS last_service_date
                FROM equipment e
                WHERE 1=1";
        
        $params = [];

        if (!empty($category)) {
            $sql .= " AND e.category = :cat";
            $params[':cat'] = $category;
        }

        if (!empty($condition)) {
            $sql .= " AND e.condition_status = :cond";
            $params[':cond'] = $condition;
        }

        $sql .= " ORDER BY e.id DESC";

        return Database::fetchAll($sql, $params);
    }

    /**
     * Get condition status counts
     */
    public static function getStatusStats(): array {
        $total = (int) Database::fetchColumn("SELECT COUNT(*) FROM equipment");
        $operational = (int) Database::fetchColumn("SELECT COUNT(*) FROM equipment WHERE condition_status = 'Operational'");
        $needsMaintenance = (int) Database::fetchColumn("SELECT COUNT(*) FROM equipment WHERE condition_status = 'Needs Maintenance'");
        $underRepair = (int) Database::fetchColumn("SELECT COUNT(*) FROM equipment WHERE condition_status = 'Under Repair' OR condition_status = 'Out of Service'");

        return [
            'total' => $total,
            'operational' => $operational,
            'needs_maintenance' => $needsMaintenance,
            'under_repair' => $underRepair,
        ];
    }

    /**
     * Log maintenance for an equipment
     */
    public static function logMaintenance(array $data): int {
        $updateCondition = $data['update_condition'] ?? null;
        unset($data['update_condition']);

        $columns = array_keys($data);
        $fields = implode('`, `', $columns);
        $placeholders = ':' . implode(', :', $columns);
        $sql = "INSERT INTO `maintenance` (`{$fields}`) VALUES ({$placeholders})";
        
        $params = [];
        foreach ($data as $key => $val) {
            $params[':' . $key] = $val;
        }

        Database::query($sql, $params);
        $maintenanceId = (int) Database::lastInsertId();

        // Update equipment condition status if provided
        if (!empty($data['equipment_id']) && !empty($updateCondition)) {
            self::update((int) $data['equipment_id'], ['condition_status' => $updateCondition]);
        }

        return $maintenanceId;
    }

    /**
     * Get maintenance history for equipment
     */
    public static function getMaintenanceLogs(int $equipmentId = 0): array {
        $sql = "SELECT m.*, e.name AS equipment_name, e.equipment_code, u.full_name AS performed_by_name
                FROM maintenance m
                JOIN equipment e ON m.equipment_id = e.id
                LEFT JOIN users u ON m.performed_by_user_id = u.id";
        
        $params = [];
        if ($equipmentId > 0) {
            $sql .= " WHERE m.equipment_id = :eid";
            $params[':eid'] = $equipmentId;
        }

        $sql .= " ORDER BY m.scheduled_date DESC, m.id DESC";

        return Database::fetchAll($sql, $params);
    }
}
