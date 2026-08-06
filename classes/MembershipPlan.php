<?php
/**
 * FitTrack - MembershipPlan Model
 */

require_once __DIR__ . '/Model.php';

class MembershipPlan extends Model {
    protected static string $table = 'membership_plans';

    /**
     * Get all active membership plans
     */
    public static function getActivePlans(): array {
        $sql = "SELECT * FROM membership_plans WHERE is_active = 1 ORDER BY duration_months ASC";
        return Database::fetchAll($sql);
    }

    /**
     * Get plan with total active subscriber count
     */
    public static function getPlansWithSubscriberCount(): array {
        $sql = "SELECT p.*, 
                (SELECT COUNT(*) FROM memberships m WHERE m.plan_id = p.id AND m.status = 'Active') AS active_subscribers
                FROM membership_plans p
                ORDER BY p.duration_months ASC";
        return Database::fetchAll($sql);
    }

    /**
     * Toggle active status of a plan
     */
    public static function toggleStatus(int $id): bool {
        $plan = self::find($id);
        if (!$plan) return false;
        $newStatus = $plan['is_active'] ? 0 : 1;
        return self::update($id, ['is_active' => $newStatus]);
    }
}
