<?php
/**
 * FitTrack - Member Model
 */

require_once __DIR__ . '/Model.php';

class Member extends Model {
    protected static string $table = 'members';

    /**
     * Generate next sequential unique member code (e.g. FT-2026-0001)
     */
    public static function generateMemberCode(): string {
        $year = date('Y');
        $prefix = "FT-{$year}-";
        $sql = "SELECT member_code FROM members WHERE member_code LIKE :prefix ORDER BY id DESC LIMIT 1";
        $lastCode = Database::fetchColumn($sql, [':prefix' => $prefix . '%']);

        if ($lastCode) {
            $num = (int) substr($lastCode, strlen($prefix)) + 1;
        } else {
            $num = 1;
        }

        return $prefix . str_pad((string)$num, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Search and filter members with pagination
     */
    public static function search(string $search = '', string $status = '', int $limit = 20, int $offset = 0): array {
        $sql = "SELECT m.*, 
                       ms.id AS membership_id, 
                       ms.start_date, 
                       ms.end_date, 
                       ms.status AS membership_status,
                       ms.balance_amount,
                       p.plan_name
                FROM members m
                LEFT JOIN memberships ms ON m.id = ms.member_id AND ms.status = 'Active'
                LEFT JOIN membership_plans p ON ms.plan_id = p.id
                WHERE 1=1";
        
        $params = [];

        if (!empty($search)) {
            $sql .= " AND (m.first_name LIKE :s1 OR m.last_name LIKE :s2 OR m.member_code LIKE :s3 OR m.nic_passport LIKE :s4 OR m.phone LIKE :s5 OR m.email LIKE :s6)";
            $searchWild = '%' . $search . '%';
            $params[':s1'] = $searchWild;
            $params[':s2'] = $searchWild;
            $params[':s3'] = $searchWild;
            $params[':s4'] = $searchWild;
            $params[':s5'] = $searchWild;
            $params[':s6'] = $searchWild;
        }

        if (!empty($status)) {
            $sql .= " AND m.status = :status";
            $params[':status'] = $status;
        }

        $sql .= " ORDER BY m.id DESC LIMIT {$limit} OFFSET {$offset}";

        return Database::fetchAll($sql, $params);
    }

    /**
     * Count total members matching search filters
     */
    public static function countSearch(string $search = '', string $status = ''): int {
        $sql = "SELECT COUNT(*) FROM members WHERE 1=1";
        $params = [];

        if (!empty($search)) {
            $sql .= " AND (first_name LIKE :s1 OR last_name LIKE :s2 OR member_code LIKE :s3 OR nic_passport LIKE :s4 OR phone LIKE :s5 OR email LIKE :s6)";
            $searchWild = '%' . $search . '%';
            $params[':s1'] = $searchWild;
            $params[':s2'] = $searchWild;
            $params[':s3'] = $searchWild;
            $params[':s4'] = $searchWild;
            $params[':s5'] = $searchWild;
            $params[':s6'] = $searchWild;
        }

        if (!empty($status)) {
            $sql .= " AND status = :status";
            $params[':status'] = $status;
        }

        return (int) Database::fetchColumn($sql, $params);
    }

    /**
     * Find member by search term (for instant attendance check-in lookup)
     */
    public static function findByTerm(string $term): ?array {
        $sql = "SELECT m.*, 
                       ms.id AS membership_id, 
                       ms.start_date, 
                       ms.end_date, 
                       ms.status AS membership_status,
                       ms.balance_amount,
                       p.plan_name
                FROM members m
                LEFT JOIN memberships ms ON m.id = ms.member_id AND (ms.status = 'Active' OR ms.status = 'Expired')
                LEFT JOIN membership_plans p ON ms.plan_id = p.id
                WHERE m.member_code = :t1 OR m.nic_passport = :t2 OR m.phone = :t3 OR m.email = :t4
                ORDER BY ms.id DESC LIMIT 1";
        
        return Database::fetchOne($sql, [
            ':t1' => $term,
            ':t2' => $term,
            ':t3' => $term,
            ':t4' => $term,
        ]);
    }

    /**
     * Get member 360 profile with all details
     */
    public static function getProfile(int $id): ?array {
        $member = self::find($id);
        if (!$member) return null;

        // Current active membership
        $sqlMem = "SELECT ms.*, p.plan_name, p.duration_months 
                   FROM memberships ms 
                   JOIN membership_plans p ON ms.plan_id = p.id 
                   WHERE ms.member_id = :mid 
                   ORDER BY ms.id DESC LIMIT 1";
        $member['current_membership'] = Database::fetchOne($sqlMem, [':mid' => $id]);

        // Membership history
        $sqlHistory = "SELECT ms.*, p.plan_name 
                       FROM memberships ms 
                       JOIN membership_plans p ON ms.plan_id = p.id 
                       WHERE ms.member_id = :mid 
                       ORDER BY ms.id DESC";
        $member['membership_history'] = Database::fetchAll($sqlHistory, [':mid' => $id]);

        // Payment history
        $sqlPay = "SELECT p.*, ms.start_date, ms.end_date, u.full_name AS received_by 
                   FROM payments p 
                   LEFT JOIN memberships ms ON p.membership_id = ms.id 
                   LEFT JOIN users u ON p.received_by_user_id = u.id 
                   WHERE p.member_id = :mid 
                   ORDER BY p.id DESC";
        $member['payments'] = Database::fetchAll($sqlPay, [':mid' => $id]);

        // Attendance history (recent 30)
        $sqlAtt = "SELECT * FROM attendance WHERE member_id = :mid ORDER BY attendance_date DESC, check_in_time DESC LIMIT 30";
        $member['attendance'] = Database::fetchAll($sqlAtt, [':mid' => $id]);

        // Calculate BMI
        $member['bmi'] = null;
        $member['bmi_status'] = null;
        if (!empty($member['height_cm']) && !empty($member['weight_kg']) && $member['height_cm'] > 0 && $member['weight_kg'] > 0) {
            $heightM = $member['height_cm'] / 100;
            $bmi = round($member['weight_kg'] / ($heightM * $heightM), 1);
            $member['bmi'] = $bmi;

            if ($bmi < 18.5) {
                $member['bmi_status'] = 'Underweight';
                $member['bmi_badge'] = 'warning';
            } elseif ($bmi <= 24.9) {
                $member['bmi_status'] = 'Normal';
                $member['bmi_badge'] = 'success';
            } elseif ($bmi <= 29.9) {
                $member['bmi_status'] = 'Overweight';
                $member['bmi_badge'] = 'warning';
            } else {
                $member['bmi_status'] = 'Obese';
                $member['bmi_badge'] = 'danger';
            }
        }

        return $member;
    }
}
